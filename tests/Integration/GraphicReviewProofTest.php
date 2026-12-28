<?php
/**
 * What staff see of the proof and the box on the order.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewBox;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewHooks;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewView;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicReviewFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Spec: Proof, rights, approval and the print file (A3), staff's review of a shopper's graphic on the order (D-2206):
 * what staff see of the proof and the box on the order.
 */
final class GraphicReviewProofTest extends IntegrationTestCase {

	use GraphicReviewFixture;

	// D-2511: staff's proof draws the shop's bleed, as the print file is made with it: at 1/4 in, the frame is 1/8 in
	// wider and longer on each side than at the default 1/8 in.
	public function test_the_proof_draws_the_shops_bleed(): void {
		self::assertSame( 1, preg_match( '/aspect-ratio:(\d+)\/(\d+)/', $this->box(), $eighth ) );
		self::storeSettings( array( 'graphic_print_bleed' => '0.25' ) );
		self::assertSame( 1, preg_match( '/aspect-ratio:(\d+)\/(\d+)/', $this->box(), $quarter ) );
		self::assertSame( array( 6350, 6350 ), array( (int) $quarter[1] - (int) $eighth[1], (int) $quarter[2] - (int) $eighth[2] ) );
	}

	// Walkthrough D-8 (D-2827): staff's proof is the shopper's, drawn by the one partial: left to right whatever the
	// page's direction, with the truck holes, and over the wood where the shop leaves white unprinted.
	public function test_staffs_proof_is_the_shoppers_with_the_holes_and_the_wood(): void {
		self::storeSettings( array( 'graphic_white' => 'wood' ) );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertSame( 1, preg_match( '/<div class="cbuild-graphic__deck cbuild-proof__deck([^"]*)" dir="ltr" role="img" aria-label="([^"]+)"/', $box, $deck ), $box );
		self::assertStringContainsString( 'cbuild-proof--wood', $deck[1], 'white shows the wood, as the shopper saw it' );
		self::assertStringContainsString( 'the truck holes', $deck[2] );
		self::assertSame( 4, substr_count( $box, 'cbuild-graphic__guide--hole' ), 'the truck holes drawn, as sold' );
		self::storeSettings( array( 'graphic_white' => 'white' ) );
		self::assertStringNotContainsString( 'cbuild-proof--wood', $this->box(), 'where the shop prints white' );
	}

	// ALL-H-1 (D-3340): the proof's art and guides are placed by the one placement rule, which the box prints before the
	// deck's own sheet, as the builder's stylesheet takes it in before the editor's.
	public function test_the_proofs_sheet_places_its_pieces_by_the_one_placement_rule(): void {
		$this->box();
		$after  = implode( '', (array) wp_styles()->get_data( GraphicReviewBox::STYLE, 'after' ) );
		$placed = strpos( $after, 'inset-inline-start:var(--cbuild-layer-x)' );
		self::assertNotFalse( $placed, 'the placement rule is printed' );
		self::assertLessThan( (int) strpos( $after, '.cbuild-graphic__bleed' ), $placed, 'before the deck\'s own sheet' );
	}

