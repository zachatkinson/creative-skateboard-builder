<?php
/**
 * One of the settings' terms as the admin kit's field, from its description.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A term's field, drawn from the description the tab read once. `Terms::field()` described every term to draw one,
 * and the tab draws about 35, so the work grew with the square of the terms (the 1.11.0 audit's ALL-A-8, D-3316).
 * `Terms::field()` stays, drawing through this, for a caller that wants one field. A class of its own, `Terms` being
 * 1.7.0's (D-1351).
 *
 * @since 1.11.0
 */
final class TermField {

	/**
	 * One of the terms as the admin kit describes it, at the control the page drew: a choice of the page's as radio
	 * buttons (D-870), a box as a toggle, and the page's limits as its rules. Where the site's upload limit holds the
	 * Largest file, the kit's help says so in place of its own (D-2486).
	 *
	 * @since 1.11.0
	 *
	 * @param string                                                                                                                                                                                   $name  The term.
	 * @param array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string} $term  Its description, as `Terms::described()` gives it.
	 * @param string                                                                                                                                                                                   $value What it shows.
	 * @param UploadCap|null                                                                                                                                                                           $cap   The site's upload limit; null for none.
	 */
	public static function of( string $name, array $term, string $value, ?UploadCap $cap = null ): Field {
		$type = match ( true ) {
			'checkbox' === $term['type'] => 'boolean',
			isset( $term['most'] )       => 'integer',
			default                      => 'text',
		};
		$held  = UploadLimits::BYTES_KEY === $name && null !== $cap ? $cap->help( $value ) : '';
		$help  = '' === $held ? $term['help'] : $held;
		$field = Field::of( $name, Controls::termName( $name ), $term['label'], $type )
			->value( $value )
			->help( isset( $term['most'] ) ? self::ranged( $help, $term['min'] ?? 0, $term['most'], $term['unit'] ?? '' ) : $help )
			->at( Controls::term( $name ) );
		if ( isset( $term['options'] ) ) {
			$field = $field->control( 'radio' )->choices( $term['options'] );
		}
		// DataForm's integer control draws no unit after the number: a whole number's unit is in its help (D-2259).
		if ( isset( $term['unit'] ) && 'integer' !== $type ) {
			$field = $field->suffix( $term['unit'] );
		}
		if ( 'textarea' === $term['type'] ) {
			$field = $field->control( 'textarea' );
		}
		// From 1.11.0 the reasons' field shows the plugin's three while it is empty (#353, D-3274).
		if ( isset( $term['placeholder'] ) ) {
			$field = $field->placeholder( $term['placeholder'] );
		}
		if ( isset( $term['most'] ) ) {
			return $field->rules( required: true, min: $term['min'] ?? null, max: $term['most'] );
		}
		return isset( $term['max'] ) ? $field->rules( maxLength: $term['max'] ) : $field;
	}

	/**
	 * A whole number's help, with its range and its unit, if it has one, after it (the 1.9.0 audit's D-10, D-2259).
	 *
	 * @param string $help  The field's help, a sentence.
	 * @param int    $least The least it may be.
	 * @param int    $most  The most it may be.
	 * @param string $unit  Its unit, such as MB, or empty for none.
	 */
	private static function ranged( string $help, int $least, int $most, string $unit ): string {
		if ( '' === $unit ) {
			/* translators: 1: a field's help, a sentence. 2: the least the setting may be, such as 1. 3: the most, such as 50. */
			return sprintf( __( '%1$s From %2$s to %3$s.', 'creative-skateboard-builder' ), $help, self::number( $least ), self::number( $most ) );
		}
		/* translators: 1: a field's help, a sentence. 2: the least the setting may be, such as 1. 3: the most, such as 50. 4: its unit, such as MB or days. */
		return sprintf( __( '%1$s From %2$s to %3$s %4$s.', 'creative-skateboard-builder' ), $help, self::number( $least ), self::number( $most ), $unit );
	}

	/**
	 * A number as the language writes it, its separators as characters. WordPress keeps French's thousands separator as
	 * the entity `&nbsp;`, which the admin kit draws as text, so it read "10&nbsp;000" (the 1.12.0 walkthrough, D-3732).
	 *
	 * @param int $number The number.
	 */
	private static function number( int $number ): string {
		return html_entity_decode( number_format_i18n( $number ), ENT_QUOTES, 'UTF-8' );
	}
}
