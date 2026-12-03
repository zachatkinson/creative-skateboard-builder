<?php
/**
 * Saved builds in My account, and the forms that keep, rename and delete them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ShopperSession;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * My builds (spec: Saved builds; roadmap, milestone 8). The endpoint, its menu item and its title are WooCommerce's
 * own (checked in WooCommerce 11.3.0): `woocommerce_get_query_vars` (includes/class-wc-query.php:238), which WooCommerce
 * makes a rewrite endpoint of on `init`; `woocommerce_account_menu_items` (includes/wc-account-functions.php:138);
 * `woocommerce_endpoint_{endpoint}_title` (includes/class-wc-query.php:183); `woocommerce_account_{endpoint}_endpoint`
 * (includes/wc-template-functions.php:3829).
 *
 * Save build, Rename and Delete are POST forms with a nonce each, sent to My builds and answered on
 * `template_redirect`, where WooCommerce answers its own account forms (includes/class-wc-form-handler.php:50), so
 * they work without JavaScript and their notices go through the customer's session. Each asks the service for the
 * signed-in customer's builds alone (D-217).
 *
 * @since 0.8.0
 */
final class SavedBuildHooks implements Hookable {

	/**
	 * The endpoint, under My account.
	 *
	 * @since 0.8.0
	 */
	public const string ENDPOINT = 'my-builds';

	/**
	 * My builds' style handle, the plugin's own, so a theme that dequeues WooCommerce's styles keeps it (D-450).
	 */
	private const string STYLE = 'cbuild-my-builds';

	/**
	 * My builds' rules: the picture on its own line, its name under it, shown on a phone too, and the compare.
	 *
	 * The compare (#136, D-411): a column a build at least 14rem wide, so a phone shows about one build at a time and
	 * the region scrolls sideways, its focus ring drawn as the theme's text. A row that differs is tinted, and the
	 * lowest total, beside the words that say each; the tint is mixed with transparency, so the theme's text keeps its
	 * contrast on a light or a dark page. Under forced colours the tint is gone and the words and the mark's border stay.
	 * Each row's header stays at the region's start as it scrolls, on the page's ground, so a row that differs is told
	 * by its words at every build, not by its tint alone (F37, D-515). In a region under 30rem the header's inline padding is
	 * halved, so beside a build's 14rem it covers no more than the column's own padding, in French too.
	 */
	private const string STYLES = '.cbuild-my-builds__build th img{display:block;margin:0 0 8px}'
		// A phone's responsive table hides its row headers (WooCommerce's woocommerce-smallscreen.css), and the build's
		// name is its row's header: shown, so each row says which build its controls are for (D-412).
		. 'table.cbuild-my-builds.shop_table_responsive tbody tr th[scope=row]{display:block;text-align:start}'
		. '.cbuild-my-builds__pick{display:flex;align-items:center;gap:.5em;margin-block-end:.5em}'
		// My builds stays in the account's column (D-528). Beside a theme's sidebar at a tablet's width, Storefront's is
		// 387 px, and the four columns, each with the theme's padding, need 458 at the least: the table ran out under the
		// sidebar, which covered Open. In a frame under 32rem each build's cells stack, each under its column's name, as
		// WooCommerce's own small-screen table does, but read from the column's width, not the screen's. The name's field
		// takes the cell's width up to its own 20 characters, and no more.
		. '.cbuild-my-builds__frame{container-type:inline-size}'
		. '.cbuild-my-builds__rename input[type=text]{box-sizing:border-box;inline-size:100%;max-inline-size:20em;min-inline-size:0}'
		. '@container (max-width:32rem){'
		. '.cbuild-my-builds__frame table.cbuild-my-builds.shop_table_responsive thead{display:none}'
		. '.cbuild-my-builds__frame table.cbuild-my-builds.shop_table_responsive tr,.cbuild-my-builds__frame table.cbuild-my-builds.shop_table_responsive td{display:block}'
		. '.cbuild-my-builds__frame table.cbuild-my-builds.shop_table_responsive tr td{text-align:start!important}'
		. '.cbuild-my-builds__frame table.cbuild-my-builds.shop_table_responsive tr td::before{content:attr(data-title);display:block;float:none;font-weight:600}'
		. '}'
		. '.cbuild-compare{overflow-x:auto;margin-block:1em;container-type:inline-size}'
		. '.cbuild-compare:focus-visible{outline:2px solid currentColor;outline-offset:2px}'
		. '.cbuild-compare__table{inline-size:auto;min-inline-size:100%;margin:0}'
		. '.cbuild-compare__table caption{text-align:start;font-weight:600;padding-block:.5em}'
		. '.cbuild-compare__table th,.cbuild-compare__table td{vertical-align:top;text-align:start}'
		. '.cbuild-compare__build{min-width:14rem}'
		. '.cbuild-compare__table tbody th[scope=row]{position:sticky;inset-inline-start:0;z-index:1;background-color:var(--wp--preset--color--base,Canvas)}'
		. '@container (max-width:30rem){.cbuild-compare__table tbody th[scope=row]{padding-inline:.5em}}'
		. '.cbuild-compare__part,.cbuild-compare__price,.cbuild-compare__note,.cbuild-compare__open,.cbuild-compare__name{display:block}'
		. '.cbuild-compare__note{font-size:.875em;margin-block-start:.25em}'
		. '.cbuild-compare__open{font-weight:400}'
		. '.cbuild-compare__mark{display:inline-block;margin-inline-start:.5em;padding:0 .375em;border:1px solid currentColor;border-radius:.25em;font-size:.875em;font-weight:600}'
		. '.cbuild-compare__differs{background:color-mix(in srgb,#e0a800 20%,transparent)}'
		. '.cbuild-compare__lowest{background:color-mix(in srgb,#2e8540 20%,transparent);font-weight:600}';

