<?php
/**
 * The fields a field is shown with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every field a field is shown with, each of which must hold one of its values (D-1904): what the form and a list's
 * columns check, each one rather than the first (COH-C-6, D-2358). A class of its own, as a release adds no method a
 * request that began on the previous one could miss on `Field` (D-1351).
 *
 * @since 1.9.0
 */
final class Conditions {

	/**
	 * The ids of the fields it is shown with, in the order they were given; none for a field always shown.
	 *
	 * @since 1.9.0
	 *
	 * @param Field $field The field.
	 * @return list<string>
	 */
	public static function of( Field $field ): array {
		$when = $field->toArray()['visibleWhen'] ?? null;
		return is_array( $when ) ? array_map( 'strval', array_keys( $when ) ) : array();
	}
}
