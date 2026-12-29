<?php
/**
 * The builder's review and phone bar, rendered on the server: the forms they send and the link they hold.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\CartAssets;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use WP_Interactivity_API;

/**
 * Spec, The builder: the review holds the build's link and adds through the store, each row with its card's thumbnail,
 * and the phone bar sends the step's and the review's forms by their IDs, with or without JavaScript.
 */
final class BuilderReviewTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RendersTheBuilder;

	public function test_the_step_and_the_review_have_the_forms_the_phone_bar_sends_by_their_ids(): void {
		$dom = self::dom( $this->kitPage( array() ) );
		self::assertSame( 1, $dom->query( '//form[@id="' . FormFields::STEP_FORM . '"][contains(@class,"cbuild-step")]' )->length );
		self::assertSame( 1, $dom->query( '//form[@id="' . FormFields::REVIEW_FORM . '"][contains(@class,"cbuild-review__form")]' )->length );
	}

	public function test_the_review_holds_the_builds_link_to_copy_with_or_without_javascript(): void {
		$dom  = self::dom( $this->kitPage( array() ) );
		$link = $dom->query( '//input[contains(@class,"cbuild-share__link")]' )->item( 0 );
		self::assertNotNull( $link );
		self::assertTrue( $link->hasAttribute( 'readonly' ) );
		self::assertSame( 'url', $link->getAttribute( 'type' ) );
		self::assertSame( 'ltr', $link->getAttribute( 'dir' ), 'An address reads left to right, so a right-to-left page shows its start (F6, #216).' );
		$url = wp_interactivity_state( BuilderPage::STORE )['view']['review']['link'];
		self::assertStringContainsString( 'cbuild%5Bstep%5D=review', $url );
		self::assertSame( $url, $link->getAttribute( 'value' ), 'The review\'s shared link (D-157).' );
		$label = $dom->query( '//label[@for="' . $link->getAttribute( 'id' ) . '"]' )->item( 0 );
		self::assertSame( 'Link to this build', trim( (string) $label?->textContent ) );
		$copy = $dom->query( '//button[contains(@class,"cbuild-share__copy")]' )->item( 0 );
		self::assertSame( 'Copy link', trim( (string) $copy->textContent ) );
		self::assertSame( 'button', $copy->getAttribute( 'type' ) );
		self::assertSame( 'actions.copy', $copy->getAttribute( 'data-wp-on--click' ) );
		self::assertTrue( $copy->hasAttribute( 'hidden' ), 'Without JavaScript the button would do nothing.' );
	}

	// S5-6: where the kit offers no link, AR's Share, Quick Look's page and the QR code send the builder page's own
	// address, which on plain permalinks is its query.
	public function test_the_review_holds_the_builder_pages_own_address_as_the_server_writes_it(): void {
		$base = home_url( '/?page_id=42' );
		$this->page()->render( $this->kit, new BuildLink( array( 'deck' => $this->parts['deck 8.0'] ) ), $base );
		self::assertSame( $base, wp_interactivity_state( BuilderPage::STORE )['view']['review']['page'] ?? null );
	}

	public function test_a_builder_brings_the_carts_line_styles_for_a_first_add_without_a_page_load(): void {
		// A shopper with nothing in the cart yet: the process has one cart, and this class's base never empties it (TINT-6).
		WC()->cart->empty_cart();
		self::assertFalse( wp_style_is( CartAssets::HANDLE ) );
		$this->kitPage( array() );
		self::assertTrue( wp_style_is( CartAssets::HANDLE ), 'the Mini-Cart on this page will show a build added here (D-132, D-158)' );
		self::assertStringContainsString( '.woocommerce-mini-cart-item.cbuild-part', implode( '', (array) wp_styles()->get_data( CartAssets::HANDLE, 'after' ) ) );
	}

	public function test_the_phone_bar_sends_the_steps_form_and_links_to_the_picture(): void {
		$dom  = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'] ) ) );
		$bar  = '//div[contains(@class,"cbuild-bar")]';
		$next = $dom->query( $bar . '//button[@form="' . FormFields::STEP_FORM . '"]' )->item( 0 );
		self::assertNotNull( $next );
		self::assertFalse( $next->hasAttribute( 'hidden' ) );
		self::assertSame( 'Next: Wheels', trim( $next->textContent ) );
		self::assertSame( array( 'cbuild[step]', 'wheels' ), array( $next->getAttribute( 'name' ), $next->getAttribute( 'value' ) ), 'the step\'s own Next, from outside its form' );
		self::assertTrue( $dom->query( $bar . '//button[@form="' . FormFields::REVIEW_FORM . '"]' )->item( 0 )->hasAttribute( 'hidden' ), 'Add to cart waits for the review' );
		// S6-3: the stage stays in view at every width, so the bar has no link to the picture and no photo (D-1141).
		self::assertSame( 0, $dom->query( $bar . '//a[contains(@class,"cbuild-bar__picture")] | ' . $bar . '//img[contains(@class,"cbuild-bar__photo")]' )->length, 'no link to the picture in the bar' );
		self::assertSame( 1, $dom->query( '//figure[@id="cbuild-picture"][@tabindex="-1"]' )->length, 'and the picture takes focus when the link is followed' );
		self::assertStringStartsWith( 'Total: ', self::text( $dom, $bar . '//summary/span[contains(@class,"screen-reader-text")]' ), 'the sentence, read' );
		$shown = $dom->query( $bar . '//summary/span[@aria-hidden="true"]/span[1]' )->item( 0 );
		self::assertNotNull( $shown, 'the amount, shown' );
		self::assertSame( wp_interactivity_state( BuilderPage::STORE )['view']['summary']['total'], trim( $shown->textContent ), 'the amount alone beside the board, so the bar keeps its height' );
		$estimate = $dom->query( $bar . '//summary/span[@aria-hidden="true"]/span[contains(@class,"cbuild-bar__estimate")]' )->item( 0 );
		self::assertNotNull( $estimate, 'the estimate\'s line, under the amount (D-230)' );
		self::assertTrue( $estimate->hasAttribute( 'hidden' ), 'hidden while the build gives no estimate' );
		self::assertSame( count( wp_interactivity_state( BuilderPage::STORE )['view']['summary']['rows'] ), $dom->query( $bar . '//dl[contains(@class,"cbuild-bar__lines")]/div' )->length, 'the summary\'s rows, in the parts list the total opens' );
	}

	public function test_the_review_adds_through_the_store_and_says_so_with_a_link_to_the_cart(): void {
		$dom  = self::dom( $this->kitPage( array() ) );
		$form = $dom->query( '//form[@id="' . FormFields::REVIEW_FORM . '"]' )->item( 0 );
		self::assertSame( 'actions.add', $form->getAttribute( 'data-wp-on--submit' ), 'With JavaScript, the Store API adds the build (D-155).' );
		self::assertSame( 'post', $form->getAttribute( 'method' ), 'Without it, WooCommerce\'s own handler does.' );
		$added = $dom->query( '//p[contains(@class,"cbuild-review__added")]' )->item( 0 );
		self::assertNotNull( $added );
		self::assertTrue( $added->hasAttribute( 'hidden' ), 'Nothing is added on load.' );
		self::assertSame( '-1', $added->getAttribute( 'tabindex' ), 'Focus goes to it once the build is added.' );
		self::assertSame( 'The build is in your cart.', self::text( $dom, '//p[contains(@class,"cbuild-review__added")]/span' ) );
		self::assertSame( wc_get_cart_url(), $dom->query( '//p[contains(@class,"cbuild-review__added")]/a' )->item( 0 )->getAttribute( 'href' ) );
		self::assertSame( 'View cart', self::text( $dom, '//p[contains(@class,"cbuild-review__added")]/a' ) );
	}

	// Issue #132: each row of the review shows its part's thumbnail, the picture and rendition its card shows, decorative
	// beside the name; a row with no picture keeps the place, its image hidden.
	public function test_each_row_of_the_review_is_served_with_its_cards_thumbnail_and_a_row_without_one_keeps_its_place(): void {
		$truck = wc_get_product( $this->parts['truck 149'] );
		$photo = LayerFiles::attachment( 600, 600, false, 'png' );
		$truck->set_image_id( $photo );
		$truck->save();
		do_action( 'cbuild_parts_changed', array( $this->parts['truck 149'] ) );
		$picks = array(
			'deck'   => (string) $this->parts['deck 8.5'],
			'trucks' => (string) $this->parts['truck 149'],
		);

		$card = self::dom( $this->kitPage( $picks + array( 'step' => 'trucks' ) ) )->query( '//li[contains(@class,"cbuild-card--chosen")]//img[contains(@class,"cbuild-card__photo")]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $card, 'the trucks\' card has a photo' );
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();

		$dom  = self::dom( $this->kitPage( $picks + array( 'step' => 'review' ) ) );
		$rows = $dom->query( '//ul[contains(@class,"cbuild-review__items")]/li' );
		self::assertGreaterThan( 2, $rows->length );
		foreach ( $rows as $row ) {
			self::assertSame( 1, $dom->query( './span[@class="cbuild-review__thumb"]/img[@alt=""]', $row )->length, 'every row keeps the thumbnail\'s place, its image decorative' );
		}
		$trucks = $dom->query( './span[@class="cbuild-review__thumb"]/img', $rows->item( 1 ) )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $trucks );
		self::assertFalse( $trucks->hasAttribute( 'hidden' ) );
		$attributes = array( 'src', 'srcset', 'sizes', 'width', 'height' );
		self::assertSame(
			array_map( static fn( string $name ): string => $card->getAttribute( $name ), $attributes ),
			array_map( static fn( string $name ): string => $trucks->getAttribute( $name ), $attributes ),
			'the card\'s picture, in the same rendition'
		);
		self::assertSame( (string) wp_get_attachment_image_src( $photo, 'woocommerce_thumbnail' )[0], $trucks->getAttribute( 'src' ) );
		self::assertSame( 'lazy', $trucks->getAttribute( 'loading' ) );

		$deck = $dom->query( './span[@class="cbuild-review__thumb"]/img', $rows->item( 0 ) )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $deck );
		self::assertTrue( $deck->hasAttribute( 'hidden' ), 'the deck has no photo: its place is kept, empty' );
		$grip = $dom->query( './span[@class="cbuild-review__thumb"]/img', $rows->item( $rows->length - 1 ) )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $grip );
		self::assertTrue( $grip->hasAttribute( 'hidden' ), 'nothing chosen: the place kept' );
	}
}
