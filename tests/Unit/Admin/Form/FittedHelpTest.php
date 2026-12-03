<?php
/**
 * A field's help from the note the page draws under it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\FittedHelp;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-42: a note is the field's help where it fits within HELP_LIMIT characters, and the field is
 * drawn without help otherwise (D-1180), from a class of its own, not 1.6.0's Field (D-1614).
 */
#[CoversMethod( FittedHelp::class, 'on' )]
final class FittedHelpTest extends TestCase {

	private static function help( Field $field ): mixed {
		return $field->toArray()['description'] ?? null;
	}

	public function test_a_note_is_the_help_where_it_fits_and_none_otherwise(): void {
		$field = Field::of( 'rank', 'cbuild_rank', 'Rank', 'integer' );
		$fits  = str_repeat( 'é', Field::HELP_LIMIT );
		self::assertSame( $fits, self::help( FittedHelp::on( $field, $fits ) ), 'counted in characters, not bytes' );
		self::assertNull( self::help( FittedHelp::on( $field, $fits . 'é' ) ), 'one character over' );
		self::assertNull( self::help( FittedHelp::on( $field, '' ) ) );
	}
}
