<?php
/**
 * What the graphic editor's tests share: a visitor with a graphic for a kit that offers one, and the editor drawn.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Adapter\PhpSentFiles;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\ReceivedFiles;

/**
 * For a CartTestCase: a visitor signed out with a session, the kit's graphic switch on, its deck taking a graphic, and
 * an 8.5 by 32 in deck's art at 300 DPI of the visitor's, with nothing placed yet (D-2154 to D-2156).
 */
trait EditsAGraphic {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic: an 8.5 by 32 in deck's art at 300 DPI. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	public function set_up(): void {
		parent::set_up();
		// The shop's own sizes, not a network's 1,500 KB on the multisite leg (D-2487).
		self::networkTakes();
		// A test's copy of a fixture is never in PHP's record of the request's uploads: it is counted as sent (D-2230).
		$this->container()->set( SentFiles::class, new ReceivedFiles() );
		$this->visitorWith( self::VISITOR, self::TOKEN );
	}

	public function tear_down(): void {
		$this->container()->set( SentFiles::class, new PhpSentFiles() );
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		unset( $_GET[ GraphicView::SAID ], $_GET[ GraphicView::WAIT ], $_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER'] );
		$_POST  = array();
		$_FILES = array();
		parent::tear_down();
	}

	/**
	 * The editor's part of the view, for a build with a deck at a step.
	 *
	 * @param int    $deck The deck picked.
	 * @param string $step The step shown.
	 * @return array<string, mixed>
	 */
	private function editor( int $deck, string $step = 'deck' ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( array( 'deck' => $deck ), null, $step ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		self::assertIsArray( $shown['view']['graphic'] ?? null );
		return $shown['view']['graphic'];
	}

	/**
	 * The builder's page for a build, as the server draws it, and the page read as a document.
	 *
	 * @param BuildLink $link The build.
	 * @return array{string, \DOMXPath} The markup and its query.
	 */
	private function drawn( BuildLink $link ): array {
		$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		$dom  = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		return array( $html, new \DOMXPath( $dom ) );
	}
}
