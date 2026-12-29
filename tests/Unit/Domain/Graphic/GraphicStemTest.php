<?php
/**
 * GraphicStem.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use PHPUnit\Framework\TestCase;

/**
 * A4's audit, Routes F7 (D-2700): a graphic uploaded from 1.10.0 is stored under a name keyed by a secret of the
 * site's, so a token seen in a log or an address names no file on a server that reads no rules, as nginx.
 */
final class GraphicStemTest extends TestCase {

	private const string TOKEN = '0123456789abcdef0123456789abcdef';

	private const string KEY = 'fedcba9876543210fedcba9876543210fedcba9876543210fedcba9876543210';

	public function test_the_stem_is_the_first_32_hex_digits_of_the_tokens_hmac_under_the_key(): void {
		$stem = GraphicStem::of( self::TOKEN, self::KEY );
		self::assertSame( substr( hash_hmac( 'sha256', self::TOKEN, self::KEY ), 0, 32 ), $stem );
		self::assertMatchesRegularExpression( '/\A[0-9a-f]{32}\z/', $stem, 'the shape of a token, so every pattern on stored names holds' );
		self::assertNotSame( self::TOKEN, $stem );
		self::assertNotSame( $stem, GraphicStem::of( self::TOKEN, str_repeat( 'a', 64 ) ), 'another key, another name' );
	}

	public function test_a_file_of_the_token_is_named_by_the_stem_with_its_ending_kept(): void {
		$stem = GraphicStem::of( self::TOKEN, self::KEY );
		self::assertSame( $stem . '.png', GraphicStem::name( self::TOKEN . '.png', self::KEY ) );
		self::assertSame( $stem . '-view.webp', GraphicStem::name( self::TOKEN . '-view.webp', self::KEY ) );
		self::assertSame( $stem . '.print.7.jpg', GraphicStem::name( self::TOKEN . '.print.7.jpg', self::KEY ) );
	}

	public function test_a_name_that_is_no_graphics_file_is_kept_as_it_is(): void {
		foreach ( array( 'index.php', '.htaccess', 'web.config', self::TOKEN . '.gif', self::TOKEN . '.png.php', 'x' . self::TOKEN . '.png', '' ) as $name ) {
			self::assertSame( $name, GraphicStem::name( $name, self::KEY ), $name );
		}
	}

	public function test_the_stems_algorithm_and_length_are_named_once_a_tokens_length(): void {
		// A4's lane audit, F6 and F8 (D-2703): the must-use file interpolates these, so its stem is this one.
		self::assertSame( 'sha256', GraphicStem::ALGO );
		self::assertSame( 32, strlen( GraphicStem::of( self::TOKEN, self::KEY ) ) );
		self::assertSame( strlen( GraphicToken::of( random_bytes( 16 ) ) ), strlen( GraphicStem::of( self::TOKEN, self::KEY ) ), 'a stem has the shape of a token' );
		self::assertSame( substr( hash_hmac( GraphicStem::ALGO, self::TOKEN, self::KEY ), 0, 32 ), GraphicStem::of( self::TOKEN, self::KEY ) );
	}

	public function test_a_stored_name_is_named_back_by_its_token_with_its_ending_kept(): void {
		foreach ( array( '.png', '-view.webp', '.print.7.jpg' ) as $ending ) {
			$stored = GraphicStem::name( self::TOKEN . $ending, self::KEY );
			self::assertSame( self::TOKEN . $ending, GraphicStem::named( $stored, self::TOKEN ), $ending );
		}
		self::assertSame( self::TOKEN, GraphicStem::named( GraphicStem::of( self::TOKEN, self::KEY ), self::TOKEN ) );
	}

	public function test_the_folders_mark_is_the_keys_hmac_of_a_fixed_word_and_names_no_file(): void {
		// A4's lane audit, F2 (D-2705): the folder keeps it, so a key other than its files' is told.
		$mark = GraphicStem::mark( self::KEY );
		self::assertSame( hash_hmac( 'sha256', 'folder', self::KEY ), $mark );
		self::assertNotSame( $mark, GraphicStem::mark( str_repeat( 'a', 64 ) ) );
		self::assertSame( 64, strlen( $mark ), 'not a stem\'s length, so no graphic\'s name' );
	}
}
