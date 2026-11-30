<?php
/**
 * Adds WooCommerce > Builder to the admin menu.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page is the shop's own tools for the builder, a tab each: the makers' charts, the import and export, and
 * the Catalogue check. Its screen is built when the page is asked for, not on every admin request.
 *
 * @since 0.3.0
 */
final class BuilderHooks implements Hookable {

	/**
	 * The page's slug: `admin.php?page=cbuild`.
	 *
	 * @since 0.3.0
	 */
	public const PAGE = 'cbuild';

	/**
	 * The Import and export tab: `admin.php?page=cbuild&tab=import`.
	 *
	 * @since 0.3.0
	 */
	public const TAB_IMPORT = 'import';

	/**
	 * The Catalogue check's tab: `admin.php?page=cbuild&tab=check`.
	 *
	 * @since 0.3.0
	 */
	public const TAB_CHECK = 'check';

	/**
	 * The header's style handle, the plugin's own, printed inline with no file (D-450, D-1020).
	 *
	 * @since 1.5.0
	 */
	public const STYLE = 'cbuild-builder';

	/**
	 * The header and its tabs, in core 7.x's look (docs/research/admin-styling-2026.md, Must 2; D-1020): a white band
	 * across the content, the title at 15 pixels and 600, the sentence in grey, the action at the end; the tabs under
	 * it as text with a 2-pixel line under the current one, on one line that scrolls sideways where the screen is
	 * narrow. Each colour, size and space is core's design token where WordPress has its `wp-theme` stylesheet, 7.1 on,
	 * and the same value where it has not, as on 7.0. Logical properties, so a right-to-left page is mirrored.
	 */
	private const STYLES = '.cbuild-header{margin-block:-10px 16px;margin-inline:-22px -20px;background:var(--wpds-color-background-surface-neutral-strong,#fff);border-bottom:1px solid var(--wpds-color-stroke-surface-neutral,#dcdcde)}'
		. '.cbuild-header__bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 24px;padding:16px 24px}'
		. '.cbuild-header__titles{flex:1 1 16rem}'
		. '.cbuild-header__heading,.cbuild-header ol,.cbuild-header li{display:flex;flex-wrap:wrap;align-items:baseline;gap:8px;margin:0}'
		. '.wrap .cbuild-header__title{padding:0;font-size:var(--wpds-typography-font-size-lg,15px);font-weight:600;line-height:20px}'
		. '.cbuild-header__subtitle{margin:4px 0 0;color:var(--wpds-color-foreground-content-neutral-weak,#707070)}'
		. '.cbuild-tabs{display:flex;gap:16px;overflow-x:auto;white-space:nowrap;padding:0 24px}'
		. '.cbuild-tabs a{padding:8px 0 10px;color:var(--wpds-color-foreground-content-neutral,#1e1e1e);font-weight:500;text-decoration:none;border-bottom:2px solid transparent}'
		. '.cbuild-tabs [aria-current]{border-color:var(--wp-admin-theme-color)}'
		. '@media (max-width:782px){.cbuild-header{margin-inline:-10px -12px}.cbuild-header__bar,.cbuild-tabs{padding-inline:16px}}';

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param Closure(): SpecTablesScreen $tables Builds the Spec tables screen.
	 * @param Closure(): ImportScreen     $import Builds the Import and export screen.
	 * @param Closure(): CheckScreen      $check  Builds the Catalogue check's screen.
	 */
	public function __construct( private Closure $tables, private Closure $import, private Closure $check ) {}

	/**
	 * The page's tabs, for its templates to draw.
	 *
	 * @since 0.3.0
	 *
	 * @param string $current The tab being drawn: '' for Spec tables.
	 * @return list<array{label: string, url: string, current: bool}>
	 */
	public static function tabs( string $current ): array {
		$tabs = array(
			''               => __( 'Spec tables', 'creative-skateboard-builder' ),
			self::TAB_IMPORT => __( 'Import and export', 'creative-skateboard-builder' ),
			self::TAB_CHECK  => __( 'Catalogue check', 'creative-skateboard-builder' ),
		);
		$list = array();
		foreach ( $tabs as $tab => $label ) {
			$list[] = array(
				'label'   => $label,
				'url'     => add_query_arg(
					array_filter(
						array(
							'page' => self::PAGE,
							'tab'  => $tab,
						) 
					),
					admin_url( 'admin.php' ) 
				),
				'current' => $tab === $current,
			);
		}
		return $list;
	}

	/**
	 * The screen the address asks for.
	 */
	private function screen(): SpecTablesScreen|ImportScreen|CheckScreen {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chooses what is shown and changes nothing.
		$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( self::TAB_CHECK === $tab ) {
			return ( $this->check )();
		}
		return self::TAB_IMPORT === $tab ? ( $this->import )() : ( $this->tables )();
	}

	/**
	 * Attach.
	 *
	 * @since 0.3.0
	 */
	public function register(): void {
		// After WooCommerce adds its own menu and its settings, at 9 and 50.
		add_action( 'admin_menu', array( $this, 'menu' ), 60, 0 );
	}

	/**
	 * Add the page under WooCommerce, for who can manage the shop.
	 *
	 * @since 0.3.0
	 */
	public function menu(): void {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Builder', 'creative-skateboard-builder' ),
			__( 'Builder', 'creative-skateboard-builder' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render' )
		);
		if ( is_string( $hook ) ) {
			add_action( 'load-' . $hook, array( $this, 'load' ), 10, 0 );
		}
	}

	/**
	 * Before the page draws: act on a form that was sent, and leave for the page it leads to.
	 *
	 * @since 0.3.0
	 */
	public function load(): void {
		$screen = $this->screen();
		self::styles();
		$screen->styles();
		$file = $screen instanceof ImportScreen ? $screen->download() : null;
		if ( null !== $file ) {
			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="part-specs.csv"' );
			header( 'X-Content-Type-Options: nosniff' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A CSV file sent as an attachment, not HTML; each cell went through Csv::line().
			echo $file;
			exit;
		}
		$next = $screen->handle();
		if ( null !== $next ) {
			wp_safe_redirect( $next );
			exit;
		}
	}

	/**
	 * Load the header's styles, after core's design tokens where WordPress registers them (D-1020). WordPress 7.0 has
	 * no `wp-theme` stylesheet, and a handle that depends on one it lacks is not printed, so the dependency is named
	 * only where it is registered; the rules carry core's values for 7.0.
	 *
	 * @since 1.5.0
	 */
	public static function styles(): void {
		$tokens = wp_style_is( 'wp-theme', 'registered' ) ? array( 'wp-theme' ) : array();
		wp_register_style( self::STYLE, false, $tokens, CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, self::STYLES );
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * Draw the page.
	 *
	 * @since 0.3.0
	 */
	public function render(): void {
		$this->screen()->render();
	}
}
