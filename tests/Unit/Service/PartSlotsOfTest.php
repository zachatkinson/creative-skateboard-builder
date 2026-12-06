<?php
/**
 * Whether kits can answer for many parts at once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Service\PartSlotsOf;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSlotKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's TEST-1: `PartSlotsOf` asks kits that answer for many parts in one go (D-1774), and kits
 * that can't a part at a time; and a product's page starts only the kits it may (PERF-8, D-1776). Unit tested, so
 * Infection mutates it.
 */
#[CoversClass( PartSlotsOf::class )]
final class PartSlotsOfTest extends TestCase {

	/**
	 * A kit whose slots' sources are each a category of its own: deck 10, trucks 20, and so on; the start button as
	 * given.
	 */
	public static function kit( bool $starts = true, ?int $deck = 10 ): Kit {
		$slots = KitDocuments::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			$slots['slots'][ $at ]['sources'] = array( 'categories' => array( 0 === $at && null !== $deck ? $deck : 10 * ( $at + 1 ) ) );
		}
		return Kit::fromDocuments(
			$slots,
			KitDocuments::rules(),
			KitDocuments::presets(),
			KitDocuments::assembly(),
			null,
			null,
			array(
				'schema_version' => 1,
				'start_button'   => $starts,
			)
		);
	}

	public function test_kits_that_answer_for_many_are_asked_once_for_every_part(): void {
		$kits        = new InMemoryPartSlotKits( new InMemoryKits() );
		$kits->slots = array( 7 => array( 'deck' ) );
		$kit         = self::kit();

		self::assertSame( $kits, PartSlotsOf::kits( $kits ) );
		self::assertSame( array( 7 => array( 'deck' ), 8 => array() ), PartSlotsOf::each( $kits, array( 'a' => 7, 'b' => 8 ), array( $kit, $kit ) ) );
		self::assertSame( array( array( 'slotsOfEach', array( array( 'a' => 7, 'b' => 8 ), 2 ) ) ), $kits->calls );
		self::assertSame( array(), $kits->kits->slotsAsked, 'not a part at a time' );
	}

	public function test_kits_that_cant_are_asked_a_part_at_a_time(): void {
		$kits             = new InMemoryKits();
		$kits->slotsOf[7] = array( 'deck', 'grip' );
		$kit              = self::kit();

		self::assertNull( PartSlotsOf::kits( $kits ) );
		self::assertSame( array( 7 => array( 'deck', 'grip' ), 8 => array() ), PartSlotsOf::each( $kits, array( 7, 8 ), array( $kit ) ) );
		self::assertEquals( array( array( $kit ), array( $kit ) ), $kits->slotsAsked );
	}

	public function test_a_product_starts_each_public_kit_whose_first_slot_takes_it_with_its_button_on(): void {
		$inner = new InMemoryKits();
		$inner->add( 1, self::kit(), array() );
		$inner->add( 2, self::kit( false ), array(), 'Off' );
		$inner->add( 3, self::kit( true, 11 ), array(), 'Other decks' );
		$inner->add( 4, self::kit(), array(), 'Hidden' );
		$inner->add( 5, self::kit(), array(), 'Another' );
		$kits         = new InMemoryPartSlotKits( $inner );
		$kits->hidden = array( 4 );
		$kits->takes  = array( '10' );

		$starting = PartSlotsOf::starting( $kits, $inner->all(), 99 );
		self::assertSame( array( 1, 5 ), array_keys( $starting ) );
		self::assertSame( 'deck', $starting[1]->key );
		self::assertSame( 'deck', $starting[5]->key );
		self::assertSame(
			array(
				array( 'publicOf', array( 1, 3, 4, 5 ) ),
				array( 'takenBy', array( 99, 3 ) ),
			),
			$kits->calls,
			'the kits with the button on asked whether they are public in one read, and the public ones whether they take it in another'
		);
	}

	public function test_a_kit_the_answer_leaves_out_does_not_start(): void {
		$inner = new InMemoryKits();
		$inner->add( 1, self::kit(), array() );
		$inner->add( 2, self::kit(), array() );
		$kits          = new InMemoryPartSlotKits( $inner );
		$kits->takes   = array( '10' );
		$kits->answers = 1;

		self::assertSame( array( 1 ), array_keys( PartSlotsOf::starting( $kits, $inner->all(), 99 ) ) );
	}

	public function test_no_kit_with_the_button_on_asks_nothing(): void {
		$inner = new InMemoryKits();
		$inner->add( 2, self::kit( false ), array() );
		$kits = new InMemoryPartSlotKits( $inner );

		self::assertSame( array(), PartSlotsOf::starting( $kits, $inner->all(), 99 ) );
		self::assertSame( array(), $kits->calls );
	}
}
