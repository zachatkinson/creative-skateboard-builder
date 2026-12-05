<?php
/**
 * The presets document from the Build tab's rows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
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
			$preset = is_array( $row ) ? self::preset( $row ) : null;
			if ( null !== $preset ) {
				$presets[] = $preset;
			}
		}
		return array(
			'schema_version' => 1,
			'presets'        => $presets,
		);
	}

	/**
	 * One preset from its row, or null where it has no name and no pick.
	 *
	 * @param array<mixed> $row The row.
	 * @return array<string, mixed>|null
	 */
	private static function preset( array $row ): ?array {
		$picks       = self::picks( $row['picks'] ?? null );
		$name        = SentFields::text( $row, 'name' );
		$description = SentFields::text( $row, 'description' );
		if ( '' === $name && array() === $picks ) {
			return null;
		}
		$preset = compact( 'name', 'picks' );
		if ( '' !== $description ) {
			$preset['description'] = $description;
		}
		// A rider photo, by its attachment's ID (D-252); anything else is kept as sent, for the schema to refuse.
		$image = SentFields::text( $row, 'image' );
		if ( '' !== $image ) {
			$id              = PostId::of( $image );
			$preset['image'] = $id > 0 ? $id : $image;
		}
		return $preset;
	}

	/**
	 * A preset's picks: each slot's part, where it sent an ID.
	 *
	 * @param mixed $sent The picks as sent.
	 * @return array<int|string, int>
	 */
	private static function picks( mixed $sent ): array {
		$picks = array();
		foreach ( SentFields::map( $sent ) as $slot => $part ) {
			$ids = SentFields::ids( array( $part ) );
			if ( array() !== $ids ) {
				$picks[ $slot ] = $ids[0];
			}
		}
		return $picks;
	}
}
