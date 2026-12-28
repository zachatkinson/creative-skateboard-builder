<?php
/**
 * The review and the cart say the engine's warnings, as the step does (#410).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\ShowHooks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product_Simple;

/**
 * Cowork's 1.13.0 walkthrough: low trucks with no maker's figure clear 53 mm by the kit's class, so the risers step warns
 * "Your 54 mm wheels need ¼″ risers with these trucks". With no risers picked, the review said the wheels fit.
 */
final class ReviewWarningTest extends IntegrationTestCase {

	/**
	 * The kit.
	 *
	 * @var int
	 */
	private int $kit;

	/**
	 * The picks the walkthrough made, by slot.
	 *
	 * @var array<string, int>
	 */
	private array $picks = array();

	public function set_up(): void {
		parent::set_up();
		$this->service( CardHooks::class )->register();
		$slots = KitDocuments::slotsIn( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::RISERS );
		$parts = array(
			SlotKey::DECK   => array( 'deck_width' => '8.5000' ),
			SlotKey::TRUCKS => array(
				'axle_width'    => '8.5000',
				'deck_min'      => '8.3750',
				'deck_max'      => '8.6000',
				'baseplate'     => 'new_school',
				'height_class'  => 'low',
				'axle_diameter' => '8.0000',
				'set_size'      => '2',
			),
			SlotKey::WHEELS => array(
				'wheel_diameter' => '54.0000',
				'set_size'       => '4',
			),
			SlotKey::RISERS => array(
				'riser_thickness' => '0.2500',
				'set_size'        => '2',
			),
		);
		foreach ( $slots['slots'] as $at => $slot ) {
			$category                         = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
			$slots['slots'][ $at ]['sources'] = array( 'categories' => array( $category ) );
			$product                          = new WC_Product_Simple();
			$product->set_name( ucfirst( $slot['key'] ) );
			$product->set_status( 'publish' );
			$product->set_regular_price( '20' );
			$product->update_meta_data( Options::META_SPECS, $parts[ $slot['key'] ] );
			$product->save();
			wp_set_object_terms( $product->get_id(), array( $category ), 'product_cat' );
			$this->service( SpecIndexer::class )->index( $product->get_id() );
			$this->picks[ $slot['key'] ] = $product->get_id();
		}
		$this->kit = KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) )->get_id();
	}

	/**
	 * The review's rows by slot, as the server draws them with the risers declined.
	 *
	 * @param array<string, int> $picks The picks.
	 * @return array<string, array<string, mixed>>
	 */
	private function rows( array $picks ): array {
		$none  = isset( $picks[ SlotKey::RISERS ] ) ? array() : array( SlotKey::RISERS );
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( $picks, null, BuildLink::REVIEW, none: $none ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		self::assertTrue( (bool) ( $shown['view']['isReview'] ?? null ), 'the review is shown' );
		return array_column( $shown['view']['review']['items'], null, 'key' );
	}

	public function test_the_review_flags_the_wheels_as_needing_risers_with_a_link_to_the_step(): void {
		$rows = $this->rows( array_diff_key( $this->picks, array( SlotKey::RISERS => true ) ) );
		self::assertSame( "Needs \u{00BC}\u{2033} risers with your trucks", $rows[ SlotKey::WHEELS ]['fit'], 'the wheels\' card\'s own words, not Fits' );
		self::assertTrue( $rows[ SlotKey::WHEELS ]['fits'], 'a warning never keeps the build from the cart' );
		self::assertSame( 'Fits', $rows[ SlotKey::TRUCKS ]['fit'], 'said once, on the wheels' );
		self::assertSame( 'None', $rows[ SlotKey::RISERS ]['name'] );
		self::assertTrue( $rows[ SlotKey::WHEELS ]['hasSwaps'] );
		$risers = $rows[ SlotKey::WHEELS ]['swaps'][0];
		self::assertSame( 'Choose risers', $risers['text'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=risers', $risers['url'], 'to the risers step' );
	}

	public function test_with_the_riser_picked_the_review_says_the_wheels_fit(): void {
		$rows = $this->rows( $this->picks );
		self::assertSame( 'Fits', $rows[ SlotKey::WHEELS ]['fit'] );
		self::assertSame( array(), $rows[ SlotKey::WHEELS ]['swaps'] );
		self::assertSame( 'Fits', $rows[ SlotKey::RISERS ]['fit'] );
	}

	/**
	 * The fit entries of a kit's cart line holding these picks, as the cart shows its data.
	 *
	 * @param array<string, int> $picks The picks.
	 * @return list<array<string, mixed>>
	 */
	private function said( array $picks ): array {
		$build = new Build( wp_generate_uuid4(), $this->kit, $picks, array_map( static fn(): int => 1, $picks ), false );
		$data  = $this->service( ShowHooks::class )->data( array(), array( Options::CART_BUILD => $build->toArray() ) );
		self::assertIsArray( $data );
		return array_values( array_filter( $data, static fn( mixed $entry ): bool => is_array( $entry ) && 'cbuild_fit' === ( $entry['raw_key'] ?? null ) ) );
	}

	public function test_the_carts_kit_line_says_the_wheels_need_risers_with_a_link_to_the_step(): void {
		$said = $this->said( array_diff_key( $this->picks, array( SlotKey::RISERS => true ) ) );
		self::assertCount( 1, $said, 'the wheels\' warning, once' );
		self::assertSame( 'Wheels', $said[0]['key'] );
		self::assertSame( "Needs \u{00BC}\u{2033} risers with your trucks", $said[0]['value'] );
		self::assertSame( 1, preg_match( '#\ANeeds ¼″ risers with your trucks <a href="([^"]+)" aria-label="Choose risers: [^"]*">Choose risers</a>\z#u', $said[0]['display'], $found ), $said[0]['display'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=risers', $found[1], 'to the risers step' );
		self::assertSame( array(), $this->said( $this->picks ), 'nothing to say with the riser' );
	}

	/**
	 * Risers picked too thin, ⅛″ where the wheels need ¼″: the warning lands on the risers row, the last the rule reads
	 * in the kit's order, and the review and the cart both say the riser's own words there, as its card does (D-4107),
	 * where both said the wheels' "Needs ¼″ risers with your trucks" (the 1.14.0 audit's DOM-2, DOM-3, FRT-401 and
	 * FRT-402, D-4117). It covers a kit whose risers follow its wheels, the fresh kit's order; not one with them first.
	 */
	public function test_risers_picked_too_thin_say_so_on_the_risers_row_in_the_review_and_the_cart(): void {
		$thin = new WC_Product_Simple( $this->picks[ SlotKey::RISERS ] );
		$thin->update_meta_data(
			Options::META_SPECS,
			array(
				'riser_thickness' => '0.1250',
				'set_size'        => '2',
			)
		);
		$thin->save();
		$this->service( SpecIndexer::class )->index( $thin->get_id() );
		$words = "Too thin for your wheels, which need \u{00BC}\u{2033}";
		$rows  = $this->rows( $this->picks );
		self::assertSame( $words, $rows[ SlotKey::RISERS ]['fit'], 'the riser\'s own words on its row' );
		self::assertSame( 'Fits', $rows[ SlotKey::WHEELS ]['fit'], 'said once' );
		self::assertSame( 'Choose risers', $rows[ SlotKey::RISERS ]['swaps'][0]['text'] ?? null );
		$said = $this->said( $this->picks );
		self::assertSame( array( array( 'Risers', $words ) ), array_map( static fn( array $entry ): array => array( $entry['key'], $entry['value'] ), $said ), 'the cart says what the review does' );
	}
}
