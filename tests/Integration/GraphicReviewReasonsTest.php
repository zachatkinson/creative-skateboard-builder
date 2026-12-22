<?php
/**
 * A refusal's reasons and the words it tells the shopper.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicReviewFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use DomainException;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Spec: Proof, rights, approval and the print file (A3), staff's review of a shopper's graphic on the order (D-2206):
 * a refusal's reasons and the words it tells the shopper.
 */
final class GraphicReviewReasonsTest extends IntegrationTestCase {

	use GraphicReviewFixture;

	// Cowork's 1.10.0 review, F3 (#346, D-3254): the refusal email said only that the deck won't be printed. It says the
	// rest of the order goes ahead, as D-2206 keeps it, and how to get a deck.
	public function test_the_refusal_email_says_the_rest_of_the_order_goes_ahead_and_how_to_get_a_deck(): void {
		$this->ordered( 'cbuild_refunding', true );
		$body = $this->refusedMail();
		self::assertStringContainsString( 'The shop can\'t print your graphic. ', $body );
		// The 1.12.0 diff audit, UX-1 (D-3761): the refund said once, by the deck's line in the order's details.
		self::assertSame( 1, substr_count( $body, 'has refunded the deck' ) );
		self::assertStringContainsString( 'The rest of your order goes ahead as ordered.', $body );
		self::assertStringContainsString( self::NEXT, $body );
		self::assertLessThan( strpos( $body, 'Wheels' ), strpos( $body, self::NEXT ), 'above the order\'s details' );
	}

	// Cowork's 1.11.0 review, #365 (D-3713): an assembled board waits for its deck, so the email says so and doesn't say
	// the rest of the order goes ahead; a build that isn't assembled goes ahead as before.
	public function test_the_refusal_email_says_an_assembled_board_waits_for_its_deck(): void {
		foreach ( array( true, false ) as $assembled ) {
			reset_phpmailer_instance();
			$this->ordered( 'cbuild_refunding' );
			$this->built( $assembled );
			$body = $this->refusedMail();
			self::assertStringContainsString( self::NEXT, $body );
			// The 1.12.0 release audit (D-3742): once, in the order's details; the email's own words don't repeat it.
			self::assertSame( $assembled ? 1 : 0, substr_count( $body, 'Your board waits for its deck' ) );
			if ( $assembled ) {
				self::assertStringNotContainsString( 'The rest of your order goes ahead as ordered.', $body, 'nothing outside the build' );
			} else {
				self::assertStringNotContainsString( 'Your board waits', $body );
				self::assertStringContainsString( 'The rest of your order goes ahead as ordered.', $body, 'the kit\'s line goes ahead' );
			}
		}
	}

	// The M23 walkthrough, W5 (D-4040): on an unpaid order of two decks, the second deck's refusal email said the rest of
	// the order goes ahead, though the first deck was refused already and the order's total was $0.00. Only a line not
	// refused goes ahead.
	public function test_the_second_refusal_of_two_decks_says_nothing_goes_ahead(): void {
		$this->ordered( 'cheque', false, false );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$deck   = DeckOrder::deck();
		$second = $order->get_item( (int) $order->add_product( $deck, 1 ) );
		self::assertInstanceOf( WC_Order_Item_Product::class, $second );
		DeckOrder::carries( $second, self::TOKEN, $deck->get_id() );
		$order->calculate_totals();
		$order->update_status( 'on-hold' );
		self::assertStringContainsString( 'The rest of your order goes ahead as ordered.', $this->refusedMail(), 'the second deck goes ahead' );
		reset_phpmailer_instance();
		$this->item = $second->get_id();
		self::assertStringNotContainsString( 'The rest of your order goes ahead as ordered.', $this->refusedMail(), 'both decks refused' );
	}

	// The 1.12.0 release audit (D-3742): an unpaid deck's refusal email says the deck comes off what is paid once, in the
	// order's details, not in its own words too.
	public function test_the_refusal_email_says_the_deck_comes_off_what_you_pay_once(): void {
		$this->ordered( 'cheque', false, false );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->update_status( 'on-hold' );
		$body = $this->refusedMail();
		self::assertSame( 1, substr_count( $body, 'The deck comes off what you pay.' ) );
		// And that nothing was taken, once too (the 1.12.0 diff audit, UX-1, D-3761).
		self::assertSame( 1, substr_count( $body, 'Nothing was taken for the deck, so there is nothing to refund.' ) );
	}

