<?php
/**
 * The columns of the specs sheet.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row per product or variation. The headings are the same in every language, as the spec keys are, so a sheet
 * exported from one shop reads in another: `id`, `sku`, `name` (for the reader; an import passes over it),
 * `spec_table` (a chart's name), `spec_size`, from 1.0.0 `layer_image` (a part's own Layer image, by its file's name
 * on export, and by that or its attachment ID on import), then a column per spec key.
 *
 * @since 0.3.0
 */
final class SpecSheet {

	/**
	 * The columns that are not spec keys.
	 */
	public const string ID    = 'id';
	public const string SKU   = 'sku';
	public const string NAME  = 'name';
	public const string TABLE = 'spec_table';
	public const string SIZE  = 'spec_size';

	/**
	 * A part's own Layer image: an attachment's ID or an image's file name (D-287).
	 *
	 * @since 1.0.0
	 */
	public const string LAYER = 'layer_image';

	/**
	 * Every column, in the order an export writes them: `pack_wheels` last, from 1.8.0 (D-1902).
	 *
	 * @since 0.3.0
	 *
	 * @return list<string>
	 */
	public static function columns(): array {
		return array( self::ID, self::SKU, self::NAME, self::TABLE, self::SIZE, self::LAYER, ...self::specs(), PackColumn::NAME );
	}

	/**
	 * The spec keys: the rules' and, from 1.8.0, `bushing_colour`, which the 3D view alone reads (D-2011).
	 *
	 * @since 0.3.0
	 *
	 * @return list<string>
	 */
	public static function specs(): array {
		return array( ...array_map( static fn( SpecKey $key ): string => $key->value, SpecKey::cases() ), BushingColour::KEY );
	}

	/**
	 * Where each known column sits in a heading row, and the known ones that are there twice. A heading is matched
	 * whatever its case; one this version does not know is passed over.
	 *
	 * @since 0.3.0
	 *
	 * @param list<string> $header The heading row.
	 * @return array{columns: array<string, int>, twice: list<string>}
	 */
	public static function map( array $header ): array {
		$columns = array();
		$twice   = array();
		foreach ( $header as $at => $heading ) {
			$name = strtolower( $heading );
			if ( ! in_array( $name, self::columns(), true ) ) {
				continue;
			}
			if ( isset( $columns[ $name ] ) ) {
				$twice[] = $name;
				continue;
			}
			$columns[ $name ] = $at;
		}
		return array(
			'columns' => $columns,
			'twice'   => array_values( array_unique( $twice ) ),
		);
	}
}
