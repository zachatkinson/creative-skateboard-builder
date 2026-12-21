<?php
/**
 * PlaceableGraphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Service\PlaceableGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's SEC-3 (D-3900): staff read any graphic, but a graphic is placed, carted and ordered by
 * the shopper who uploaded it alone.
 */
final class PlaceableGraphicTest extends TestCase {

	private const string TOKEN = '0123456789abcdef0123456789abcdef';

	public function test_only_its_owner_has_it_to_place_staff_included(): void {
		$graphics                          = new InMemoryGraphics();
		$graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, GraphicOwner::signedIn( 1 )->key, 2550, 9600, 1000, uploaded: new DateTimeImmutable( '@1800000000' ) );
		$mine                              = new PlaceableGraphic( $graphics, $graphics );
		$graphics->asking                  = GraphicOwner::signedIn( 1 );
		self::assertSame( self::TOKEN, $mine->of( self::TOKEN )?->token, 'its owner' );
		$graphics->asking = GraphicOwner::signedIn( 2 );
		self::assertNull( $mine->of( self::TOKEN ), 'another shopper' );
		$graphics->staff = true;
		self::assertNull( $mine->of( self::TOKEN ), 'staff, who may read it' );
		$graphics->asking = null;
		self::assertNull( $mine->of( self::TOKEN ), 'staff with no session of their own' );
		$graphics->asking = GraphicOwner::signedIn( 1 );
		self::assertNull( $mine->of( str_repeat( 'f', 32 ) ), 'a token that names nothing' );
		self::assertNull( $mine->of( '../' . self::TOKEN ), 'nor what is no token' );
	}

	public function test_asking_starts_no_session_for_a_guest_with_none(): void {
		$graphics                          = new InMemoryGraphics();
		$started                           = GraphicOwner::session( 'started' );
		$graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, $started->key, 2550, 9600, 1000, uploaded: new DateTimeImmutable( '@1800000000' ) );
		$graphics->asking                  = null;
		$graphics->startable               = true;

		self::assertNull( ( new PlaceableGraphic( $graphics, $graphics ) )->of( self::TOKEN ), 'a guest with no session owns nothing' );
		self::assertNull( $graphics->asking, 'and is given no session by asking' );
	}
}
