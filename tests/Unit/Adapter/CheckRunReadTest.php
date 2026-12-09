<?php
/**
 * The Catalogue check's last run, read from its options.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\CheckRunRead;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): what the options hold, read as a run (D-790).
 */
#[CoversClass( CheckRunRead::class )]
final class CheckRunReadTest extends TestCase {

	public function test_a_run_is_its_time_and_its_findings_that_are_maps_fresh_while_the_option_says_1(): void {
		$stored = array(
			'ran'      => 1700,
			'findings' => array(
				3 => array( 'code' => 'a' ),
				4 => 'broken',
				7 => array( 'code' => 'b' ),
			),
		);

		self::assertSame(
			array(
				'ran'      => 1700,
				'findings' => array( array( 'code' => 'a' ), array( 'code' => 'b' ) ),
				'fresh'    => true,
			),
			CheckRunRead::of( $stored, '1' )
		);
		self::assertFalse( CheckRunRead::of( $stored, '0' )['fresh'] ?? null );
		self::assertFalse( CheckRunRead::of( $stored, 1 )['fresh'] ?? null, 'the option holds text' );
	}

	public function test_anything_else_held_is_no_run(): void {
		self::assertNull( CheckRunRead::of( null, '1' ) );
		self::assertNull( CheckRunRead::of( 'run', '1' ) );
		self::assertNull( CheckRunRead::of( array( 'findings' => array() ), '1' ) );
		self::assertNull( CheckRunRead::of( array( 'ran' => '1700', 'findings' => array() ), '1' ) );
		self::assertNull( CheckRunRead::of( array( 'ran' => 1700 ), '1' ) );
		self::assertNull( CheckRunRead::of( array( 'ran' => 1700, 'findings' => 'none' ), '1' ) );
	}
}
