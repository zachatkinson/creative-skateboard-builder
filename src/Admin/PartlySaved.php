<?php
/**
 * WordPress's message after a product is saved, where one of the plugin's tabs refused part of it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress redirects after a product's save with `message=1`, which WooCommerce words "Product updated." (7.1.5,
 * `wp-admin/includes/post.php:2242`; WooCommerce 11.3.1, `includes/admin/class-wc-admin-post-types.php:130`), above
 * the notice that names what the Build tab or Part specs did not save. Where a tab refused something, the redirect
 * names a message of the plugin's own that says the update was partial, as WooCommerce's order actions name theirs
 * (`includes/admin/meta-boxes/class-wc-meta-box-order-actions.php:197`) (D-772).
 *
 * @since 1.5.0
 */
final class PartlySaved {

	/**
	 * The message's number: past WooCommerce's product and order messages, 1 to 11.
	 */
	public const int MESSAGE = 71;

	/**
	 * Says the save that is running was partial: its redirect names the plugin's message.
	 *
	 * @since 1.5.0
	 */
	public static function mark(): void {
		add_filter( 'redirect_post_location', array( self::class, 'location' ), 10, 1 );
	}

	/**
	 * The address WordPress redirects to after the save, naming the plugin's message where it names one of its own.
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $location The address.
	 * @return mixed
	 */
	public static function location( mixed $location ): mixed {
		return is_string( $location ) && str_contains( $location, 'message=' ) ? add_query_arg( 'message', self::MESSAGE, $location ) : $location;
	}

	/**
	 * The products' messages, with the plugin's.
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $messages Each post type's messages, by number.
	 * @return mixed
	 */
	public static function messages( mixed $messages ): mixed {
		if ( is_array( $messages ) && is_array( $messages['product'] ?? null ) ) {
			$messages['product'][ self::MESSAGE ] = __( 'Product updated, apart from what the notice above says was not saved.', 'creative-skateboard-builder' );
		}
		return $messages;
	}
}
