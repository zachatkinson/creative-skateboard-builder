<?php
/**
 * GraphicRoom, Graphic, GraphicOwner and GraphicToken.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRoom;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;

/**
 * A session keeps at most five graphics, a setting; a sixth replaces the oldest unordered one (spec: Your own graphic,
 * Rate). Who owns a graphic, and the token that names it.
 */
final class GraphicRoomTest extends TestCase {

	public function test_a_session_with_room_replaces_nothing(): void {
		self::assertNull( GraphicRoom::replaced( array(), 5 ) );
		self::assertNull( GraphicRoom::replaced( self::kept( 4 ), 5 ) );
	}

	public function test_a_sixth_replaces_the_oldest(): void {
		$kept = self::kept( 5 );
		self::assertSame( $kept[0]->token, GraphicRoom::replaced( array_reverse( $kept ), 5 ) );
	}

	public function test_one_an_order_holds_is_never_replaced(): void {
		$kept    = self::kept( 3 );
		$kept[0] = self::graphic( 'a', '2026-12-01 00:00:00', 12 );
		self::assertSame( $kept[1]->token, GraphicRoom::replaced( $kept, 3 ) );
	}

	public function test_a_session_past_a_lowered_limit_replaces_the_oldest_still(): void {
		$kept = self::kept( 7 );
		self::assertSame( $kept[0]->token, GraphicRoom::replaced( $kept, 5 ) );
	}

	// Uploads are kept to the second, so a visitor who uploads twice in one loses the one the store kept first.
	public function test_two_of_the_same_second_go_by_the_order_they_were_kept(): void {
		$kept = array( self::graphic( 'b', '2026-12-01 00:00:00' ), self::graphic( 'a', '2026-12-01 00:00:00' ), self::graphic( 'c', '2026-12-01 00:00:00' ) );
		self::assertSame( 'b', GraphicRoom::replaced( $kept, 3 ) );
		self::assertSame( 'c', GraphicRoom::replaced( array_reverse( $kept ), 3 ) );
		$later = array( self::graphic( 'z', '2026-12-02 00:00:00' ), self::graphic( 'y', '2026-12-01 00:00:00' ) );
		self::assertSame( 'y', GraphicRoom::replaced( $later, 2 ), 'an older one first wherever it is kept' );
	}

	public function test_a_session_whose_every_graphic_an_order_holds_is_full(): void {
		$kept = array( self::graphic( 'a', '2026-12-01 00:00:00', 3 ), self::graphic( 'b', '2026-12-02 00:00:00', 4 ) );
		try {
			GraphicRoom::replaced( $kept, 2 );
			self::fail( 'A full session took another graphic.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Full, $refused->reason );
			self::assertSame( 'cbuild_graphic_full', $refused->getMessage() );
		}
	}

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

	/**
	 * @return list<Graphic>
	 */
	private static function kept( int $count ): array {
		$kept = array();
		for ( $day = 1; $day <= $count; ++$day ) {
			$kept[] = self::graphic( 'g' . $day, sprintf( '2026-12-%02d 00:00:00', $day ) );
		}
		return $kept;
	}

	private static function graphic( string $token, string $uploaded, int $order = 0 ): Graphic {
		return KeptGraphics::png( $token, 'user:1', 20, 30, 100, uploaded: new DateTimeImmutable( $uploaded, new DateTimeZone( 'UTC' ) ), order: $order );
	}
}