	public function test_the_box_shows_the_proof_and_the_forms_to_staff_on_an_order_with_a_graphic_alone(): void {
		$box = $this->box();
		self::assertStringContainsString( 'Waiting for approval. Nothing prints until you approve it.', $box );
		self::assertStringContainsString( 'cbuild-review-graphic__proof', $box );
		self::assertStringContainsString( 'cbuild/v1/graphics/' . self::TOKEN, rawurldecode( $box ), 'the route to the graphic, whatever the permalinks' );
		self::assertStringContainsString( 'value="approve"', $box );
		self::assertStringContainsString( 'value="refuse"', $box );
		self::assertStringContainsString( 'The graphic uses art you don&#039;t own or have permission to print.', $box );
		// D-2208: the box sits inside the order's own form, where a form cannot nest, so its controls name forms printed
		// after it, in the admin footer.
		self::assertStringNotContainsString( '<form', $box, 'no form inside the order\'s form' );
		$forms = $this->forms();
		foreach ( array( 'approve', 'refuse' ) as $form ) {
			$id = 'cbuild-review-graphic-' . $this->item . '-' . $form;
			self::assertStringContainsString( 'form="' . $id . '"', $box, $form . ': the control names its form' );
			self::assertStringContainsString( '<form id="' . $id . '" method="post"', $forms, $form . ': the form, outside the box' );
		}
		self::assertSame( 3, substr_count( $box, 'form="cbuild-review-graphic-' . $this->item . '-' ), 'approve, and the reason and refuse' );
		self::assertStringNotContainsString( '-again"', $forms, 'not yet approved' );
		self::assertSame( 2, substr_count( $forms, 'name="_wpnonce" value="' . wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) . '"' ) );
		self::assertSame( 2, substr_count( $forms, 'name="order" value="' . $this->order->get_id() . '"' ) );
		self::assertSame( 10, has_action( 'admin_footer', array( $this->service( GraphicReviewHooks::class ), 'forms' ) ), 'printed in the admin footer' );
		self::assertSame( '', $this->forms(), 'printed once' );
		self::assertStringNotContainsString( 'Download the print file', $box );
		$plain = wc_create_order();
		self::assertFalse( $this->added( $plain ), 'an order with no graphic has no box' );
		$this->signedInAs( 'customer' );
		self::assertFalse( $this->added( $this->order ), 'nor does a shopper see one' );
	}

	// D-2497: the deck's line alone, at its total and its tax; the other parts and the shipping are not refunded.
	// Cowork's 1.10.0 review (#348, D-3256): "Printed at 309 DPI" read as if the deck were printed, while it waited and
	// after a refusal. Waiting, it says what it would print at, labelled so; approved, what it prints at; refused, none.
	public function test_the_box_gives_the_print_resolution_once_approved_what_it_would_be_while_waiting_and_none_refused(): void {
		$dpi = static fn( string $box ): int => (int) preg_match( '/\d+ DPI/', $box );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'Would print at 300 DPI at its placed size, once approved.', $box );
		self::assertStringNotContainsString( 'Printed at', $box );
		$this->sent( 'approve' );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'Prints at 300 DPI at its placed size.', $box );
		self::assertStringNotContainsString( 'Would print', $box );
		$this->ordered( 'cbuild_refunding' );
		$this->sent( 'refuse', 1 );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertSame( 0, $dpi( $box ), 'refused: no resolution' );
		self::assertStringContainsString( 'Open the original', $box, 'the original still opens' );
	}

	// #409 (D-4096): a refused graphic is deleted the shop's unordered days after the refusal (D-2496). The box says when
	// while it is kept, and once it is gone, that it is gone and why, by the same date.
	public function test_a_refused_lines_box_says_when_its_graphic_is_deleted_and_why_it_is_gone(): void {
		$this->sent( 'refuse', 1 );
		self::assertSame( array(), self::holders(), 'the refusal let it go (D-2496), read past the request\'s cache as the next page reads it' );
		$at   = $this->review()['at'] ?? null;
		$date = wp_date( (string) get_option( 'date_format' ), (int) strtotime( $at . ' UTC' ) + 7 * DAY_IN_SECONDS );
		$box  = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'The shop keeps a refused graphic 7 days after its refusal, until ' . $date . ', then deletes it.', $box );
		self::assertStringContainsString( 'Open the original', $box );
		$graphic = $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicStore::class )->find( self::TOKEN );
		self::assertNotNull( $graphic );
		self::assertTrue( $this->service( \CreativeBranding\SkateboardBuilder\Service\GraphicRemoval::class )->remove( $graphic ) );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'The shopper\'s graphic is gone from the server.', $box );
		self::assertStringContainsString( 'The shop keeps a refused graphic 7 days after its refusal, until ' . $date . ', then deletes it.', $box, 'why it is gone, and when' );
	}

	// The 1.14.0 audit's TPHP-3: the deletion is said by the shop's own days, and not where another order holds the
	// graphic again, which keeps it.
	public function test_a_refused_graphic_another_order_holds_again_is_not_said_to_be_deleted(): void {
		update_option( \CreativeBranding\SkateboardBuilder\Support\Options::SETTINGS, array( 'graphic_unordered_days' => 14 ) );
		$this->sent( 'refuse', 1 );
		$at   = $this->review()['at'] ?? null;
		$date = wp_date( (string) get_option( 'date_format' ), (int) strtotime( $at . ' UTC' ) + 14 * DAY_IN_SECONDS );
		self::assertStringContainsString( 'The shop keeps a refused graphic 14 days after its refusal, until ' . $date . ', then deletes it.', html_entity_decode( $this->box(), ENT_QUOTES ) );
		$again = wc_create_order();
		$this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicHolds::class )->hold( self::TOKEN, $again->get_id() );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringNotContainsString( 'The shop keeps a refused graphic', $box, 'held again, it is kept' );
		self::assertStringContainsString( 'Open the original', $box );
	}

	// The 1.11.0 audit's ALL-B-1 (D-3329): the staff box's art is worked out against the shop's floor, not the plugin's
	// own, so a graphic at 120 DPI under a floor of 150 is low there as it was in the builder.
	public function test_the_staff_boxs_art_is_banded_against_the_shops_floor(): void {
		$item = $this->order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$item->update_meta_data( GraphicLineKeys::LINE, array( 'at' => '0,0,508000,0', 'dpi' => 120 ) + (array) $item->get_meta( GraphicLineKeys::LINE, true ) );
		$item->save();
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$art = fn(): array => (array) ( $this->service( GraphicReviewView::class )->of( $order )[0]['art'] ?? array() );
		self::assertSame( array( 120, 'soft' ), array( $art()['dpi'] ?? null, $art()['band'] ?? null ), 'against the plugin\'s floor of 100' );
		self::storeSettings( array( 'graphic_least_dpi' => 150 ) );
		self::assertSame( array( 120, 'low' ), array( $art()['dpi'] ?? null, $art()['band'] ?? null ), 'against the shop\'s floor of 150' );
	}

	// The pre-audit walkthrough's defect 12 (D-3293): staff deciding a graphic in the soft band, under 200 DPI, are told
	// the shopper confirmed it may print a little soft and wants it printed as it is, which the cart asked of them.
	public function test_the_box_says_the_shopper_confirmed_a_graphic_that_may_print_a_little_soft(): void {
		$confirmed = 'The shopper confirmed it may print a little soft, and wants it printed as it is.';
		self::assertStringNotContainsString( $confirmed, html_entity_decode( $this->box(), ENT_QUOTES ), 'at 300 DPI, sharp' );
		foreach ( array( 199 => true, 200 => false, 126 => true ) as $dpi => $soft ) {
			$item = wc_get_order( $this->order->get_id() )?->get_item( $this->item );
			self::assertInstanceOf( WC_Order_Item_Product::class, $item );
			$item->update_meta_data( GraphicLineKeys::LINE, array( 'dpi' => $dpi ) + (array) $item->get_meta( GraphicLineKeys::LINE, true ) );
			$item->save();
			$box = html_entity_decode( $this->box(), ENT_QUOTES );
			self::assertSame( $soft, str_contains( $box, 'Would print at ' . $dpi . ' DPI at its placed size, once approved. ' . $confirmed ), $dpi . ' DPI' );
		}
		$this->sent( 'approve' );
		self::assertStringContainsString( 'Prints at 126 DPI at its placed size. ' . $confirmed, html_entity_decode( $this->box(), ENT_QUOTES ), 'approved' );
	}

	public function test_the_notices_say_the_shopper_is_emailed_only_where_the_email_is_sent(): void {
		// A4's audit, F10 (D-2695).
		self::assertStringContainsString( 'Approved. The print file is being made, and the shopper is emailed.', $this->said( 'approve' ) );
		self::assertStringContainsString( 'Refused. The deck is refunded, and the shopper is emailed why.', $this->said( 'refuse' ) );
		update_option( 'woocommerce_cbuild_graphic_approved_settings', array( 'enabled' => 'no' ) );
		update_option( 'woocommerce_cbuild_graphic_refused_settings', array( 'enabled' => 'no' ) );
		self::freshMailer();
		self::assertStringContainsString( 'Approved. The print file is being made.<', $this->said( 'approve' ) );
		self::assertStringContainsString( 'Refused. The deck is refunded.<', $this->said( 'refuse' ) );
		self::assertStringContainsString( 'Refused. Nothing was refunded, as the order isn\'t paid.<', $this->said( 'refuse_unpaid' ) );
		self::assertStringContainsString( '>Refused.<', $this->said( 'refuse_by_hand' ) );
		// The 1.11.0 release audit's A-13 (D-3557): the mark's notice, by WooCommerce's refunded order email.
		update_option( 'woocommerce_customer_refunded_order_settings', array( 'enabled' => 'no' ) );
		self::freshMailer();
		self::assertStringContainsString( 'Marked as paid back. The deck\'s refund is recorded in WooCommerce.<', $this->said( 'paid_back' ) );
	}

	public function test_each_lines_buttons_are_named_by_its_deck_and_the_notice_takes_focus(): void {
		// A4's audit, F11 (D-2695): two decks with a graphic on one order give two Approve for print buttons, each named
		// with its deck; the notice the redirect names can take focus, which a role="status" there at load never says.
		$box = $this->box();
		$id  = 'cbuild-review-graphic-' . $this->item;
		self::assertStringContainsString( 'id="' . $id . '-approve-button" aria-labelledby="' . $id . '-approve-button ' . $id . '"', $box );
		self::assertStringContainsString( 'id="' . $id . '-refuse-button" aria-labelledby="' . $id . '-refuse-button ' . $id . '"', $box );
		self::assertStringContainsString( '<h3 id="' . $id . '">Deck to print</h3>', $box );
		// The 1.11.0 release audit's U-3 (D-3558): the refusal's reason is named with its deck too, as its label says it.
		self::assertStringContainsString( 'id="' . $id . '-reason" aria-labelledby="' . $id . '-reason-label ' . $id . '"', $box );
		self::assertStringContainsString( '<label id="' . $id . '-reason-label" for="' . $id . '-reason">', $box );
		$said = $this->said( 'approve' );
		self::assertStringContainsString( 'id="' . GraphicReviewBox::SAID_ID . '"', $said );
		self::assertStringContainsString( 'tabindex="-1"', $said, 'focusable, so the redirect\'s fragment moves focus there (proof.spec.ts)' );
		self::assertStringNotContainsString( 'role="status"', $said );
	}

	public function test_the_proof_draws_the_display_copy_and_links_the_original(): void {
		// A4's audit, F12 (D-2695): not the original of up to 30 megapixels on each load of the order.
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertSame( 1, preg_match( '/<img class="cbuild-graphic__art cbuild-proof__art"[^>]*src="([^"]+)"/', $box, $img ) );
		self::assertStringContainsString( 'size=view', $img[1] );
		self::assertSame( 1, preg_match( '/<a [^>]*href="([^"]+)"[^>]*>\s*Open the original/', $box, $link ) );
		self::assertStringNotContainsString( 'size=view', $link[1] );
		// SEC-10 (D-2876): neither address carries a REST nonce; each carries the graphic's read nonce and the order.
		foreach ( array( $img[1], $link[1] ) as $address ) {
			self::assertStringNotContainsString( '_wpnonce', $address );
			self::assertStringContainsString( \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::PARAM . '=' . \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::of( self::TOKEN ), $address );
			self::assertStringContainsString( 'order=' . $this->order->get_id(), $address );
		}
		// The 1.10.0 audit's UX-6 (D-2922): two decks give two links, each named with its deck, and each says it
		// opens a new tab, as the Build box's ticket link does.
		$id = 'cbuild-review-graphic-' . $this->item;
		self::assertStringContainsString( 'id="' . $id . '-original" aria-labelledby="' . $id . '-original ' . $id . '" href="', $box );
		self::assertSame( 1, preg_match( '/target="_blank" rel="noopener">\s*Open the original\s*<span class="screen-reader-text">\(opens in a new tab\)<\/span>\s*<\/a>/', $box ) );
	}
}
