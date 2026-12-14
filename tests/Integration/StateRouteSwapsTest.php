<?php
/**
 * The swaps the state route offers at the review.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;

/**
 * Spec, Smart swaps: each swap at the change it makes to the total, ranked by the shop or a plugin, a part sold out
 * since named, and none from a kit with smart swaps off.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteSwapsTest extends StateRouteCase {

	/**
	 * The swaps an answer offers, each as its kind and the part each slot takes.
	 *
	 * @param array<string, mixed> $answer The answer.
	 * @return list<array{string, array<string, int>}>
	 */
	private static function swaps( array $answer ): array {
		$swaps = array();
		foreach ( $answer['swaps'] as $swap ) {
			$swaps[] = array( $swap['kind'], array_column( $swap['parts'], 'part', 'slot' ) );
		}
		return $swaps;
	}

	public function test_the_review_offers_each_swap_at_the_change_it_makes_to_the_total_with_tax_and_the_shops_currency(): void {
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'no' );
		update_option( 'woocommerce_tax_display_shop', 'incl' );
		update_option( 'woocommerce_currency', 'EUR' );
		update_option( 'woocommerce_currency_pos', 'right_space' );
		update_option( 'woocommerce_price_decimal_sep', ',' );
		update_option( 'woocommerce_price_thousand_sep', '.' );
		$rate = \WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => '',
				'tax_rate'          => '13.0000',
				'tax_rate_name'     => 'Tax',
				'tax_rate_priority' => 1,
				'tax_rate_order'    => 1,
				'tax_rate_class'    => '',
			)
		);
		try {
			$whole     = $this->whole();
			$this->kit = $whole['kit'];
			$cheaper   = $this->wheels( 'Wheels for less', '7.35' );
			$better    = $this->wheels( 'Wheels, a step up', '13.10' );
			$this->wheels( 'Wheels, a step further', '19.95' );
			// The cheapest, but too big for the trucks without risers; and sold out.
			$this->wheels( 'Wheels, too big', '5', '60.0000' );
			$sold = wc_get_product( $this->wheels( 'Wheels, sold out', '6' ) );
			$sold->set_stock_status( 'outofstock' );
			$sold->save();
			$bearings = $this->part(
				'Bearings for less',
				'8.20',
				array(
					'bearing_bore' => '8.0000',
					'set_size'     => '8',
				),
				$this->categories['bearings']
			);
			$picks    = array_map( 'strval', $whole['picks'] );
			$review   = $this->answer( array( 'cbuild' => $picks + array( 'step' => 'review' ) ) );
			self::assertSame(
				array(
					array(
						'board',
						array(
							'wheels'   => $cheaper,
							'bearings' => $bearings,
						),
					),
					array( 'less', array( 'wheels' => $cheaper ) ),
					array( 'better', array( 'wheels' => $better ) ),
					array( 'less', array( 'bearings' => $bearings ) ),
				),
				self::swaps( $review ),
				'the same board for less first, then each slot in step order; the deck is never swapped, and the hardware and grip have nothing for less'
			);
			self::assertSame( array( 'Wheels for less', 'Bearings for less' ), array_column( $review['swaps'][0]['parts'], 'name' ) );
			self::assertSame( array( $whole['picks']['wheels'], $whole['picks']['bearings'] ), array_column( $review['swaps'][0]['parts'], 'was' ) );
			foreach ( $review['swaps'] as $swap ) {
				$after = $picks;
				foreach ( $swap['parts'] as $part ) {
					$after[ $part['slot'] ] = (string) $part['part'];
				}
				$swapped = $this->answer( array( 'cbuild' => $after + array( 'step' => 'review' ) ) );
				self::assertTrue( $swapped['ready'], $swap['kind'] . ': the build after it fits and is in stock' );
				self::assertSame( array(), $swapped['problems'] );
				self::assertSame( $swapped['total']['total']['amount'] - $review['total']['total']['amount'], $swap['change']['amount'], $swap['kind'] . ': the difference shown is the total\'s change' );
				self::assertMatchesRegularExpression( '/\A[0-9]+,[0-9]{2}\x{00A0}€\z/u', $swap['change']['text'], 'written as the shop writes prices, with no sign' );
			}
			// With tax: 10.00 and 7.35 are 11.30 and 8.31 a set, so the wheels for less take 2.99 off.
			self::assertSame( array( -299, '2,99' . "\u{00A0}" . '€' ), array( $review['swaps'][1]['change']['amount'], $review['swaps'][1]['change']['text'] ) );
			self::assertSame( 350, $review['swaps'][2]['change']['amount'], '13.10 with tax is 14.80, 3.50 more' );
		} finally {
			\WC_Tax::_delete_tax_rate( $rate );
		}
	}

	public function test_better_follows_the_shops_ranks_or_a_plugins_and_a_step_offers_its_own_picks_swaps_alone(): void {
		$whole     = $this->whole();
		$this->kit = $whole['kit'];
		$picks     = array_map( 'strval', $whole['picks'] );
		$dearer    = $this->wheels( 'Wheels, dearer', '12' );
		$ranked    = $this->wheels( 'Wheels, ranked next', '25' );
		$top       = $this->wheels( 'Wheels, ranked top', '15' );
		$rank      = static function ( int $part, string $rank ): void {
			$product = wc_get_product( $part );
			$product->update_meta_data( Options::META_RANK, $rank );
			$product->save();
		};
		$rank( $whole['picks']['wheels'], '1' );
		$rank( $ranked, '2' );
		$rank( $top, '7' );

		$at = fn( string $step, array $build = array() ): array => $this->answer( array( 'cbuild' => ( array() === $build ? $picks : $build ) + array( 'step' => $step ) ) );
		self::assertSame( array( array( 'better', array( 'wheels' => $ranked ) ) ), self::swaps( $at( 'wheels' ) ), 'the next rank up, not the top or the next price; on the wheels step, the wheels\' alone' );

		add_filter( 'cbuild_part_rank', static fn( ?int $rank, int $part ): ?int => $part === $top ? 2 : $rank, 10, 2 );
		self::assertSame( array( array( 'better', array( 'wheels' => $top ) ) ), self::swaps( $at( 'wheels' ) ), 'another plugin\'s rank, the cheaper of two at 2' );
		remove_all_filters( 'cbuild_part_rank' );

		add_filter( 'cbuild_part_rank', static fn(): ?int => null );
		self::assertSame( array( array( 'better', array( 'wheels' => $dearer ) ) ), self::swaps( $at( 'wheels' ) ), 'no ranks: the next dearer' );
		remove_all_filters( 'cbuild_part_rank' );

		self::assertSame( array(), $at( 'trucks' )['swaps'], 'the trucks have nothing else that fits' );
		$open = $picks;
		unset( $open['wheels'] );
		self::assertSame( array(), $at( 'wheels', $open )['swaps'], 'a step with no pick offers none' );
		self::assertSame( array(), $at( 'deck' )['swaps'], 'the deck is never swapped' );
	}

	// The auditor's 1.3.0 minor: a swap followed after its part sold out, between the offer and the press. The link is
	// no promise: the build is checked again as it arrives, keeps the picks it asks for, names the part, and is not
	// ready, as any build link with a part sold out is.
	public function test_a_swap_whose_part_sold_out_since_it_was_offered_keeps_its_picks_names_the_part_and_is_not_ready(): void {
		$whole     = $this->whole();
		$this->kit = $whole['kit'];
		$cheaper   = $this->wheels( 'Wheels for less', '7' );
		$picks     = array_map( 'strval', $whole['picks'] );
		$review    = $this->answer( array( 'cbuild' => $picks + array( 'step' => 'review' ) ) );
		self::assertContains( array( 'less', array( 'wheels' => $cheaper ) ), self::swaps( $review ), 'offered while in stock' );

		$product = wc_get_product( $cheaper );
		$product->set_stock_status( 'outofstock' );
		$product->save();
		$swapped = array( 'wheels' => (string) $cheaper ) + $picks;
		$after   = $this->answer(
			array(
				'cbuild' => $swapped + array(
					'_undo' => array( 'wheels' => $picks['wheels'] ),
					'step'  => 'review',
				),
			)
		);
		$picked  = array_column( $after['steps'], 'picked', 'slot' );
		foreach ( $swapped as $slot => $part ) {
			self::assertSame( (int) $part, $picked[ $slot ] ?? null, $slot . ': the picks the link asks for, kept' );
		}
		self::assertFalse( $after['ready'], 'not ready with a part sold out' );
		self::assertSame(
			array(
				array(
					'code' => 'part_sold_out',
					'slot' => 'wheels',
					'part' => $cheaper,
				),
			),
			array_map( static fn( array $problem ): array => array_intersect_key( $problem, array_flip( array( 'code', 'slot', 'part' ) ) ), $after['problems'] ),
			'the part sold out named, in its slot'
		);
	}

	public function test_a_kit_with_smart_swaps_off_offers_none_and_one_saved_without_the_setting_offers_them(): void {
		$offered = function ( ?array $settings ): array {
			$whole     = $this->whole( null, null, $settings );
			$this->kit = $whole['kit'];
			$this->wheels( 'Wheels for less', '7' );
			return $this->answer( array( 'cbuild' => array_map( 'strval', $whole['picks'] ) + array( 'step' => 'review' ) ) )['swaps'];
		};
		self::assertNotSame( array(), $offered( null ), 'a kit with no settings' );
		self::assertNotSame( array(), $offered( array( 'schema_version' => 1, 'start_button' => true ) ), 'a kit saved before 1.3.0, without the setting' );
		self::assertSame( array(), $offered( array( 'schema_version' => 1, 'swaps' => false ) ), 'switched off' );

		// The filter answers after the setting, with the kit's ID.
		$asked = array();
		add_filter(
			'cbuild_swaps',
			static function ( bool $offers, int $kit ) use ( &$asked ): bool {
				$asked[] = array( $offers, $kit );
				return ! $offers;
			},
			10,
			2
		);
		self::assertNotSame( array(), $offered( array( 'schema_version' => 1, 'swaps' => false ) ), 'a plugin turns them on' );
		self::assertSame( array( array( false, $this->kit ) ), $asked );
		self::assertSame( array(), $offered( null ), 'and off' );
		remove_all_filters( 'cbuild_swaps' );
	}
}
