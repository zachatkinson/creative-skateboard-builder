<?php
/**
 * Which of WordPress's calls the hook classes act on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tests the hook classes make of WordPress's arguments before they call a service, in plain values, so Infection
 * reaches them: it leaves the hook classes out, which only add hooks and hand the arguments on (the 1.9.0 audit's
 * ALL-H4-1, D-2324). `PartTerms` holds `CardHooks`' the same way. Until 1.14.0 these were in `SpecTableHooks`,
 * `GraphicHooks`, `KitHooks` and `CliCommands` (the whole read's SRV-87 and the rotation read's ROT-S-19).
 *
 * @since 1.14.0
 */
final class HookGuards {

	/**
	 * Whether a post WordPress hands on is one of this type.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed  $post The post, or whatever came in its place.
	 * @param string $type The post type.
	 * @phpstan-assert-if-true WP_Post $post
	 */
	public static function of( mixed $post, string $type ): bool {
		return $post instanceof WP_Post && $type === $post->post_type;
	}

	/**
	 * Whether a post of this type is a spec table.
	 *
	 * @since 1.14.0
	 *
	 * @param string $type The post's type.
	 */
	public static function table( string $type ): bool {
		return Options::POST_TYPE_SPEC_TABLE === $type;
	}

	/**
	 * Whether a spec table was saved: a post of its type, not an auto-draft, which is the editor opening.
	 *
	 * @since 1.14.0
	 *
	 * @param string $type   The post's type.
	 * @param string $status Its status.
	 */
	public static function tableSaved( string $type, string $status ): bool {
		return self::table( $type ) && 'auto-draft' !== $status;
	}

	/**
	 * Whether WooCommerce is building a product of the kit's type.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $type The product's type.
	 */
	public static function kit( mixed $type ): bool {
		return Options::PRODUCT_TYPE_KIT === $type;
	}

	/**
	 * Whether a WP-CLI call's first word may reach `wp cbuild`.
	 *
	 * @since 1.14.0
	 *
	 * @param string       $first  The call's first word, or an empty string.
	 * @param list<string> $asking The first words that may.
	 */
	public static function asks( string $first, array $asking ): bool {
		return in_array( $first, $asking, true );
	}
}
