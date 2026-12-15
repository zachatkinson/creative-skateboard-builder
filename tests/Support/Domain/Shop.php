<?php
/**
 * A small shop and its kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;

/**
 * The kit and the parts the state's tests build with: decks 101 to 103 (8.0, 8.25, 8.5), trucks 139, 144, 149 and
 * 169, wheels 301 to 303 (52, 54, 58), risers 401 and 402, bearings 501, bolts 601 and grip 701, each with a price.
 */
final class Shop {

	/**
	 * The ready build Street of the tests' kits: the 8.0 deck, the 139 trucks, the 52 wheels, and the bearings, bolts
	 * and grip. Its partner, Park, is COMPLETE.
	 *
	 * @var array<string, int>
	 */
	public const array STREET = array(
		SlotKey::DECK     => 101,
		SlotKey::TRUCKS   => 139,
		SlotKey::WHEELS   => 301,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	/**
	 * A complete build of these parts, each in its slot, that every rule takes: the 8.5 deck, the 149 trucks, the 54
	 * wheels, and the bearings, bolts and grip. One home for the tests that build it (the 1.11.0 release audit's
	 * ALL-K5-4).
	 *
	 * @var array<string, int>
	 */
	public const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	/**
	 * The usual parts as they are after a build was saved: wheels 302 sold out, and, unless told not to, trucks 149
	 * repriced from 54.00 to 59.00 a pair.
	 *
	 * @param bool $repriced Whether trucks 149 cost more now.
	 * @return array<string, list<Part>>
	 */
	public static function changedSinceSaved( bool $repriced = true ): array {
		$parts                    = self::parts();
		$parts[ SlotKey::WHEELS ] = array_map( static fn( Part $part ): Part => 302 === $part->id ? self::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::WHEELS ] );
		if ( $repriced ) {
			$parts[ SlotKey::TRUCKS ] = array_map( static fn( Part $part ): Part => 149 === $part->id ? self::priced( $part, 5900 ) : $part, $parts[ SlotKey::TRUCKS ] );
		}
		return $parts;
	}

	/**
	 * The usual kit, with a fee of 15.00 for assembly, off by default.
	 *
	 * @param array<string, int>                     $defaults The default part by slot key.
	 * @param bool                                   $on       Whether the shop assembles by default.
	 * @param list<array<string, mixed>>             $presets  Its presets: name, description and picks.
	 */
	public static function kit( array $defaults = array(), bool $on = false, array $presets = array() ): Kit {
		return KitDocuments::kit(
			KitDocuments::slotsDefaulting( $defaults ),
			null,
			array(
				'schema_version' => 1,
				'presets'        => $presets,
			),
			array(
				'schema_version' => 1,
				'default_on'     => $on,
				'fee'            => '15',
				'lead_time'      => '',
				'returns_notice' => '',
			)
		);
	}

	/**
	 * A part of the usual kind with a price of its own.
	 */
	public static function priced( Part $part, int $price, bool $inStock = true, ?int $stock = null ): Part {
		return new Part( $part->id, $part->brand, $part->specs, $price, $inStock, $stock );
	}

	/**
	 * A part of the usual kind with a count in stock, in stock while the count is above 0 (the 1.11.0 release audit's
	 * ALL-K3-11: two tests wrote it of their own).
	 */
	public static function stocked( Part $part, int $stock ): Part {
		return self::priced( $part, $part->price, $stock > 0, $stock );
	}

	/**
	 * A small shop: three decks, four trucks, three wheels, two risers, and one each of the rest.
	 *
	 * @return array<string, list<Part>>
	 */
	public static function parts(): array {
		return array(
			SlotKey::DECK     => array( self::priced( Builds::deck( '8.0', 101 ), 6000 ), self::priced( Builds::deck( '8.25', 102 ), 6500 ), self::priced( Builds::deck( '8.5', 103 ), 7000 ) ),
			SlotKey::TRUCKS   => array( self::priced( Builds::truck( '139' ), 5000 ), self::priced( Builds::truck( '144' ), 5200 ), self::priced( Builds::truck( '149' ), 5400 ), self::priced( Builds::truck( '169' ), 5600 ) ),
			SlotKey::WHEELS   => array( self::priced( Builds::wheel( '52', 301 ), 3000 ), self::priced( Builds::wheel( '54', 302 ), 3200 ), self::priced( Builds::wheel( '58', 303 ), 3400 ) ),
			SlotKey::RISERS   => array( self::priced( Builds::riser( '0.125', 401 ), 500 ), self::priced( Builds::riser( '0.25', 402 ), 600 ) ),
			SlotKey::BEARINGS => array( self::priced( Builds::bearings( '8', 501 ), 1500 ) ),
			SlotKey::HARDWARE => array( self::priced( Builds::bolts( '1', 601 ), 400 ), self::priced( Builds::bolts( '1.25', 602 ), 450 ) ),
			SlotKey::GRIP     => array( self::priced( Builds::grip( '9', 701 ), 800 ) ),
		);
	}
}
