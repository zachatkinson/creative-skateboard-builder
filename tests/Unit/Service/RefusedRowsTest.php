<?php
/**
 * RefusedRows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\RefusedRows;
use PHPUnit\Framework\TestCase;

/**
 * W6-5 of the 1.13.0 whole read (D-3920): the Import tab and `wp cbuild specs import` count a file's refused rows by
 * one rule, each row once however many problems it has.
 */
final class RefusedRowsTest extends TestCase {

	public function test_a_row_is_counted_once_however_many_problems_it_has(): void {
		self::assertSame( 0, RefusedRows::count( array() ) );
		self::assertSame(
			2,
			RefusedRows::count(
				array(
					array(
						'row'  => 3,
						'code' => 'part_missing',
					),
					array(
						'row'  => 3,
						'code' => 'value_unread',
					),
					array(
						'row'  => 5,
						'code' => 'part_missing',
					),
				)
			)
		);
	}
}
