<?php
/**
 * What a cart item is of a build, from the item alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\LineTold;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): a kit's line, a part's line with its slot's label and its kit's name, and a line of no build.
 */
#[CoversClass( LineTold::class )]
final class LineToldTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters']['cbuild_slot_label'] );
	}

	/**
	 * A kit's line.
	 *
	 * @return array<string, mixed>
	 */
	private static function kit( int $kit = 900 ): array {
		return array(
			Options::CART_BUILD => ( new Build( 'b-1', $kit, array( 'deck' => 103 ), array( 'deck' => 1 ), false ) )->toArray(),
			'data'              => 'Street complete',
		);
	}

	/**
	 * Ask what an item is, the kit's line under `k1`.
	 *
	 * @param array<array-key, mixed> $item  The item.
	 * @param InMemoryKits|null       $kits  The kits, or none to ask.
	 * @param array<string, mixed>    $lines The cart's other lines.
	 * @return array<string, string>|null
	 */
	private static function told( array $item, ?InMemoryKits $kits = null, array $lines = array() ): ?array {
		return LineTold::of(
			$item,
			$lines + array( 'k1' => self::kit() ),
			static fn(): InMemoryKits => $kits ?? self::fail( 'the kits are asked for a part alone' ),
			static fn( mixed $product ): string => is_string( $product ) ? $product : self::fail( 'no product' )
		);
	}

	public function test_a_kits_line_is_the_kit_with_its_build(): void {
		self::assertSame(
			array(
				'role'   => Options::ROLE_KIT,
				'build'  => 'b-1',
				'parent' => '',
				'slot'   => '',
				'label'  => '',
				'kit'    => '',
			),
			self::told( self::kit() )
		);
	}

	public function test_a_parts_line_has_its_slots_label_as_the_shopper_reads_it_and_its_kits_name(): void {
		$kits = new InMemoryKits();
		$kits->add( 900, Shop::kit(), array() );
		$part = array(
			Options::CART_PARENT => 'k1',
			Options::CART_SLOT   => 'trucks',
		);
		self::assertSame(
			array(
				'role'   => Options::ROLE_PART,
				'build'  => 'b-1',
				'parent' => 'k1',
				'slot'   => 'trucks',
				'label'  => 'Trucks',
				'kit'    => 'Street complete',
			),
			self::told( $part, $kits )
		);
		$GLOBALS['cbuild_test_filters']['cbuild_slot_label'] = static fn( string $label, string $slot, int $kit ): string => $label . ' (' . $slot . ', ' . $kit . ')';
		self::assertSame( 'Trucks (trucks, 900)', self::told( $part, $kits )['label'] ?? null );
		self::assertSame( 'tail', self::told( array( Options::CART_SLOT => 'tail' ) + $part, $kits )['label'] ?? null, 'a slot the kit has no longer' );
		self::assertSame( 'trucks', self::told( $part, new InMemoryKits() )['label'] ?? null, 'a kit gone' );
	}

	public function test_a_line_with_no_kits_line_or_no_slot_is_of_no_build(): void {
		self::assertNull( self::told( array( Options::CART_PARENT => 'k1' ) ) );
		self::assertNull( self::told( array( Options::CART_PARENT => 'k1', Options::CART_SLOT => 7 ) ) );
		self::assertNull( self::told( array( Options::CART_PARENT => 'k2', Options::CART_SLOT => 'deck' ) ) );
		self::assertNull( self::told( array() ) );
	}
}