	// The 1.12.0 walkthrough, defects 5 and 6: the deck's line, which My account and the order received page read, says
	// what the refusal email says: an assembled board waits for its deck, and an unpaid deck comes off what is paid.
	public function test_the_decks_line_says_the_board_waits_and_the_deck_comes_off(): void {
		$line = function (): string {
			$order = wc_get_order( $this->order->get_id() );
			self::assertInstanceOf( WC_Order::class, $order );
			$item = $order->get_item( $this->item );
			self::assertInstanceOf( WC_Order_Item_Product::class, $item );
			foreach ( $item->get_formatted_meta_data() as $meta ) {
				if ( 'Your own graphic' === $meta->display_key ) {
					return html_entity_decode( wp_strip_all_tags( (string) $meta->display_value ), ENT_QUOTES );
				}
			}
			return '';
		};
		$waits = 'Your board waits for its deck, as the shop can\'t assemble it without one.';
		foreach ( array( true, false ) as $assembled ) {
			$this->ordered( 'cbuild_refunding' );
			$this->built( $assembled );
			$this->sent( 'refuse', 0 );
			$said = $line();
			self::assertStringContainsString( 'The shop can\'t print it', $said );
			$assembled ? self::assertStringContainsString( $waits, $said ) : self::assertStringNotContainsString( 'waits', $said );
			self::assertStringNotContainsString( 'comes off', $said, 'a paid deck was refunded' );
		}
		$this->ordered( 'cheque', false, false );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->update_status( 'on-hold' );
		$this->sent( 'refuse', 1 );
		self::assertStringContainsString( 'Nothing was taken for the deck, so there is nothing to refund. The deck comes off what you pay.', $line() );
	}

	public function test_a_refusal_needs_one_of_the_shops_reasons_and_the_shops_own_replace_the_plugins(): void {
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_no_reason', $this->sent( 'refuse' ) );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_no_reason', $this->sent( 'refuse', 3 ) );
		self::assertSame( 'pending', $this->review()['state'] );
		self::storeSettings( array( 'graphic_refusals' => "Not on our decks.\nAsk us first." ) );
		$box = $this->box();
		self::assertStringContainsString( 'Ask us first.', $box );
		self::assertStringNotContainsString( 'too low in resolution', $box );
		$this->sent( 'refuse', 1 );
		self::assertSame( 'Ask us first.', $this->review()['reason'] );
		self::assertStringContainsString( 'Choose a reason to refuse the graphic.', $this->said( 'cbuild_graphic_review_no_reason' ) );
	}

	public function test_the_plugins_reason_is_kept_in_english_and_told_in_each_readers_language(): void {
		// A4's audit, F4 (D-2694): staff decide in French, their own language in wp-admin; the shop's site is in English,
		// which WooCommerce switches to for a customer's email (wc_switch_to_site_locale()). The French stands for the
		// staff member's loaded translation, and gives way while the locale is switched, as WordPress's switch does.
		$french = array( 'The graphic is too low in resolution to print well on the deck.' => 'La résolution de l’image est trop basse pour bien l’imprimer sur la planche.' );
		add_filter(
			'gettext_creative-skateboard-builder',
			static fn( string $translation, string $text ): string => is_locale_switched() ? $translation : ( $french[ $text ] ?? $translation ),
			10,
			2
		);
		// The staff member's own locale, as wp-admin determines it from their profile.
		add_filter( 'pre_determine_locale', static fn(): string => 'fr_CA' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=refuse', $this->sent( 'refuse', 1 ) );
		self::assertStringContainsString( 'La résolution de l’image est trop basse', $this->box(), 'staff read it in French' );
		self::assertSame( 'The graphic is too low in resolution to print well on the deck.', $this->review()['reason'] );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		self::assertStringContainsString( 'The graphic is too low in resolution to print well on the deck.', $ours[0]['body'] );
		self::assertStringNotContainsString( 'La résolution', $ours[0]['body'] );
	}

	public function test_a_reason_from_a_form_drawn_before_the_shop_changed_its_reasons_is_refused(): void {
		// A4's audit, F9 (D-2694): the box drawn, then the shop's reasons changed, then the form sent.
		$keys = array_keys( ReviewWords::reasons( $this->service( PrintTerms::class )->settings() ) );
		self::storeSettings( array( 'graphic_refusals' => "Not on our decks.\nAsk us first." ) );
		$this->post( 'refuse', null, wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) );
		$_POST['reason'] = $keys[0];
		$catch           = static function ( string $location ): never {
			throw new DomainException( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught by the test.
		};
		add_filter( 'wp_redirect', $catch );
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
			do_action( 'admin_post_' . GraphicReviewActions::ACTION );
			self::fail( 'No redirect.' );
		} catch ( DomainException $redirect ) {
			self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_no_reason', $redirect->getMessage() );
		} finally {
			remove_filter( 'wp_redirect', $catch );
			$_POST = array();
		}
		self::assertSame( 'pending', $this->review()['state'] );
	}
}
