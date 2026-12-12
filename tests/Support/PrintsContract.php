<?php
/**
 * What any home of the print files answers for a graphic's print files (ALL-R-5, D-2957).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare(strict_types=1);

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;

/**
 * One case, run on the unit tests' double and on the folder itself, so the double answers nothing the folder would
 * not: a service that passed a stem or a name with a path in it found files in the unit tests alone.
 */
trait PrintsContract {

	/**
	 * The home asked, with files of these names in it.
	 *
	 * @param list<string> $names The files' names.
	 */
	abstract protected function printsOf( array $names ): GraphicPrints;

	public function test_a_graphics_print_files_are_its_tokens_alone_and_text_that_is_no_token_has_none(): void {
		$token = str_repeat( 'a', 32 );
		$other = str_repeat( 'b', 32 );
		$home  = $this->printsOf(
			array(
				$token . '.print.7.png',
				$token . '.print.9.jpg',
				$token . '.print.7.png.php',
				$token . '.print.0.png',
				$token . '.print.7.gif',
				$token . '.png',
				$other . '.print.7.png',
				'a.print.7.png',
			)
		);
		$found = $home->prints( $token );
		sort( $found );
		self::assertSame( array( $token . '.print.7.png', $token . '.print.9.jpg' ), $found, 'a line\'s file in either type, and no other name' );
		foreach ( array( 'a', '', $token . '.print', substr( $token, 0, 31 ), '../' . $token, strtoupper( $token ) ) as $text ) {
			self::assertSame( array(), $home->prints( $text ), 'no token: ' . $text );
		}
	}
}
