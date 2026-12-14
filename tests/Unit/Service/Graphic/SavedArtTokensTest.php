<?php
/**
 * SavedArtTokens and RemovedGraphics.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\RemovedGraphics;
use CreativeBranding\SkateboardBuilder\Service\SavedArtTokens;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-2747: the graphics a shopper's saved builds hold, one rule that Remove graphic (D-2737) and an upload (D-2745)
 * both read; and what Remove graphic answers.
 */
#[CoversClass( SavedArtTokens::class )]
#[CoversClass( RemovedGraphics::class )]
final class SavedArtTokensTest extends TestCase {

	private const string A = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private const string B = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

	/**
	 * A build a user saved, with a graphic or none.
	 *
	 * @param string      $uuid  Its UUID's last digit.
	 * @param int         $user  Whose.
	 * @param string|null $token Its graphic's token, or null for none.
	 */
	private static function build( string $uuid, int $user, ?string $token ): SavedBuild {
		$at = new DateTimeImmutable( '2026-12-06T00:00:00Z' );
		return new SavedBuild( '0b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a8' . $uuid, $user, 7, array(), false, 'Mine', $at, $at, null, null === $token ? null : new SavedArt( $token, '0,0,215900,0' ) );
	}

	public function test_a_signed_in_shoppers_builds_give_their_graphics(): void {
		$saved = new InMemorySavedBuilds();
		$saved->put( self::build( '1', 5, self::A ) );
		$saved->put( self::build( '2', 5, null ) );
		$saved->put( self::build( '3', 5, self::B ) );
		$saved->put( self::build( '4', 6, str_repeat( 'c', 32 ) ) );
		$tokens = SavedArtTokens::of( $saved, GraphicOwner::signedIn( 5 ) );
		sort( $tokens );
		self::assertSame( array( self::A, self::B ), $tokens, 'each build\'s, none for a build with none, no one else\'s' );
	}

	public function test_no_one_and_a_visitor_are_given_none_and_nothing_is_asked_for_them(): void {
		$saved = new InMemorySavedBuilds();
		// Stored under 0 and 1, as no user saves: a visitor's or no one's would find them were they asked.
		$saved->put( self::build( '1', 0, self::A ) );
		$saved->put( self::build( '2', 1, self::B ) );
		self::assertSame( array(), SavedArtTokens::of( $saved, null ) );
		self::assertSame( array(), SavedArtTokens::of( $saved, GraphicOwner::session( 'visitor' ) ) );
		self::assertSame( array( self::B ), SavedArtTokens::of( $saved, GraphicOwner::signedIn( 1 ) ) );
	}

	public function test_remove_graphic_answers_whether_it_deleted_it_and_starts_no_session(): void {
		$graphics                    = new InMemoryGraphics();
		$saved                       = new InMemorySavedBuilds();
		$removed                     = new RemovedGraphics( new OwnGraphics( $graphics, $graphics, $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ) ), $saved, $graphics, $graphics );
		$graphics->asking             = null;
		$graphics->records[ self::A ] = new Graphic( self::A, GraphicOwner::signedIn( 5 )->key, GraphicType::Png, 10, 10, 10, new DateTimeImmutable( '2026-12-06T00:00:00Z' ), 0 );
		self::assertFalse( $removed->letGo( self::A ), 'no one asking owns it' );
		self::assertNull( $graphics->asking, 'and no session is started for asking' );
		$graphics->asking = GraphicOwner::signedIn( 5 );
		$saved->put( self::build( '1', 5, self::A ) );
		self::assertFalse( $removed->letGo( self::A ), 'a build they saved holds it' );
		$saved->delete( 5, '0b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a81' );
		$graphics->carted = array( self::A );
		self::assertFalse( $removed->letGo( self::A ), 'the cart holds it' );
		$graphics->carted = array();
		self::assertTrue( $removed->letGo( self::A ), 'nothing holds it' );
		self::assertArrayNotHasKey( self::A, $graphics->records );
		self::assertFalse( $removed->letGo( self::A ), 'gone already' );
	}
}
