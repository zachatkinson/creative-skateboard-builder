<?php
/**
 * What the Catalogue check screen's tests share: the screen, its run from its form, and the page and table it draws.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\PartCatalogue;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;

/**
 * For an IntegrationTestCase: someone in a role signed in, the check's screen over the shop's kits or others, run from
 * its form and drawn as the server draws it, the kit's table it describes for the script, and a part kept out of the
 * builder. The check's options and the posted fields are cleared after.
 */
trait DrawsTheCheckScreen {

	public function tear_down(): void {
		unset( $_POST['cbuild_action'], $_POST['cbuild_parts'], $_REQUEST['_wpnonce'], $_GET['tab'] );
		delete_option( Options::REINDEX );
		delete_option( Options::IMPORT );
		delete_option( Options::CHECK_RUN );
		delete_option( Options::CHECK_FRESH );
		parent::tear_down();
	}

	/**
	 * The screen, over the shop's own kits or these.
	 *
	 * @param Kits|null $kits Kits made from documents.
	 */
	private function screen( ?Kits $kits = null ): CheckScreen {
		$kits ??= $this->service( Kits::class );
		$check  = $this->checkOf( $kits )->withLayers( $this->service( LayerImages::class ) );
		return $this->screenOver( $check, $kits );
	}

	/**
	 * The screen over this check and these kits, keeping its runs (D-3514).
	 *
	 * @param CatalogueCheck $check The check.
	 * @param Kits           $kits  The kits.
	 */
	private function screenOver( CatalogueCheck $check, Kits $kits ): CheckScreen {
		return ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
	}

	/**
	 * Screens over one check of no kit that lists the parts kept out, a new screen each call, as each request makes.
	 *
	 * @return \Closure(): CheckScreen
	 */
	private function keptOutScreens(): \Closure {
		$kits  = new InMemoryKits();
		$check = $this->checkOf( $kits )->withKeptOut( $this->service( PartsKeptOut::class ) );
		return fn(): CheckScreen => $this->screenOver( $check, $kits );
	}

	/**
	 * Run the check from its form and draw the page.
	 *
	 * @param CheckScreen $screen The screen.
	 * @param bool        $nonce  Whether the form's nonce is sent.
	 */
	private static function checked( CheckScreen $screen, bool $nonce = true ): string {
		return self::acted( $screen, 'check', $nonce );
	}

	/**
	 * Send one of the page's actions from its form and draw the page: the check, the reindex or the offer (TINT-11).
	 *
	 * @param CheckScreen $screen The screen.
	 * @param string      $action The form's `cbuild_action`.
	 * @param bool        $nonce  Whether the form's nonce is sent.
	 */
	private static function acted( CheckScreen $screen, string $action, bool $nonce = true ): string {
		$_POST['cbuild_action'] = $action;
		unset( $_REQUEST['_wpnonce'] );
		if ( $nonce ) {
			$_REQUEST['_wpnonce'] = wp_create_nonce( CheckScreen::NONCE );
		}
		$screen->handle();
		return self::drawn( $screen );
	}

	/**
	 * The kit's table the last page drawn described for the script, or null (D-633).
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $described = null;

	/**
	 * The page as the server draws it. The kit's table description is set aside in $described, so what is counted on
	 * the page is the server's own lists, as with no script.
	 *
	 * @param CheckScreen $screen The screen.
	 */
	private static function drawn( CheckScreen $screen ): string {
		ob_start();
		$screen->render();
		$page            = (string) ob_get_clean();
		self::$described = null;
		$pattern         = '#<script type="application/json" class="cbuild-table__description">(.*?)</script>#s';
		if ( 1 === preg_match( $pattern, $page, $found ) ) {
			$json            = json_decode( $found[1], true );
			self::$described = is_array( $json ) ? $json : null;
		}
		return (string) preg_replace( $pattern, '', $page );
	}

	/**
	 * The kit's table the page drawn last described, or null (D-633).
	 *
	 * @return array<string, mixed>|null
	 */
	private static function table(): ?array {
		return self::$described;
	}

	/**
	 * A product kept out of the builder by its own box.
	 *
	 * @param string $name Its name.
	 */
	private static function keptPart( string $name ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '50' );
		$product->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$product->save();
		return $product;
	}

	/**
	 * A variable product kept out of the builder by its own box, and its one priced variation (TINT-12).
	 *
	 * @param string $name The product's name.
	 * @return array{\WC_Product_Variable, \WC_Product_Variation}
	 */
	private static function keptVariation( string $name ): array {
		$parent = new \WC_Product_Variable();
		$parent->set_name( $name );
		$parent->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '30' );
		$variation->save();
		return array( $parent, $variation );
	}

	/**
	 * The check over these kits.
	 *
	 * @param Kits $kits The kits.
	 */
	private function checkOf( Kits $kits ): CatalogueCheck {
		return new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() );
	}
}
