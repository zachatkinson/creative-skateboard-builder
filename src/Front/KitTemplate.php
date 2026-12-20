<?php
/**
 * The block template kits take in a block theme.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The template kits take in a block theme: the theme's header, the builder at the page's width with the product's name
 * as the h1, the product's description, specs and reviews, and the theme's footer. The shop can edit it in the Site
 * Editor (spec: Where it renders). `PageHooks` registers it and puts it first, and holds none of it (the 1.11.0
 * release audit's after-fixes AP-1, D-3626).
 *
 * @since 1.11.0
 */
final class KitTemplate {

	/**
	 * Register the template.
	 *
	 * @since 1.11.0
	 *
	 * @param string $slug The template's slug.
	 * @phpstan-param lowercase-string&non-empty-string $slug
	 */
	public static function register( string $slug ): void {
		// WordPress 7.1.5, wp-includes/block-template.php:506.
		register_block_template(
			'creative-skateboard-builder//' . $slug,
			array(
				'title'       => __( 'Builder kit', 'creative-skateboard-builder' ),
				'description' => __( 'A kit product: its builder at the page\'s width, then its description, specs and reviews.', 'creative-skateboard-builder' ),
				'post_types'  => array( 'product' ),
				'content'     => self::markup(),
			)
		);
	}

	/**
	 * The template slugs with the kit's first, in a block theme; as they were in a classic one, or where the slugs are
	 * not a list.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed  $templates The template slugs, most specific first.
	 * @param string $slug      The kit template's slug.
	 * @return mixed
	 */
	public static function first( mixed $templates, string $slug ): mixed {
		return is_array( $templates ) && wp_is_block_theme() ? array( $slug, ...$templates ) : $templates;
	}

	/**
	 * The template's block markup, from the plugin's own file.
	 */
	private static function markup(): string {
		ob_start();
		require CBUILD_PATH . 'templates/block/kit.php';
		return (string) ob_get_clean();
	}
}
