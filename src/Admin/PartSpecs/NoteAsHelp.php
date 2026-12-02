<?php
/**
 * A Part specs note as its field's help.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives a field the note the page draws under it as its help, where the note is within Field::HELP_LIMIT. A note is
 * written for the page, and one that names a long attribute or chart can be over the limit, so the field is then drawn
 * without (the 1.6.0 cohesion review's §1.13, D-1180).
 *
 * @since 1.7.0 From 1.7.0's first split, `PartSpecs\InBuilder::helped()`.
 */
final class NoteAsHelp {

	/**
	 * The field, with the note as its help where it fits.
	 *
	 * @since 1.7.0
	 *
	 * @param Field  $field The field.
	 * @param string $note  The note, translated, or ''.
	 */
	public static function on( Field $field, string $note ): Field {
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $note, 'UTF-8' ) : (int) preg_match_all( '/./us', $note );
		return '' === $note || $length > Field::HELP_LIMIT ? $field : $field->help( $note );
	}
}
