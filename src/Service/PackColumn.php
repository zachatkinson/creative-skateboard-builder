<?php
/**
 * The specs sheet's `pack_wheels` column.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Wheels in this pack" as a specs sheet holds it (M18, L2-3, D-1902): the wheels' SKUs in order, separated by commas,
 * a product with no SKU named `id:` and its ID, as WooCommerce's own product CSV names one. An empty cell leaves the
 * pack as it is, as an empty `layer_image` does; the "Mixed pack" tick is the Part specs panel's alone. A cell is held
 * to the panel's rule (`PackWheels`), and a page of rows is read together: its packs, its names and which of the
 * wheels are wheel parts, a few reads a page and not a few a row. A pack is kept on its product, as the panel keeps it
 * (D-1901), so a cell on a size's row is refused with the product's name (`PackOnSize`, #256, D-2171).
 *
 * @since 1.8.0
 */
final class PackColumn {

	/**
	 * The column's heading.
	 *
	 * @since 1.8.0
	 */
	public const string NAME = 'pack_wheels';

	/**
	 * The product whose pack each of the page's parts takes, by part.
	 *
	 * @var array<int, int>
	 */
	private array $owners = array();

	/**
	 * The packs the page's parts hold, by part.
	 *
	 * @var array<int, array{wheels: list<int>, mixed: bool}>
	 */
	private array $held = array();

	/**
	 * The product each name on the page names, by the name.
	 *
	 * @var array<string, int>
	 */
	private array $found = array();

	/**
	 * Of the products the page names, those that are published wheel parts.
	 *
	 * @var list<int>
	 */
	private array $wheels = array();

	/**
	 * The SKU of each product the page's packs list, now or once written, '' for none: `listed()` names them.
	 *
	 * @var array<int, string>
	 */
	private array $names = array();

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks $packs The packs. Since 1.9.0 packs that tell each size's product too (`PackHolders`); others,
	 *                          as 1.8.0's, have a size's row read as its own.
	 * @param PartSpecs  $parts The products, by SKU.
	 */
	public function __construct( private WheelPacks $packs, private PartSpecs $parts ) {}

	/**
	 * The column of a page of rows, read for them together.
	 *
	 * @since 1.8.0
	 *
	 * @param array<int, int>    $parts Each row's part, 0 for none, by the row's place on the page.
	 * @param array<int, string> $cells Each row's cell, by the same place.
	 */
	public function page( array $parts, array $cells ): self {
		$page  = clone $this;
		$asked = array();
		$names = array();
		foreach ( $parts as $at => $part ) {
			$cell = trim( $cells[ $at ] ?? '' );
			if ( $part > 0 && '' !== $cell ) {
				$asked[] = $part;
				$names   = array( ...$names, ...self::split( $cell ) );
			}
		}
		$page->held   = array() === $asked ? array() : $this->packs->held( ...$asked );
		$page->owners = array() === $asked ? array() : PackOnSize::holders( $this->packs )?->holders( ...$asked ) ?? array();
		$page->found  = $this->found( array_unique( $names ) );
		$page->wheels = array() === $page->found ? array() : $this->packs->wheelParts( ...array_values( array_unique( $page->found ) ) );
		$listed       = array_merge( array_values( $page->found ), PackOnSize::products( $page->owners ), ...array_column( $page->held, 'wheels' ) );
		$page->names  = array() === $listed ? array() : $this->packs->skus( ...array_unique( $listed ) );
		return $page;
	}

	/**
	 * What a row's cell asks of its part's pack: the wheels to list, or null to leave the pack as it is; what is
	 * wrong; and the change, from what the pack lists to what it would.
	 *
	 * @since 1.8.0
	 *
	 * @param string $cell The cell.
	 * @param int    $part The row's part.
	 * @return array{0: list<int>|null, 1: list<array{key: string, code: string, text: string}>, 2: array{key: string, from: string, to: string}|null}
	 */
	public function asked( string $cell, int $part ): array {
		$names = self::split( $cell );
		if ( array() === $names ) {
			return array( null, array(), null );
		}
		$product = PackOnSize::product( $this->owners, $part );
		if ( null !== $product ) {
			return array( null, array( self::problem( PackOnSize::CODE, self::listed( array( $product ), $this->names ) ) ), null );
		}
		$problems = array();
		$asked    = array();
		foreach ( $names as $name ) {
			if ( isset( $this->found[ $name ] ) ) {
				$asked[] = $this->found[ $name ];
				continue;
			}
			$problems[] = self::problem( SpecImport::PART_MISSING, $name );
		}
		$kept = PackWheels::kept( $asked, $part, $this->wheels );
		foreach ( $kept['refused'] as $refused ) {
			$problems[] = self::problem( $refused['code'], self::listed( array( $refused['part'] ), $this->names ) );
		}
		$was = $this->held[ $part ]['wheels'] ?? array();
		if ( array() !== $problems || $was === $kept['wheels'] ) {
			return array( null, $problems, null );
		}
		return array(
			$kept['wheels'],
			array(),
			array(
				'key'  => self::NAME,
				'from' => self::listed( $was, $this->names ),
				'to'   => self::listed( $kept['wheels'], $this->names ),
			),
		);
	}

