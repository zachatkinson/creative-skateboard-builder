<?php
/**
 * The arguments of a post type that is the shop's own records.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The spec tables' and the shoppers' graphics' post types are the shop's own records, never a page: nothing on the
 * storefront, in search, in a sitemap or in the REST API shows one, and only who manages WooCommerce may touch one.
 * One set of arguments for both, what differs named (the release audit's COH-B-5, D-2288).
 *
 * @since 1.9.0
 */
final class PrivatePostType {

	/**
	 * The arguments for `register_post_type()`.
	 *
	 * @since 1.9.0
	 *
	 * @param string       $name     The type's name, translated.
	 * @param string       $singular One's name, translated.
	 * @param bool         $export   Whether WordPress's export takes its posts.
	 * @param list<string> $supports What its posts have.
	 * @return array{labels: array{name: string, singular_name: string}, public: false, publicly_queryable: false, exclude_from_search: true, show_ui: false, show_in_nav_menus: false, show_in_rest: false, has_archive: false, rewrite: false, query_var: false, can_export: bool, delete_with_user: false, supports: list<string>, capabilities: array<string, string>, map_meta_cap: false}
	 */
	public static function args( string $name, string $singular, bool $export, array $supports ): array {
		$capabilities = array();
		foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $capability ) {
			$capabilities[ $capability ] = 'manage_woocommerce';
		}
		return array(
			'labels'              => array(
				'name'          => $name,
				'singular_name' => $singular,
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => $export,
			'delete_with_user'    => false,
			'supports'            => $supports,
			'capabilities'        => $capabilities,
			'map_meta_cap'        => false,
		);
	}
}
