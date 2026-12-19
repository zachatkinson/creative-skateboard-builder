<?php
/**
 * The state route's answer: the total and what each part adds to it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, How it fits: the total, the fee and the discount, what each part adds to it, and a part's size.
 */
final class StateAnswerPriceTest extends TestCase {

	use StateAnswerFixture;

	public function test_the_total_carries_the_fee_and_the_build_discount_as_amounts_and_as_the_shop_writes_them(): void {
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10' ) );
		$answer                = $this->answer( Shop::COMPLETE, null, null, true );

		self::assertTrue( $answer['total']['assembly'] );
		self::assertSame( self::money( 1500, '$15.00' ), $answer['total']['fee'] );
		self::assertSame( self::money( 1830, '$18.30' ), $answer['total']['saved'] );
		self::assertSame( self::money( 16470, '$164.70' ), $answer['total']['parts'] );
		self::assertSame( self::money( 17970, '$179.70' ), $answer['total']['total'] );
		self::assertSame( self::money( 7000, '$70.00' ), $answer['total']['lines'][0]['price'] );
		self::assertSame( self::money( 6300, '$63.00' ), $answer['total']['lines'][0]['charged'] );
		self::assertSame( self::money( 6300, '$63.00' ), $answer['total']['lines'][0]['total'] );
	}

	public function test_money_is_written_in_the_shops_own_decimals(): void {
		$this->money->decimals = 0;
		$answer               = $this->answer( array( SlotKey::DECK => 103 ) );
		self::assertSame( self::money( 7000, '$7,000' ), $answer['total']['lines'][0]['price'] );
	}

	/**
	 * An option's price change, by its part.
	 *
	 * @param array<string, mixed> $answer The answer.
	 * @return array<int, array{kind: string, amount: int, text: string}>
	 */
	private static function deltas( array $answer ): array {
		return array_column( $answer['options'], 'delta', 'id' );
	}

	public function test_a_card_says_what_its_part_adds_to_the_total_or_takes_off_it(): void {
		$picked = self::deltas( $this->answer( array( SlotKey::DECK => 102 ), SlotKey::DECK ) );
		self::assertSame(
			array(
				'kind'   => 'less',
				'amount' => -500,
				'text'   => '−$5.00',
				'change' => '$5.00 less',
			),
			$picked[101]
		);
		self::assertSame(
			array(
				'kind'   => 'included',
				'amount' => 0,
				'text'   => 'Included',
				'change' => 'Included',
			),
			$picked[102]
		);
		self::assertSame(
			array(
				'kind'   => 'more',
				'amount' => 500,
				'text'   => '+$5.00',
				'change' => '+$5.00 over your pick',
			),
			$picked[103]
		);
	}

	public function test_a_part_at_the_price_of_the_one_counted_is_the_same_price_and_only_the_one_counted_is_included(): void {
		$parts                    = Shop::parts();
		$parts[ SlotKey::DECK ][] = Shop::priced( Builds::deck( '8.25', 104 ), 6500 );
		$parts[ SlotKey::DECK ][] = Shop::priced( Builds::deck( '8.25', 105 ), 0 );
		$this->kits->add( self::KIT, Shop::kit(), $parts );

		$picked = self::deltas( $this->answer( array( SlotKey::DECK => 102 ), SlotKey::DECK ) );
		self::assertSame( 'included', $picked[102]['kind'] );
		self::assertSame(
			array(
				'kind'   => 'free',
				'amount' => 0,
				'text'   => 'Same price',
				'change' => 'Same price',
			),
			$picked[104]
		);

		$blank = self::deltas( $this->answer() );
		self::assertSame( 'free', $blank[105]['kind'], 'With nothing counted, a part that costs nothing is free, and none is included.' );
		self::assertSame( 'more', $blank[102]['kind'] );
	}

