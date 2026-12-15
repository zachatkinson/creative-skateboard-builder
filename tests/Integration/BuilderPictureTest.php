<?php
/**
 * The builder's picture, rendered on the server: its heading, its layers and its sides.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments as StoredDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * Spec, The builder: the picture is in the HTML (Speed), named by a heading, the board served as layers with their
 * renditions, its top beside its underside, and another plugin's classes on each part as served.
 */
final class BuilderPictureTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RendersTheBuilder;

	public function test_the_picture_is_named_by_a_heading_a_sighted_shopper_reads_too(): void {
		$dom    = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'] ) ) );
		$figure = $dom->query( '//figure[@id="cbuild-picture"]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $figure );
		// Milestone 6's audit 27: the heading was an aria-label on the list, which only a screen reader heard.
		$heading = $dom->query( './/h3[contains(@class,"cbuild-picture__heading")][not(@hidden)]', $figure )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $heading, 'A visible heading in the figure.' );
		self::assertSame( 'Your board', trim( $heading->textContent ) );
		self::assertSame( $heading->getAttribute( 'id' ), $figure->getAttribute( 'aria-labelledby' ), 'It names the figure.' );
		self::assertSame( 0, $dom->query( './/*[@aria-label]', $figure )->length, 'No name only a screen reader hears.' );
	}

	// Spec, The picture: "Each part that has a layer image is drawn to scale"; "A part without a layer image keeps
	// milestone 6's labelled photo within the same picture" (plan); the deck layer is the largest paint (D-195).
	public function test_the_board_is_served_as_layers_with_their_renditions_and_the_rest_keep_their_photos(): void {
		foreach ( array( 'deck 8.5' => array( 432, 1626 ), 'truck 149' => array( 432, 160 ) ) as $part => $pixels ) {
			$product = wc_get_product( $this->parts[ $part ] );
			$product->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( ...$pixels ) );
			$product->save();
		}
		$this->service( PartRenditions::class )->make( $this->parts['deck 8.5'] );

		$html = $this->kitPage(
			array(
				'deck'   => (string) $this->parts['deck 8.5'],
				'trucks' => (string) $this->parts['truck 149'],
				'step'   => 'wheels',
			)
		);
		$dom  = self::dom( $html );
		$layers = $dom->query( '//figure[@id="cbuild-picture"]/div[contains(@class,"cbuild-board")]/picture' );
		self::assertSame( 3, $layers->length, 'a deck and two trucks' );
		self::assertSame( 'cbuild-board__layer cbuild-board__layer--deck', $layers->item( 0 )->getAttribute( 'class' ) );
		self::assertSame( '--cbuild-layer-x:0%;--cbuild-layer-y:0%;--cbuild-layer-width:100%;--cbuild-layer-height:100%', $layers->item( 0 )->getAttribute( 'style' ) );
		// libxml reads HTML 4, where a source is not void, so it nests the second in the first: descendants, then.
		$sources = $dom->query( './/source', $layers->item( 0 ) );
		self::assertSame( array( 'image/avif', 'image/webp' ), array( $sources->item( 0 )->getAttribute( 'type' ), $sources->item( 1 )->getAttribute( 'type' ) ) );
		self::assertMatchesRegularExpression( '#/creative-skateboard-builder/layers/[0-9]+-[0-9a-f]{20}-108x407\.avif 108w, .+ 216w, .+ 432w$#', $sources->item( 0 )->getAttribute( 'srcset' ) );
		self::assertStringContainsString( ', (min-height: 960px) ', $sources->item( 0 )->getAttribute( 'sizes' ) );
		self::assertStringStartsWith( '(max-width: 560px) calc(', $sources->item( 0 )->getAttribute( 'sizes' ), 'the stacked board first (ALL-D-2, D-2977)' );
		$deck = $dom->query( './/img', $layers->item( 0 ) )->item( 0 );
		self::assertSame( array( 'high', 'eager', '', '432', '1626' ), array( $deck->getAttribute( 'fetchpriority' ), $deck->getAttribute( 'loading' ), $deck->getAttribute( 'alt' ), $deck->getAttribute( 'width' ), $deck->getAttribute( 'height' ) ) );
		self::assertSame( 0, $dom->query( './/source', $layers->item( 1 ) )->length, 'the trucks\' renditions are not made: the master alone' );
		self::assertStringEndsWith( '.png', $dom->query( './/img', $layers->item( 1 ) )->item( 0 )->getAttribute( 'src' ) );

		$hidden = $dom->query( '//ul[@class="cbuild-picture__items"]/li[@hidden]' );
		self::assertSame( 2, $hidden->length, 'the deck and the trucks are drawn, so their labelled photos are not shown' );
		// S6-3: the stage stays in view at every width, so the bar draws no second board, in the markup or the state.
		self::assertSame( 0, $dom->query( '//div[contains(@class,"cbuild-bar")]//*[contains(@class,"cbuild-board")]' )->length, 'the bar draws no board' );
		self::assertSame( array(), array_intersect_key( wp_interactivity_state( BuilderPage::STORE )['view']['bar'], array_flip( array( 'board', 'seen', 'photo', 'picture' ) ) ), 'nor carries a board, a photo or a link to the picture (D-1141)' );
	}

	// Issue #46: the top from the deck's own layer image, a button by the board with aria-pressed, and the description
	// saying which side is shown. Without the script the button is hidden and the step's own side is shown.
	public function test_the_top_is_served_beside_the_underside_with_its_button_for_the_script_and_the_side_said(): void {
		$product = wc_get_product( $this->parts['deck 8.5'] );
		$product->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 432, 1626 ) );
		$product->save();
		$this->service( PartRenditions::class )->make( $this->parts['deck 8.5'] );

		$dom = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'], 'step' => 'trucks' ) ) );

		$figure = $dom->query( '//figure[@id="cbuild-picture"]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $figure );
		self::assertStringNotContainsString( 'cbuild-picture--top', $figure->getAttribute( 'class' ), 'the trucks step shows the underside' );
		$top = $dom->query( '//figure[@id="cbuild-picture"]/div[contains(@class,"cbuild-board--top")][not(@hidden)]/span' );
		self::assertSame( 1, $top->length, 'the deck\'s top, plain maple' );
		self::assertSame( 'cbuild-board__layer cbuild-board__layer--deck', $top->item( 0 )->getAttribute( 'class' ) );
		self::assertMatchesRegularExpression( '#;--cbuild-mask:url\("[^"]+/creative-skateboard-builder/layers/[0-9]+-[0-9a-f]{20}-432x1626\.webp"\)$#', $top->item( 0 )->getAttribute( 'style' ), 'its outline is the deck\'s largest WebP rendition' );
		self::assertSame( 0, $dom->query( '//div[contains(@class,"cbuild-bar")]//*[contains(@class,"cbuild-board--top")]' )->length, 'the bar draws no top: the stage shows it (S6-3)' );

		// F28 (#128): a button a side, Underside and Top, the side shown pressed, in a group the picture's heading names.
		$group = $dom->query( '//div[@class="cbuild-picture__turn"][not(@hidden)]/div[@class="cbuild-picture__sides"][@hidden]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $group, 'offered by the script alone' );
		self::assertSame( array( 'group', 'cbuild-picture-heading' ), array( $group->getAttribute( 'role' ), $group->getAttribute( 'aria-labelledby' ) ) );
		$buttons = array();
		foreach ( $dom->query( './button', $group ) as $button ) {
			self::assertInstanceOf( \DOMElement::class, $button );
			$buttons[] = array( $button->getAttribute( 'type' ), trim( $button->textContent ), $button->getAttribute( 'aria-pressed' ) );
		}
		self::assertSame( array( array( 'button', 'Underside', 'true' ), array( 'button', 'Top', 'false' ) ), $buttons, 'the trucks step shows the underside' );

		$caption = '//figcaption[contains(@class,"cbuild-picture__description")]';
		self::assertNotNull( $dom->query( $caption . '/span[not(@hidden)]/span[not(@hidden)][.="Seen from underneath."]' )->item( 0 ) );
		self::assertNotNull( $dom->query( $caption . '/span/span[@hidden][.="Seen from the top."]' )->item( 0 ) );
	}

	// Cowork's review of 1.1.0, F29 (issue #129, D-371): the top drew the demo's grips from their 350 KB files, as no
	// rendition of a grip that gives no size was made. Its index job makes them, and the top takes the largest WebP.
	public function test_the_tops_grip_is_drawn_from_its_largest_webp_rendition_when_the_grip_gives_no_size(): void {
		$grips = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
		$grip  = $this->part( 'Grip', '8', array(), $grips );
		$slots = KitDocuments::slots();
		foreach ( array( 0 => $this->parts['deck 8.5'], 1 => $this->parts['truck 149'] ) as $at => $part ) {
			$slots['slots'][ $at ]['sources'] = array( 'categories' => array_map( 'intval', wp_get_post_terms( $part, 'product_cat', array( 'fields' => 'ids' ) ) ) );
		}
		$slots['slots'][6]['sources'] = array( 'categories' => array( $grips ) );
		$kit                          = wc_get_product( $this->kit );
		self::assertInstanceOf( KitProduct::class, $kit );
		StoredDocuments::write( $kit, Options::META_KIT_SLOTS, $slots );
		$kit->save();
		foreach ( array( $this->parts['deck 8.5'] => array( 432, 1626, true, 'png' ), $grip => array( 572, 2096, true, 'webp' ) ) as $part => $file ) {
			$product = wc_get_product( $part );
			$product->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( ...$file ) );
			$product->save();
		}
		self::work();
		$this->service( Kits::class )->forget();

		$dom   = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'], 'grip' => (string) $grip, 'step' => 'grip' ) ) );
		$layer = $dom->query( '//figure[@id="cbuild-picture"]/div[contains(@class,"cbuild-board--top")]/span[contains(@class,"cbuild-board__layer--grip")]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $layer );
		self::assertMatchesRegularExpression( '#;--cbuild-image:url\("[^"]+/creative-skateboard-builder/layers/[0-9]+-[0-9a-f]{20}-458x1677\.webp"\)#', $layer->getAttribute( 'style' ), 'the 9 by 33 in sheet at 2 px/mm, not the full-size file' );
	}

	// Audit, spec review S8: "A flagged part blurs on its card in a step, in the parts picture and in the review."
	public function test_another_plugins_classes_are_on_the_part_in_the_picture_and_the_review_as_served(): void {
		$deck = $this->parts['deck 8.5'];
		add_filter( 'cbuild_part_classes', static fn( array $classes, int $part ): array => $deck === $part ? array( 'is-flagged' ) : $classes, 10, 2 );
		$dom = self::dom(
			$this->kitPage(
				array(
					'deck' => (string) $deck,
					'step' => 'review',
				)
			)
		);
		self::assertSame( 'cbuild-picture__item is-flagged', $dom->query( '//ul[contains(@class,"cbuild-picture__items")]/li' )->item( 0 )->getAttribute( 'class' ) );
		$review = $dom->query( '//ul[contains(@class,"cbuild-review__items")]/li' );
		self::assertSame( 'cbuild-review__item is-flagged', $review->item( 0 )->getAttribute( 'class' ), 'the deck' );
		self::assertStringNotContainsString( 'is-flagged', $review->item( 1 )->getAttribute( 'class' ), 'the trucks' );
		// Issue #132: and its thumbnail there, which Mature Content blurs.
		$photos = $dom->query( '//ul[contains(@class,"cbuild-review__items")]/li/span[@class="cbuild-review__thumb"]/img' );
		self::assertSame( 'cbuild-review__photo is-flagged', $photos->item( 0 )->getAttribute( 'class' ), 'the deck\'s thumbnail' );
		self::assertSame( 'cbuild-review__photo', $photos->item( 1 )->getAttribute( 'class' ), 'the trucks\'' );
	}
}
