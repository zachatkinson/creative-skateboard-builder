<?php
/**
 * What the builder page's tests share: a kit with its parts, and the page the server draws for it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Cart\CartAssets;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\PageHooks;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Options;
use DOMDocument;
use DOMXPath;
use WP_Interactivity_API;

/**
 * For an IntegrationTestCase: a kit whose slots offer parts named by the tests, the builder's page rendered for it as
 * the server draws it, and that page read as a document.
 */
trait RendersTheBuilder {

	use StocksDecksAndTrucks;

	/**
	 * The kit.
	 *
	 * @var int
	 */
	private int $kit;

	/**
	 * The parts, by a name of the test's own.
	 *
	 * @var array<string, int>
	 */
	private array $parts = array();

	public function set_up(): void {
		parent::set_up();
		$this->service( \CreativeBranding\SkateboardBuilder\Hooks\CardHooks::class )->register();
		// The page's store state is the request's: each test is a request of its own.
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
		unset( $_GET[ BuildLink::PARAM ] );

		[ $decks, $trucks ] = self::deckAndTruckCategories();
		$this->parts         = $this->decksAndTrucks( 'Deck 8.0 & <b>co</b>', $decks, $trucks );
		$this->kit          = KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => self::deckAndTruckSlots( $decks, $trucks ) ) )->get_id();
	}

	public function tear_down(): void {
		unset( $_GET[ BuildLink::PARAM ], $GLOBALS['product'] );
		remove_all_filters( 'cbuild_part_classes' );
		remove_all_filters( 'cbuild_builder_url' );
		foreach ( (array) glob( wp_get_upload_dir()['basedir'] . '/creative-skateboard-builder/layers/*' ) as $file ) {
			wp_delete_file( (string) $file );
		}
		wp_dequeue_style( CartAssets::HANDLE );
		wp_dequeue_style( BuilderPage::STYLE );
		parent::tear_down();
	}

	/**
	 * A renderer of its own, as a request has.
	 */
	private function page( ?Logger $logger = null ): BuilderPage {
		return new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $logger ?? $this->service( Logger::class ) );
	}

	/**
	 * The kit's page, as WooCommerce asks the kit's type for its add-to-cart area.
	 *
	 * @param array<string, mixed>|null $sent The build in the address.
	 */
	private function kitPage( ?array $sent = null ): string {
		if ( null !== $sent ) {
			$_GET[ BuildLink::PARAM ] = $sent;
		}
		$GLOBALS['product'] = wc_get_product( $this->kit );
		$hooks              = new PageHooks( fn(): BuilderPage => $this->page(), $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) );
		ob_start();
		$hooks->kitPage();
		return (string) ob_get_clean();
	}

	/**
	 * Markup as a visitor sees it, to be asked about: a list's template is kept for the store and shows nothing.
	 */
	private static function dom( string $html ): DOMXPath {
		$document = new DOMDocument();
		// The innermost template first, until none is left: a template can hold another (a list in a list).
		$shown = $html;
		do {
			$before = $shown;
			$shown  = (string) preg_replace( '#<template\b(?:(?!<template\b).)*?</template>#s', '', $shown );
		} while ( $shown !== $before );
		self::assertTrue( $document->loadHTML( '<?xml encoding="utf-8"?><body>' . $shown . '</body>', LIBXML_NOERROR ) );
		return new DOMXPath( $document );
	}

	/**
	 * The text of the first element a query finds.
	 */
	private static function text( DOMXPath $dom, string $query ): string {
		$found = $dom->query( $query );
		self::assertNotFalse( $found );
		$node = $found->item( 0 );
		self::assertNotNull( $node, $query );
		return trim( $node->textContent );
	}
}
