<?php
/**
 * The rule for the ids of a form's fields, a list's columns and its ranges.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One rule for what an id of the admin kit may be, which Field, Rows and Table each ask, so none of them makes a field
 * only to check an id (the cohesion review's C-60). A class of its own, as `Field` shipped in 1.6.0 and takes no new
 * static method (D-1351).
 *
 * @since 1.7.0
 */
final class FieldId {

	/**
	 * Whether an id is one a field, a list's column or a range may take: lowercase letters, digits and underscores,
	 * starting with a letter, and nothing after them.
	 *
	 * @since 1.7.0
	 *
	 * @param string $id The id.
	 */
	public static function is( string $id ): bool {
		return 1 === preg_match( '/\A[a-z][a-z0-9_]*\z/', $id );
	}
}