	public function test_a_recommended_part_is_priced_as_what_it_adds_since_the_total_does_not_count_it(): void {
		$trucks = self::deltas( $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS ) );
		self::assertSame(
			array(
				'kind'   => 'more',
				'amount' => 5400,
				'text'   => '+$54.00',
				'change' => '',
			),
			$trucks[149]
		);
	}

	public function test_the_change_is_in_what_the_build_charges_for_as_many_as_it_takes(): void {
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10' ) );
		// The trucks picked are what the total counts: each other pair is priced against them.
		$answer = $this->answer( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149 ), SlotKey::TRUCKS );
		self::assertSame( 'included', self::deltas( $answer )[149]['kind'] );
		// The trucks that do not fit say theirs too. 169 is 56.00 against 54.00, and 139 is 50.00, each less 10 %.
		$hidden = array_column( $answer['hidden'], 'delta', 'id' );
		self::assertSame(
			array(
				'kind'   => 'more',
				'amount' => 180,
				'text'   => '+$1.80',
				'change' => '+$1.80 over your pick',
			),
			$hidden[169]
		);
		self::assertSame(
			array(
				'kind'   => 'less',
				'amount' => -360,
				'text'   => '−$3.60',
				'change' => '$3.60 less',
			),
			$hidden[139]
		);
	}

	public function test_a_part_with_no_set_size_has_no_price_in_a_build_and_says_nothing(): void {
		$parts                      = Shop::parts();
		$loose                      = Parts::indy( '149', array( 'baseplate' => 'new_school', 'max_wheel' => '56', 'axle_diameter' => '8' ) );
		$parts[ SlotKey::TRUCKS ][] = new Part( 150, $loose->brand, $loose->specs, 5400, true );
		$this->kits->add( self::KIT, Shop::kit(), $parts );

		$answer = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS );
		$all    = array_column( array_merge( $answer['options'], $answer['hidden'] ), null, 'id' );
		self::assertNull( $all[150]['quantity'] );
		self::assertSame(
			array(
				'kind'   => 'none',
				'amount' => 0,
				'text'   => '',
				'change' => '',
			),
			$all[150]['delta']
		);
	}

	// D-200's forwarder, kept for a caller of an earlier release: StateAnswer\SizeWords names the size, and no code of
	// this release asks StateAnswer for it (StateAnswerForwardersTest; the 1.11.0 release audit's ALL-K4-9).
	public function test_a_parts_size_is_read_the_same_from_outside_the_answer(): void {
		self::assertSame(
			array(
				'value' => '54mm',
				'text'  => '54 mm',
			),
			StateAnswer::size( SlotKey::WHEELS, Shop::parts()[ SlotKey::WHEELS ][1] )
		);
	}

	public function test_a_part_is_sized_as_its_slots_parts_are_and_bolts_and_risers_in_fractions(): void {
		$picks = array(
			SlotKey::DECK   => 103,
			SlotKey::TRUCKS => 149,
			SlotKey::WHEELS => 303,
		);
		$size  = fn( string $step ): mixed => $this->answer( $picks, $step )['options'][0]['size'];
		$fits  = array( SlotKey::WHEELS => 302 ) + $picks;

		self::assertSame( '54mm', $this->answer( $picks, SlotKey::WHEELS )['options'][1]['size']['value'] );
		self::assertSame( '54 mm', $this->answer( $picks, SlotKey::WHEELS )['options'][1]['size']['text'] );
		self::assertSame(
			array(
				'value' => '0.125in',
				'text'  => '⅛″',
			),
			$size( SlotKey::RISERS )
		);
		self::assertSame(
			array(
				'value' => '1in',
				'text'  => '1″',
			),
			$this->answer( $fits, SlotKey::HARDWARE )['options'][0]['size']
		);
		self::assertNull( $size( SlotKey::BEARINGS ), 'Bearings have no size a shopper chooses by.' );
		self::assertNull( $size( SlotKey::GRIP ) );
	}
}
