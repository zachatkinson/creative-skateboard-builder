<?php
/**
 * The Catalogue check run from its form on the shop's own services, for the tests that read a list it draws.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;

/**
 * For an IntegrationTestCase: one home for the check's page as a manager's press draws it (the duplication gate on
 * the tests, D-2882, D-3511).
 */
trait RunsTheCheck {

	/**
	 * Run the check from its form, with its nonce, and draw the page.
	 */
	private function checkedPage(): string {
		$screen = ( new CheckScreen( $this->service( CatalogueCheck::class ), $this->service( Kits::class ), $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
		$_POST['cbuild_action'] = 'check';
		$_REQUEST['_wpnonce']   = wp_create_nonce( CheckScreen::NONCE );
		$screen->handle();
		ob_start();
		$screen->render();
		$page = (string) ob_get_clean();
		unset( $_POST['cbuild_action'], $_REQUEST['_wpnonce'] );
		return $page;
	}
}