	/**
	 * A pack's wheels as a sheet names them, for the export, on its product's row alone.
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts The parts a page exports.
	 * @return array<int, string> The cell of each part that lists wheels, by part.
	 */
	public function cells( int ...$parts ): array {
		// A size takes its product's pack, on the product's row; a pack of its own, left from 1.8.0, is not read
		// (D-2171), so it is not written either, or the sheet's round trip would refuse the row (D-2373).
		$owners = PackOnSize::holders( $this->packs )?->holders( ...$parts ) ?? array();
		$own    = array_values( array_filter( $parts, static fn( int $part ): bool => null === PackOnSize::product( $owners, $part ) ) );
		$held   = array() === $own ? array() : $this->packs->held( ...$own );
		$skus   = $this->packs->skus( ...array_unique( array_merge( array(), ...array_column( $held, 'wheels' ) ) ) );
		$cells  = array();
		foreach ( $held as $part => $pack ) {
			if ( array() !== $pack['wheels'] ) {
				$cells[ $part ] = self::listed( $pack['wheels'], $skus );
			}
		}
		return $cells;
	}

	/**
	 * The names in a cell, in order: each trimmed, an empty one passed over.
	 *
	 * @param string $cell The cell.
	 * @return list<string>
	 */
	private static function split( string $cell ): array {
		$names = array();
		foreach ( explode( ',', $cell ) as $name ) {
			$name = trim( $name );
			if ( '' !== $name ) {
				$names[] = $name;
			}
		}
		return $names;
	}

	/**
	 * The product each name names: `id:` and an ID names the product of that ID, anything else is a SKU.
	 *
	 * @param array<int, string> $names The names, each once.
	 * @return array<string, int>
	 */
	private function found( array $names ): array {
		$found = array();
		$skus  = array();
		$ids   = array();
		foreach ( $names as $name ) {
			$id = str_starts_with( strtolower( $name ), WheelPacks::BY_ID ) ? substr( $name, strlen( WheelPacks::BY_ID ) ) : null;
			if ( null === $id ) {
				$skus[] = $name;
				continue;
			}
			$number = PostId::of( $id );
			if ( $number > 0 ) {
				$ids[ $name ] = $number;
			}
		}
		$real = array() === $ids ? array() : $this->packs->skus( ...array_values( array_unique( $ids ) ) );
		foreach ( $ids as $name => $id ) {
			if ( isset( $real[ $id ] ) ) {
				$found[ $name ] = $id;
			}
		}
		return $found + ( array() === $skus ? array() : $this->parts->bySku( ...$skus ) );
	}

	/**
	 * Wheels as a sheet names them, the one rule (D-2010): each by its SKU, or `id:` and its ID where it has none, as
	 * WooCommerce's own product CSV names one; a comma and a space between.
	 *
	 * @param list<int>          $wheels The wheels, in order.
	 * @param array<int, string> $skus   Their SKUs, '' or missing for none.
	 */
	private static function listed( array $wheels, array $skus ): string {
		return implode( ', ', array_map( static fn( int $wheel ): string => '' === ( $skus[ $wheel ] ?? '' ) ? WheelPacks::BY_ID . $wheel : $skus[ $wheel ], $wheels ) );
	}

	/**
	 * A problem with the column.
	 *
	 * @param string $code The code.
	 * @param string $text What it names.
	 * @return array{key: string, code: string, text: string}
	 */
	private static function problem( string $code, string $text ): array {
		return array(
			'key'  => self::NAME,
			'code' => $code,
			'text' => $text,
		);
	}
}
