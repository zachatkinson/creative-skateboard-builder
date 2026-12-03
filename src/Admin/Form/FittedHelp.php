<?php
/**
 * A note as a field's help, where it fits.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A note is written for the page, and one that names a long attribute or chart can be over the help's limit, so the
 * field is then drawn without (the 1.6.0 cohesion review's §1.13, D-1180; the cohesion review's C-42). A class of its
 * own, not a method of `Field`, which 1.6.0 shipped: a request that began on 1.6.0 may hold that release's (D-1614).
 *
 * @since 1.7.0
 */
final class FittedHelp {

	/**
	 * The field with the note as its help, where the note is within `Field::HELP_LIMIT` characters.
	 *
	 * @since 1.7.0
	 *
	 * @param Field  $field The field.
	 * @param string $note  The note, translated, or ''.
	 */
	public static function on( Field $field, string $note ): Field {
		// Counted in characters by the pattern alone, which needs no mbstring (#72).
		return '' === $note || preg_match_all( '/./us', $note ) > Field::HELP_LIMIT ? $field : $field->help( $note );
	}
}
