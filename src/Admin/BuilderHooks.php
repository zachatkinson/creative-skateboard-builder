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
use CreativeBranding\SkateboardBuilder\Support\OrdersListAddress;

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
	public const string PAGE = 'cbuild';

	/**
	 * The Import and export tab: `admin.php?page=cbuild&tab=import`.
	 *
	 * @since 0.3.0
	 */
	public const string TAB_IMPORT = 'import';

	/**
	 * The Catalogue check's tab: `admin.php?page=cbuild&tab=check`.
	 *
	 * @since 0.3.0
	 */
	public const string TAB_CHECK = 'check';

	/**
	 * The header's style handle, the plugin's own, printed inline with no file (D-450, D-1020).
	 *
	 * @since 1.5.0
	 */
	public const string STYLE = 'cbuild-builder';

	/**
	 * What a request to the page leads to (D-1219).
	 *
	 * @var BuilderRequest
	 */
	private BuilderRequest $request;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param Closure(): SpecTablesScreen      $tables Builds the Spec tables screen.
	 * @param Closure(): ImportScreen          $import Builds the Import and export screen.
	 * @param Closure(): CheckScreen           $check  Builds the Catalogue check's screen.
	 * @param (Closure(): OverviewScreen)|null $overview @since 1.14.0. Builds the Overview (#391, D-4073); null where
	 *                                                  1.13.0's container built the hooks.
	 * @param (Closure(): Overview\Links)|null $lists @since 1.14.0. The Orders and Products lists' filters the
	 *                                                  Overview links to, and WooCommerce Home's task (D-4066, D-4070).
	 */
	public function __construct( Closure $tables, Closure $import, Closure $check, ?Closure $overview = null, private ?Closure $lists = null ) {
		$this->request = new BuilderRequest( $tables, $import, $check, $overview );
	}

	/**
	 * The page's tabs, for its templates to draw.
	 *
	 * @since 0.3.0
	 *
	 * @param string $current The tab being drawn: one of `BuilderTabs`' or `TAB_*`.
	 * @return list<array{label: string, url: string, current: bool}>
	 */
	public static function tabs( string $current ): array {
		// From 1.14.0 the Overview first, at the page's own address, and Spec tables at `tab=tables` (#391, D-4073).
		$tabs = array(
			BuilderTabs::OVERVIEW => __( 'Overview', 'creative-skateboard-builder' ),
			BuilderTabs::TABLES   => __( 'Spec tables', 'creative-skateboard-builder' ),
			self::TAB_IMPORT      => __( 'Import and export', 'creative-skateboard-builder' ),
			self::TAB_CHECK       => __( 'Catalogue check', 'creative-skateboard-builder' ),
		);
		$list = array();
		foreach ( $tabs as $tab => $label ) {
			$list[] = array(
				'label'   => $label,
				'url'     => BuilderPage::url( $tab ),
				'current' => $tab === $current,
			);
		}
		return $list;
	}

	/**
	 * Attach.
	 *
	 * @since 0.3.0
	 */
	public function register(): void {
		// After WooCommerce adds its own menu and its settings, at 9 and 50.
		add_action( 'admin_menu', array( $this, 'menu' ), 60, 0 );
		// The Builder block's sidebar, in the block editor: the IDs its links lead to (COH-T-9, D-3105).
		add_action( 'enqueue_block_editor_assets', array( BlockLinks::class, 'hand' ), 10, 0 );
		if ( null !== $this->lists ) {
			$this->lists();
		}
	}

	/**
	 * From 1.14.0: the Orders list's view of the orders with a graphic to approve and its query, with HPOS on and off;
	 * the Products list's decks that take a graphic; and WooCommerce Home's task, which WooCommerce's REST API reads
	 * too, so the hooks are on REST requests as well (#391, D-4066, D-4070).
	 */
	private function lists(): void {
		foreach ( OrdersListAddress::screens() as $screen ) {
			// wp-admin/includes/class-wp-list-table.php:554 in WordPress 7.2.
			add_filter( "views_{$screen}", array( $this, 'views' ), 20, 1 );
		}
		// The Products list's view of the decks that take a graphic (D-4112).
		add_filter( 'views_edit-product', array( $this, 'decks' ), 20, 1 );
		// src/Internal/Admin/Orders/ListTable.php:433 in WooCommerce 11.4.0, with HPOS on.
		add_filter( 'woocommerce_shop_order_list_table_prepare_items_query_args', array( $this, 'orders' ), 20, 1 );
		// wp-includes/class-wp.php:408, the posts lists, after WooCommerce's own at 10, which replaces `meta_query`.
		add_filter( 'request', array( $this, 'request' ), 20, 1 );
		// After WooCommerce makes its task lists, at `init` 4 (Features.php:179, then TaskLists.php:70 in WooCommerce
		// 11.4.0). On wp-admin these hooks are built before `init`; on a REST request at `rest_api_init`, after it
		// (Plugin.php:175), where the task is added at once, before the tasks route reads the lists (D-4111).
		if ( did_action( 'init' ) > 0 && ! doing_action( 'init' ) ) {
			$this->task();
			return;
		}
		add_action( 'init', array( $this, 'task' ), 20, 0 );
	}

	/**
	 * The Orders list's views, with the orders with a graphic to approve.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $views The list's views.
	 * @return mixed
	 */
	public function views( mixed $views ): mixed {
		return null === $this->lists ? $views : ( $this->lists )()->views( $views );
	}

	/**
	 * The Products list's views, with the decks that take a graphic.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $views The list's views.
	 * @return mixed
	 */
	public function decks( mixed $views ): mixed {
		return null === $this->lists ? $views : ( $this->lists )()->decks( $views );
	}

	/**
	 * The HPOS Orders list's query.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $args The query's arguments.
	 * @return mixed
	 */
	public function orders( mixed $args ): mixed {
		return null === $this->lists ? $args : ( $this->lists )()->orders( $args );
	}

	/**
	 * A posts list's query: the Orders list with HPOS off, and the Products list.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $vars The query's variables.
	 * @return mixed
	 */
	public function request( mixed $vars ): mixed {
		return null === $this->lists ? $vars : ( $this->lists )()->request( $vars );
	}

	/**
	 * WooCommerce Home's task, "Set up the skateboard builder" (D-4066).
	 *
	 * @since 1.14.0
	 */
	public function task(): void {
		if ( null !== $this->lists ) {
			( $this->lists )()->task();
		}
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
		$screen = $this->request->screen();
		self::styles();
		$screen->styles();
		// The Overview sends no file, and `answer()` keeps the types 1.13.0's callers pass (D-1614).
		$answer = $screen instanceof OverviewScreen ? array(
			'file' => null,
			'next' => $screen->handle(),
		) : $this->request->answer( $screen );
		if ( null !== $answer['file'] ) {
			self::send( $answer['file'] );
		}
		if ( null !== $answer['next'] ) {
			wp_safe_redirect( $answer['next'] );
			exit;
		}
	}

	/**
	 * Send the spec sheet as a file to save, and stop.
	 *
	 * @param string $file The sheet's text.
	 */
	private static function send( string $file ): never {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="part-specs.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A CSV file sent as an attachment, not HTML; each cell went through Csv::line().
		echo $file;
		exit;
	}

	/**
	 * Load the header's styles, after core's design tokens where WordPress registers them (D-1020). WordPress 7.0 has
	 * no `wp-theme` stylesheet, and a handle that depends on one it lacks is not printed, so the dependency is named
	 * only where it is registered; the rules carry core's values for 7.0.
	 *
	 * @since 1.5.0
	 */
	public static function styles(): void {
		InlineStyles::add( self::STYLE, wp_style_is( 'wp-theme', 'registered' ) ? array( 'wp-theme' ) : array(), InlineStyles::HEADER );
	}

	/**
	 * Draw the page.
	 *
	 * @since 0.3.0
	 */
	public function render(): void {
		$this->request->screen()->render();
	}
}
