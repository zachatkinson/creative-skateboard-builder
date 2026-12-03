<?php
/**
 * A field's help from the note the page draws under it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-42: a note is the field's help where it fits within HELP_LIMIT characters, and the field is
 * drawn without help otherwise (D-1180).
 */
#[CoversMethod( Field::class, 'helpWhereFits' )]
final class FieldHelpTest extends TestCase {

	private static function help( Field $field ): mixed {
		return $field->toArray()['description'] ?? null;
	}

	public function test_a_note_is_the_help_where_it_fits_and_none_otherwise(): void {
		$field = Field::of( 'rank', 'cbuild_rank', 'Rank', 'integer' );
		$fits  = str_repeat( 'é', Field::HELP_LIMIT );
		self::assertSame( $fits, self::help( $field->helpWhereFits( $fits ) ), 'counted in characters, not bytes' );
		self::assertNull( self::help( $field->helpWhereFits( $fits . 'é' ) ), 'one character over' );
		self::assertNull( self::help( $field->helpWhereFits( '' ) ) );
	}
}
