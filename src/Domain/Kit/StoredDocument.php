<?php
/**
 * A kit's document as its product stores it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function array_is_list;
use function is_array;
use function is_string;
use function json_decode;

/**
 * Each of a kit's documents is stored as the JSON text of an object, its slashes and letters as they are. It was
 * `Support\StoredKit`'s until 1.7.0, beside the product's reading (the 1.6.0 audit's S2-18, D-1631).
 *
 * @since 1.7.0
 */
final class StoredDocument {

	/**
	 * The document stored, decoded, or null where what is stored is not the JSON text of an object.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $stored What is stored.
	 * @return array<string, mixed>|null
	 */
	public static function decode( mixed $stored ): ?array {
		$decoded = is_string( $stored ) ? json_decode( $stored, true ) : null;
		if ( ! is_array( $decoded ) || array_is_list( $decoded ) ) {
			return null;
		}
		/** @var array<string, mixed> $decoded */
		return $decoded;
	}

	/**
	 * The text a document is stored as, or null where it has a value JSON cannot write, such as a float that is not a
	 * number. A string that is not UTF-8 is written with U+FFFD in place of what does not read.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed> $document The document.
	 */
	public static function encode( array $document ): ?string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- The domain has no WordPress (STANDARDS.md); the flags do what wp_json_encode()'s retry did.
		$text = json_encode( $document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
		return false === $text ? null : $text;
	}
}
