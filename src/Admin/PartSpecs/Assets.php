<?php
/**
 * The Part specs panel's style and scripts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\BuiltScript;
use CreativeBranding\SkateboardBuilder\Admin\Form\Assets as Kit;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsLayout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the panel's style and its one script, which loads the admin kit once the tab or a variation is opened.
 *
 * The script is built from assets/src/admin/part-specs.ts: WooCommerce's product screen opens no tab from the address,
 * so the Catalogue check's link opens the one it names. It carries no data and builds no markup. It loads after the
 * last of WooCommerce's product scripts (11.2.2, includes/admin/class-wc-admin-assets.php:566), so it runs once the
 * first tab has been shown (assets/js/admin/meta-boxes.js:149) and the Variations tab loads its variations when
 * clicked (assets/js/admin/meta-boxes-product-variation.js:636) (D-083, D-086).
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, `PartSpecsPanel::styles()`.
 */
final class Assets {

	/**
	 * The admin kit's entry for the panel (D-621): loaded by the panel's own script once the tab or a variation is
	 * opened, so a product screen that never opens them loads none of DataForm.
	 *
	 * @since 1.7.0
	 */
	public const KIT = 'part-specs-form';

	/**
	 * The panel's script's handle and where it is built.
	 */
	private const SCRIPT = 'cbuild-part-specs';
	private const BUILT  = 'build/admin/part-specs';

	/**
	 * The panel's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-part-specs';

	/**
	 * Load the style, and the script where it was built.
	 *
	 * @since 1.7.0
	 */
	public static function load(): void {
		// A handle of the plugin's own with no file, not one another enqueues: WordPress prints what is added to it
		// and asks for nothing (D-450).
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, PartSpecsLayout::STYLES );
		wp_enqueue_style( self::STYLE );
		// A checkout that was never built has no script; the screen works without it, and the zip is checked for it.
		$built = BuiltScript::read( self::BUILT, CBUILD_PATH );
		if ( null === $built || false === $built['version'] ) {
			return;
		}
		// The Layer image field's button opens the media modal, whose scripts come before this one (from 0.7.0).
		wp_enqueue_media();
		wp_register_script( self::SCRIPT, CBUILD_URL . self::BUILT . '.js', BuiltScript::needs( $built, array( 'jquery', 'wc-admin-variation-meta-boxes', 'media-views' ) ), $built['version'], array( 'in_footer' => true ) );
		// The admin kit, for this script to load once the panel is opened (D-621): its styles, what it needs of
		// WordPress and core's words for it now, before this script, and its own script then, from the address the
		// tab's panel carries. A build without it leaves the panel as the server draws it.
		Kit::later( self::KIT, CBUILD_PATH, CBUILD_URL, self::SCRIPT );
		wp_enqueue_script( self::SCRIPT );
	}
}
