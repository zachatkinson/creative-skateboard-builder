<?php
/**
 * The presets document from the Build tab's rows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Service\SentFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The presets card's rows become the presets document here; whether the kit accepts them is `PresetCheck`'s to say
 * (S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class PresetsDocument {

	/**
	 * The presets document from the tab's rows. A row with no name and no pick is no row.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $rows The rows.
	 * @return array{schema_version: int, presets: list<array<string, mixed>>}
	 */
	public static function from( array $rows ): array {
		$presets = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$picks = array();
			foreach ( SentFields::map( $row['picks'] ?? null ) as $slot => $part ) {
				$ids = SentFields::ids( array( $part ) );
				if ( array() !== $ids ) {
					$picks[ $slot ] = $ids[0];
				}
			}
			$name        = SentFields::text( $row, 'name' );
			$description = SentFields::text( $row, 'description' );
			if ( '' === $name && array() === $picks ) {
				continue;
			}
			$preset = compact( 'name', 'picks' );
			if ( '' !== $description ) {
				$preset['description'] = $description;
			}
			// A rider photo, by its attachment's ID (D-252); anything else is kept as sent, for the schema to refuse.
			$image = SentFields::text( $row, 'image' );
			if ( '' !== $image ) {
				$preset['image'] = ctype_digit( $image ) ? (int) $image : $image;
			}
			$presets[] = $preset;
		}
		return array(
			'schema_version' => 1,
			'presets'        => $presets,
		);
	}
}