	/**
	 * The field that says which form was sent.
	 *
	 * @since 0.8.0
	 */
	public const string FIELD = 'cbuild_build_action';

	/**
	 * Save build, from the review. Its nonce action.
	 *
	 * @since 0.8.0
	 */
	public const string SAVE = 'cbuild_save_build';

	/**
	 * Rename, from My builds. Its nonce action is this and the build's UUID.
	 *
	 * @since 0.8.0
	 */
	public const string RENAME = 'cbuild_rename_build';

	/**
	 * Delete, from My builds. Its nonce action is this and the build's UUID.
	 *
	 * @since 0.8.0
	 */
	public const string DELETE = 'cbuild_delete_build';

	/**
	 * Undo, in the notice after a Delete: saves the deleted build back. Its nonce action is this and the deleted build's
	 * UUID (Cowork's 0.8.0 review, F3; D-231).
	 *
	 * @since 0.9.0
	 */
	public const string RESTORE = 'cbuild_restore_build';

	/**
	 * The nonce's field.
	 *
	 * @since 0.8.0
	 */
	public const string NONCE = 'cbuild_nonce';

	/**
	 * The build's UUID's field.
	 *
	 * @since 0.8.0
	 */
	public const string UUID = MyBuildsView::PARAM;

	/**
	 * The name's field.
	 *
	 * @since 0.8.0
	 */
	public const string NAME = 'cbuild_name';

	/**
	 * Save build's field for the kit. Not `add-to-cart`, which WooCommerce answers on any request by adding to the cart.
	 *
	 * @since 0.8.0
	 */
	public const string KIT = 'cbuild_kit';

