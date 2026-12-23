<?php
/**
 * What a request to WooCommerce > Builder leads to before the page draws.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use Closure;
use CreativeBranding\SkateboardBuilder\Support\Queried;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what a request to the Builder page leads to: the tab's screen, then the file it sends, the address it leaves
 * for, or neither, so the page draws (the 1.6.0 audit's S3-9, D-1219). The hook sends what it says.
 *
 * @since 1.7.0
 */
final class BuilderRequest {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): SpecTablesScreen      $tables Builds the Spec tables screen.
	 * @param Closure(): ImportScreen          $import Builds the Import and export screen.
	 * @param Closure(): CheckScreen           $check  Builds the Catalogue check's screen.
	 * @param (Closure(): OverviewScreen)|null $overview @since 1.14.0. Builds the Overview, the page's own address (#391,
	 *                                                  D-4073); null where 1.13.0's container built the hooks, which
	 *                                                  open on Spec tables as before.
	 */
	public function __construct( private Closure $tables, private Closure $import, private Closure $check, private ?Closure $overview = null ) {}

	/**
	 * The screen the address asks for: from 1.14.0 the Overview unless its tab is another, Spec tables at `tab=tables`
	 * and at an address 1.13.0 made for a chart, with `table` and no tab, so a link kept from it still opens the chart.
	 *
	 * @since 1.7.0
	 * @since 1.14.0 The Overview (D-4073).
	 */
	public function screen(): SpecTablesScreen|ImportScreen|CheckScreen|OverviewScreen {
		// Chooses what is shown and changes nothing.
		$tab = Queried::key( 'tab' );
		if ( BuilderHooks::TAB_CHECK === $tab ) {
			return ( $this->check )();
		}
		if ( BuilderHooks::TAB_IMPORT === $tab ) {
			return ( $this->import )();
		}
		$overview = BuilderTabs::OVERVIEW === $tab && 0 === Queried::number( 'table' ) ? $this->overview : null;
		return null === $overview ? ( $this->tables )() : $overview();
	}

	/**
	 * What a screen's request leads to: the file asked for, if any; else, the screen having acted on a form that was
	 * sent, the address to go to, if any.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecTablesScreen|ImportScreen|CheckScreen $screen The tab's screen.
	 * @return array{file: string|null, next: string|null} One of them, or neither when the page draws.
	 */
	public function answer( SpecTablesScreen|ImportScreen|CheckScreen $screen ): array {
		$file = $screen instanceof ImportScreen ? $screen->download() : null;
		return array(
			'file' => $file,
			'next' => null === $file ? $screen->handle() : null,
		);
	}
}
