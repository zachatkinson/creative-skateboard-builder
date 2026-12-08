<?php
/**
 * Adds the Builder tab to WooCommerce's settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce asks for its settings pages on the settings screen alone, through `woocommerce_get_settings_pages`
 * (includes/admin/class-wc-admin-settings.php:64 in 11.2.2), and only then is the class the tab extends loaded. So
 * the tab is built when asked for, not with this.
 *
 * @since 0.3.0
 */
final class SettingsHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param Closure(): object $page Builds the tab.
	 */
	public function __construct( private Closure $page ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 0.3.0
	 */
	public function register(): void {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ), 10, 1 );
	}

	/**
	 * The admin kit's script and styles, on the Builder tab alone (D-608).
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $screen The admin page's hook name.
	 */
	public function scripts( mixed $screen ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which tab is shown; nothing is saved.
		$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'woocommerce_page_wc-settings' === $screen && SettingsTab::ID === $tab ) {
			KitAssets::enqueue( 'settings', CBUILD_PATH, CBUILD_URL );
		}
	}

	/**
	 * Add the tab after WooCommerce's own.
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $pages WooCommerce's settings pages.
	 * @return mixed
	 */
	public function add( mixed $pages ): mixed {
		if ( is_array( $pages ) ) {
			$pages[] = ( $this->page )();
		}
		return $pages;
	}
}
