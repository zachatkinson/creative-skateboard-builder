<?php
/**
 * The admin forms' fields as the tests read them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;

/**
 * A form's fields by ID, and the width guide's columns and range words, which the Build tab's cards' tests and the
 * form's own each wrote for themselves (the 1.11.0 release audit's ALL-K2-5, ALL-K2-25).
 */
final class FormFields {

	/**
	 * A form's fields as the script reads them, by ID, each with the control a refusal sends focus to (`at`), which the
	 * description carries apart from what the script reads.
	 *
	 * @param iterable<Field> $fields The fields.
	 * @return array<string, array<string, mixed>>
	 */
	public static function byId( iterable $fields ): array {
		$found = array();
		foreach ( $fields as $field ) {
			$found[ (string) $field->toArray()['id'] ] = $field->toArray() + array( 'at' => $field->controlId() );
		}
		return $found;
	}

	/**
	 * The width guide's columns: a shoe size and the board widths it takes.
	 *
	 * @return list<Field>
	 */
	public static function columns(): array {
		return array(
			Field::of( 'size', '[size]', 'Shoe size', 'text' )->rules( required: true, maxLength: 8 ),
			Field::of( 'from', '[from]', 'From', 'number' )->suffix( 'in' ),
			Field::of( 'to', '[widths][to]', 'To', 'number' ),
		);
	}

	/**
	 * A range's words: both ends, the first alone, the second alone.
	 *
	 * @return array{both: string, from: string, to: string}
	 */
	public static function spans(): array {
		return array(
			'both' => '%1$s to %2$s',
			'from' => 'From %s',
			'to'   => 'Up to %s',
		);
	}
}
