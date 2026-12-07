<?php
/**
 * My builds' address, a field in WooCommerce's Account endpoints.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts My builds' address last in WooCommerce > Settings > Advanced > Account endpoints, beside WooCommerce's own,
 * where a shop looks for it (options audit A4, #208, D-2192). WooCommerce 11.3.1 writes that section in
 * includes/admin/settings/class-wc-settings-advanced.php, from its title (`account_endpoint_options`, :285) to its end
 * (:361), and passes the page's fields through `woocommerce_settings_pages` (:366). A saved field is passed through
 * `woocommerce_admin_settings_sanitize_option_<id>` (includes/admin/class-wc-admin-settings.php:1038), where it is made
 * a slug as WooCommerce's endpoints are. `Front\SavedBuildHooks`, which serves the address, adds both filters, so
 * nothing more is built at boot (D-2192).
 *
 * @since 1.9.0
 */
final class MyBuildsField {

	/**
	 * The filter the field is added on, and the one the saved field passes, with the method that answers each.
	 *
	 * @since 1.9.0
	 *
	 * @return array<string, callable>
	 */
	public static function filters(): array {
		return array(
			'woocommerce_settings_pages' => array( self::class, 'fields' ),
			'woocommerce_admin_settings_sanitize_option_' . MyBuildsAddress::OPTION => array( self::class, 'sanitize' ),
		);
	}

	/**
	 * Advanced's fields, with My builds' before the account endpoints' end.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $fields The page's fields.
	 */
	public static function fields( mixed $fields ): mixed {
		if ( ! is_array( $fields ) ) {
			return $fields;
		}
		$out = array();
		foreach ( $fields as $field ) {
			if ( is_array( $field ) && 'sectionend' === ( $field['type'] ?? null ) && 'account_endpoint_options' === ( $field['id'] ?? null ) ) {
				$out[] = array(
					'title'       => __( 'My builds', 'creative-skateboard-builder' ),
					/* translators: %s: the address used when the field is left blank. */
					'desc'        => sprintf( __( 'Endpoint for the "My account &rarr; My builds" page. Left blank, it is %s.', 'creative-skateboard-builder' ), MyBuildsAddress::DEFAULT ),
					'id'          => MyBuildsAddress::OPTION,
					'type'        => 'text',
					'default'     => MyBuildsAddress::DEFAULT,
					'placeholder' => MyBuildsAddress::DEFAULT,
					'desc_tip'    => true,
				);
			}
			$out[] = $field;
		}
		return $out;
	}

	/**
	 * The field as saved: a slug, or `my-builds`.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $value What the field sent.
	 */
	public static function sanitize( mixed $value ): string {
		return MyBuildsAddress::of( $value );
	}
}