	/**
	 * Constructor.
	 *
	 * @since 0.8.0
	 *
	 * @param Closure(): SavedBuilds         $saved The customer's builds, built when a form is sent.
	 * @param Closure(): MyBuildsView        $view  My builds' rows, built when the page is shown.
	 * @param Clock                          $clock The time, for how long Undo is offered (`UndoStore`).
	 * @param (Closure(): ErasedBuilds)|null $erased @since 1.7.0. Whether a customer's builds were erased since a
	 *                                              Delete, for Undo. Null only while a 1.6.0 container builds it,
	 *                                              which offers no Undo, as 1.6.0 did not (D-1352).
	 * @param (Closure(): StartAddress)|null $start  @since 1.7.0. Where My builds with nothing saved links. Null only
	 *                                              while a 1.6.0 container builds it, which links nowhere, as 1.6.0
	 *                                              (D-1352).
	 */
	public function __construct( private Closure $saved, private Closure $view, private Clock $clock, private ?Closure $erased = null, private ?Closure $start = null ) {}

	/**
	 * Builds My builds' compare when it is asked; none in a copy an earlier release's container built (D-208).
	 *
	 * @var (Closure(): CompareView)|null
	 */
	private ?Closure $compare = null;

	/**
	 * The same, comparing up to three of the customer's builds when My builds is asked with `cbuild_compare[]` (#136).
	 * Only this release's container calls it (D-208).
	 *
	 * @since 1.3.0
	 *
	 * @param Closure(): CompareView $compare The compare, built when it is asked.
	 */
	public function withCompare( Closure $compare ): self {
		$copy          = clone $this;
		$copy->compare = $compare;
		return $copy;
	}

	/**
	 * The customer's session, where a build just deleted is kept for Undo (1.7.0, S3-9): none in a copy an earlier
	 * release's container built, which offers no Undo.
	 *
	 * @var (Closure(): ShopperSession)|null
	 */
	private ?Closure $session = null;

	/**
	 * The same, keeping a build just deleted in the customer's session for Undo (S3-9, C-78, D-1128). Only this
	 * release's container calls it (D-208).
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): ShopperSession $session The customer's session, built when a form or My builds asks for it.
	 */
	public function withSession( Closure $session ): self {
		$copy          = clone $this;
		$copy->session = $session;
		return $copy;
	}

	/**
	 * Attach hooks.
	 *
	 * @since 0.8.0
	 */
	public function register(): void {
		add_filter( 'woocommerce_get_query_vars', array( $this, 'vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( $this, 'title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'page' ) );
		add_action( 'template_redirect', array( $this, 'handle' ) );
		// After WooCommerce has added its endpoints, on `init` (includes/class-wc-query.php:30).
		add_action( 'init', array( $this, 'rewrite' ), 99 );
		add_action( 'wp_enqueue_scripts', array( $this, 'styles' ), 20 );
	}

	/**
	 * WooCommerce's query vars, with My builds.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $vars Endpoint to query var.
	 * @return mixed
	 */
	public function vars( mixed $vars ): mixed {
		if ( is_array( $vars ) ) {
			$vars[ self::ENDPOINT ] = self::ENDPOINT;
		}
		return $vars;
	}

	/**
	 * My account's menu, with My builds before Log out.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $items Endpoint to label.
	 * @return mixed
	 */
	public function menu( mixed $items ): mixed {
		if ( ! is_array( $items ) ) {
			return $items;
		}
		$out = array();
		foreach ( $items as $key => $label ) {
			if ( 'customer-logout' === $key ) {
				$out[ self::ENDPOINT ] = __( 'My builds', 'creative-skateboard-builder' );
			}
			$out[ $key ] = $label;
		}
		$out[ self::ENDPOINT ] ??= __( 'My builds', 'creative-skateboard-builder' );
		return $out;
	}

	/**
	 * The endpoint's title.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $title WooCommerce's.
	 */
	public function title( mixed $title ): string {
		unset( $title );
		return __( 'My builds', 'creative-skateboard-builder' );
	}

