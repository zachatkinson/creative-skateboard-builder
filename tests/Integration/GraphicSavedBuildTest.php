<?php
/**
 * A saved build with the shopper's graphic: kept, and opened with it or told it is gone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Spec: The editor (A2): a saved build keeps its graphic, and opens with it, or says it is gone (D-2154).
 */
final class GraphicSavedBuildTest extends CartTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\EditsAGraphic;

	// Zach's answer to the spec review's S6 (7 Dec, D-2150): a saved build keeps the graphic placed on its deck. Opened
	// from My builds, the graphic is back on the deck as saved; once the shop no longer keeps it, the build opens without
	// it and says so, once.
	public function test_a_saved_build_keeps_its_graphic_and_opens_with_it_or_says_it_is_gone(): void {
		$ana   = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'shopper+1@example.com',
			)
		);
		$token = 'cccccccccccccccccccccccccccccccc';
		wp_set_current_user( $ana );
		$this->graphic( $token, GraphicOwner::signedIn( $ana )->key, 2550, 9600 );
		WC()->session->set( GraphicKeys::PLACED, array( $this->kit => array( 'token' => $token, 'at' => '0,0,150000,0' ) ) );
		$saved = $this->service( SavedBuilds::class )->save( $ana, $this->kit, $this->picks(), true, 'Mine' );
		self::assertSame( SavedBuilds::SAVED, $saved['code'] );
		self::assertEquals( new SavedArt( $token, '0,0,150000,0' ), $this->service( SavedBuilds::class )->find( $ana, $saved['uuid'] )?->art );

		WC()->session->set( GraphicKeys::PLACED, null );
		$link  = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => 'review', '_saved' => $saved['uuid'] ) );
		$shown = $this->service( Builder::class )->show( $this->kit, $link, (string) get_permalink( $this->kit ) );
		self::assertSame( '', $shown['view']['graphic']['gone'] ?? null );
		self::assertSame( array( 'token' => $token, 'at' => '0,0,150000,0' ), WC()->session->get( GraphicKeys::PLACED )[ $this->kit ] ?? null, 'opened, the graphic is back on the deck' );

		$this->service( GraphicStore::class )->remove( $token );
		$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		self::assertStringContainsString( 'The shop no longer keeps the graphic this build was saved with, so it opens without it.', $html );
		// Its link to the deck step leads into a state, as the rail's does: crawlers are asked not to follow it, and the
		// store follows it in place, the page kept (COH-T-8, D-3103).
		$page = new DOMDocument();
		// LIBXML_NOERROR, as RendersTheBuilder reads a page: the process's own setting is left as it was (TINT-39).
		$page->loadHTML( $html, LIBXML_NOERROR );
		$again = ( new DOMXPath( $page ) )->query( '//p[contains(@class,"cbuild-graphic-gone")]/a' )->item( 0 );
		self::assertInstanceOf( DOMElement::class, $again );
		self::assertStringContainsString( 'cbuild', rawurldecode( $again->getAttribute( 'href' ) ), 'a link into the deck step\'s state' );
		self::assertSame( 'nofollow', $again->getAttribute( 'rel' ), 'crawlers are asked not to follow it (spec: SEO and sharing)' );
		self::assertSame( 'actions.follow', $again->getAttribute( 'data-wp-on--click' ), 'the store follows it in place' );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED )[ $this->kit ] ?? null, 'and nothing is placed' );
		self::assertSame( '', $this->editor( $this->parts['deck'] )['gone'], 'said once: the next view says nothing' );
	}
}
