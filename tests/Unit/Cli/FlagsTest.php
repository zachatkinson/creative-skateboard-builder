<?php
/**
 * Flags.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cli;

use CreativeBranding\SkateboardBuilder\Cli\Flags;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/Support/wp-cli-double.php';

/**
 * W6-15 of the 1.13.0 whole read (D-3920): the commands read a switch and `--format` one way, through WP-CLI's
 * `get_flag_value()`.
 */
final class FlagsTest extends TestCase {

	public function test_a_switch_is_on_when_given_and_not_false(): void {
		self::assertTrue( Flags::on( array( 'dry-run' => true ), 'dry-run' ) );
		self::assertTrue( Flags::on( array( 'background' => '' ), 'background' ) );
		self::assertFalse( Flags::on( array( 'background' => false ), 'background' ) );
		self::assertFalse( Flags::on( array(), 'dry-run' ) );
	}

	public function test_the_format_is_a_table_unless_another_is_asked(): void {
		self::assertSame( 'json', Flags::format( array( 'format' => 'json' ) ) );
		self::assertSame( 'table', Flags::format( array() ) );
		self::assertSame( 'table', Flags::format( array( 'format' => true ) ) );
	}
}