	/**
	 * My builds' content.
	 *
	 * @since 0.8.0
	 */
	public function page(): void {
		$asked = null === $this->compare ? null : CompareView::asked();
		$said  = null;
		if ( null !== $asked && null !== $this->compare ) {
			$table = ( $this->compare )()->table( get_current_user_id(), $asked );
			$said  = CompareView::refused( $table );
			if ( null === $said ) {
				$back = self::url();
				require CBUILD_PATH . 'templates/account/compare.php';
				return;
			}
		}
		$rows   = ( $this->view )()->rows( get_current_user_id() );
		$action = self::url();
		// One Compare button and a box a build, only where there are two builds to compare (#136, D-411; S6-18).
		$compare = null === $this->compare || count( $rows ) < 2 ? null : self::fields( $action );
		$gone    = $this->undo()?->offer( get_current_user_id() );
		$undo    = null === $gone ? null : array(
			'uuid' => $gone->uuid,
			'name' => ( $this->view )()->name( $gone ),
		);
		$start   = array() === $rows && null !== $this->start ? ( $this->start )()->of() : null;
		require CBUILD_PATH . 'templates/account/my-builds.php';
	}

	/**
	 * On My builds alone, where its list and its compare render: each build's picture on its own line above its name, so
	 * a name of more than one word does not wrap around it, and the compare's rules. On the plugin's own handle, not
	 * WooCommerce's: Kadence and Storefront dequeue `woocommerce-general`, and the rules went with it (D-450).
	 *
	 * @since 0.8.0
	 */
	public function styles(): void {
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( self::ENDPOINT ) ) {
			// A handle with no file: WordPress prints what is added to it and asks for nothing (as the carts' styles).
			wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
			wp_add_inline_style( self::STYLE, self::STYLES );
			wp_enqueue_style( self::STYLE );
		}
	}

	/**
	 * Make the rewrite rules again once, the first time the plugin's endpoints are not those they were made with, so
	 * My builds' address answers after an update with no step for the shop.
	 *
	 * @since 0.8.0
	 */
	public function rewrite(): void {
		if ( self::ENDPOINT !== get_option( Options::ENDPOINTS ) ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- Once per change of the plugin's endpoints, as WooCommerce does after its own (includes/class-wc-install.php), never on every request.
			flush_rewrite_rules( false );
			update_option( Options::ENDPOINTS, self::ENDPOINT, true );
		}
	}

	/**
	 * Answer a form of the plugin's sent to My builds, and go back to it.
	 *
	 * @since 0.8.0
	 */
	public function handle(): void {
		$to = $this->answer();
		if ( null !== $to && wp_safe_redirect( $to ) ) {
			exit;
		}
	}

	/**
	 * Do what a form asked, add its notice, and say where to go: `SavedBuildForms::answer()` (C-79).
	 *
	 * @since 0.8.0
	 */
	public function answer(): ?string {
		return ( new SavedBuildForms( $this->saved, $this->undo() ) )->answer();
	}

	/**
	 * What keeps a build just deleted for Undo, or null where this copy has no session to keep it in.
	 */
	private function undo(): ?UndoStore {
		$erased = $this->erased;
		return null === $this->session || null === $erased ? null : new UndoStore( ( $this->session )(), $this->clock, $erased );
	}

	/**
	 * Where the compare's form is sent, and the fields that keep the address's own query: a form sent by GET drops the
	 * query its action has, as a site without pretty permalinks gives My builds one.
	 *
	 * @param string $url My builds' address.
	 * @return array{action: string, fields: array<string, string>}
	 */
	private static function fields( string $url ): array {
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		$args  = array();
		wp_parse_str( $query, $args );
		$fields = array();
		foreach ( $args as $key => $value ) {
			$fields[ (string) $key ] = is_string( $value ) ? $value : '';
		}
		return array(
			'action' => '' === $query ? $url : (string) strtok( $url, '?' ),
			'fields' => $fields,
		);
	}

	/**
	 * My builds' address.
	 *
	 * @since 0.8.0
	 */
	public static function url(): string {
		return wc_get_account_endpoint_url( self::ENDPOINT );
	}
}
