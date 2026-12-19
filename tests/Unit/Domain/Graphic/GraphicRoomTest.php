<?php
/**
 * Graphic, GraphicOwner and GraphicToken.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;

/**
 * Who owns a graphic, and the token that names it.
 */
final class GraphicRoomTest extends TestCase {

	public function test_a_graphic_says_whether_an_order_holds_it_and_its_file(): void {
		$graphic = self::graphic( 'a', '2026-12-01 00:00:00' );
		self::assertFalse( $graphic->ordered() );
		self::assertTrue( self::graphic( 'a', '2026-12-01 00:00:00', 1 )->ordered() );
		self::assertSame( 'a.png', $graphic->fileName() );
	}

	public function test_an_owner_is_a_user_or_a_sessions_token_never_kept_as_sent(): void {
		self::assertSame( 'user:12', GraphicOwner::signedIn( 12 )->key );
		self::assertSame( 12, GraphicOwner::signedIn( 12 )->userId() );
		$session = GraphicOwner::session( 'secret' );
		self::assertSame( 'session:' . hash( 'sha256', 'secret' ), $session->key );
		self::assertSame( 0, $session->userId() );
		self::assertStringNotContainsString( 'secret', $session->key );
		self::assertSame( 0, GraphicOwner::kept( 'user:x' )->userId() );
		self::assertSame( 7, GraphicOwner::kept( 'user:7' )->userId() );
		self::assertSame( 0, GraphicOwner::kept( 'session:7' )->userId() );
		self::assertSame( 'user:7', GraphicOwner::kept( 'user:7' )->key );
	}

	public function test_a_token_is_thirty_two_hex_digits(): void {
		self::assertTrue( GraphicToken::is( str_repeat( 'a0', 16 ) ) );
		self::assertFalse( GraphicToken::is( str_repeat( 'A0', 16 ) ) );
		self::assertFalse( GraphicToken::is( str_repeat( 'a', 31 ) ) );
		self::assertFalse( GraphicToken::is( str_repeat( 'a', 33 ) ) );
		self::assertFalse( GraphicToken::is( '../' . str_repeat( 'a', 29 ) ) );
		self::assertFalse( GraphicToken::is( str_repeat( 'a', 32 ) . "\n" ) );
		self::assertSame( 32, strlen( GraphicToken::of( str_repeat( "\x01", 16 ) ) ) );
		self::assertSame( str_repeat( '01', 16 ), GraphicToken::of( str_repeat( "\x01", 16 ) ) );
		self::assertSame( '[0-9a-f]{32}', GraphicToken::ROUTE );
	}

	// Audit SEC-3 (D-2272): a token's files by every type's ending, and the token a folder's file is named by.
	public function test_a_tokens_files_are_named_by_each_types_ending_and_read_back_from_them(): void {
		$token = str_repeat( 'ab', 16 );
		self::assertSame( array( $token . '.jpg', $token . '-view.webp', $token . '-view.jpg', $token . '.png', $token . '-view.png' ), GraphicToken::files( $token ), 'each type\'s print file and display copies (D-2297)' );
		self::assertSame( $token, GraphicToken::ofFile( $token . '-view.webp' ) );
		self::assertSame( $token, GraphicToken::ofFile( $token . '-view.png' ) );
		self::assertNull( GraphicToken::ofFile( $token . '-view.gif' ) );
		self::assertNull( GraphicToken::ofFile( $token . '-thumb.webp' ) );
		self::assertSame( $token, GraphicToken::ofFile( $token . '.png' ) );
		self::assertSame( $token, GraphicToken::ofFile( $token . '.jpg' ) );
		self::assertNull( GraphicToken::ofFile( $token . '.gif' ), 'no type of the plugin\'s' );
		self::assertNull( GraphicToken::ofFile( $token . '.png.php' ) );
		// A4's audit, A-2 (D-2685): a line's print file is its graphic's, so the sweep finds one left without a record.
		self::assertSame( $token, GraphicToken::ofFile( $token . '.print.7.png' ) );
		self::assertSame( $token, GraphicToken::ofFile( $token . '.print.7.jpg' ) );
		self::assertNull( GraphicToken::ofFile( $token . '.print.7.gif' ) );
		self::assertNull( GraphicToken::ofFile( $token . 'png' ), 'no dot' );
		self::assertNull( GraphicToken::ofFile( $token ) );
		self::assertNull( GraphicToken::ofFile( strtoupper( $token ) . '.png' ) );
		self::assertNull( GraphicToken::ofFile( 'index.php' ) );
		self::assertNull( GraphicToken::ofFile( '.htaccess' ) );
	}

	private static function graphic( string $token, string $uploaded, int $order = 0 ): Graphic {
		return KeptGraphics::png( $token, 'user:1', 20, 30, 100, uploaded: new DateTimeImmutable( $uploaded, new DateTimeZone( 'UTC' ) ), order: $order );
	}
}
