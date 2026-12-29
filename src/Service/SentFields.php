<?php
/**
 * A form's fields as the browser sent them, read field by field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureParser;
use CreativeBranding\SkateboardBuilder\Domain\Measure\PlainDecimal;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin's forms arrive as the browser sent them. The Build tab's documents, the assembly fields and the plugin's
 * settings read them through these, so a field is trimmed, a box is ticked and an ID is whole the same way in every
 * form (S2-1, D-1174; the cohesion review's C-34, D-1238, D-1582).
 *
 * @since 1.7.0 As `KitEditor\Typed`, the Build tab's alone.
 */
final class SentFields {

	/**
	 * A field's text, trimmed; empty when it was not sent or is not text.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $fields The fields.
	 * @param string       $name   The field.
	 */
	public static function text( array $fields, string $name ): string {
		$value = $fields[ $name ] ?? '';
		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * Whether a box was ticked: its field was sent with anything in it.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $fields The fields.
	 * @param string       $name   The field.
	 */
	public static function on( array $fields, string $name ): bool {
		return '' !== self::text( $fields, $name );
	}

	/**
	 * The fields named that hold text, trimmed, in the order named; one left empty is left out (S2-21).
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $fields The fields.
	 * @param list<string> $names  The fields to read.
	 * @return array<string, string>
	 */
	public static function filled( array $fields, array $names ): array {
		$filled = array();
		foreach ( $names as $name ) {
			$text = self::text( $fields, $name );
			if ( '' !== $text ) {
				$filled[ $name ] = $text;
			}
		}
		return $filled;
	}

	/**
	 * A list of fields, or none when it is not one.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value What was sent.
	 * @return array<mixed>
	 */
	public static function map( mixed $value ): array {
		return is_array( $value ) ? $value : array();
	}

	/**
	 * The IDs in what was sent: whole numbers of one or more, each once, in the order sent.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value What was sent.
	 * @return list<int>
	 */
	public static function ids( mixed $value ): array {
		$ids = array();
		foreach ( self::map( $value ) as $sent ) {
			$id = is_string( $sent ) ? self::id( $sent ) : null;
			if ( null !== $id ) {
				$ids[ $id ] = $id;
			}
		}
		return array_values( $ids );
	}

	/**
	 * An ID as typed: a whole number of one or more, 18 digits at most; null where the text is not one.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text What was typed.
	 */
	public static function id( string $text ): ?int {
		// `Domain\Kit\PostId`'s rule, its one home (the 1.11.0 audit's ALL-C-2).
		$id = PostId::of( $text );
		return $id > 0 ? $id : null;
	}

	/**
	 * A measure as the documents write one: a decimal with a point and no zeros it does not need. Text that is no
	 * measure is returned as typed.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text      What was typed.
	 * @param Unit   $unit      The unit an unmarked number is in.
	 * @param string $separator The shop's decimal separator.
	 */
	public static function measure( string $text, Unit $unit, string $separator ): string {
		$read = MeasureParser::read( UnitSigns::marked( $text ), $unit, $separator );
		if ( null === $read ) {
			return $text;
		}
		return PlainDecimal::of( $read->decimal() );
	}
}
