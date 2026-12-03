<?php
/**
 * An object's fields keyed by slot.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * An object's fields read as a map keyed by slot. A class of its own, as 1.6.0's `Fields` has no such method, and a
 * request that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class KeyedFields {

	/**
	 * The object's fields as a map keyed by slot: each name must be a key, as `Fields::isKey()` reads one, and each value is
	 * what $read makes of it. A preset's picks and a kit's slot questions read so (the 1.6.0 audit's S1-13).
	 *
	 * @since 1.7.0
	 *
	 * @template T
	 *
	 * @param Fields              $fields The object's fields.
	 * @param \Closure(string): T $read   Reads one field by its name.
	 * @return array<string, T>
	 *
	 * @throws InvalidDocument When a name is not a key, or as $read throws.
	 */
	public static function of( Fields $fields, \Closure $read ): array {
		$keyed = array();
		foreach ( $fields->names() as $name ) {
			if ( ! Fields::isKey( $name ) ) {
				$refused = InvalidDocument::because( DocumentError::BadKey, $fields->path( $name ) );
				throw $refused;
			}
			$keyed[ $name ] = $read( $name );
		}
		return $keyed;
	}
}
