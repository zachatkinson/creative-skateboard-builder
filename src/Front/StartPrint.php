<?php
/**
 * What the start button prints on a product's page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Inline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The start button of one product's page: the button with the script that matches it to Add to cart, its rules, and
 * on a variable product's page the script that follows the variation chosen. Each is built from assets/src/inline/
 * (start-match.ts, start.css and start-follow.ts, S3-10), where its reasons are written. `StartButton` decides whether
 * and where the page has one, and registers these methods, where it registered three closures (the 1.11.0 audit's
 * NF-6, D-3645).
 *
 * @since 1.11.0
 */
final class StartPrint {

	/**
	 * The handle the button's few rules are printed under: a handle with no file, as the carts' (D-377).
	 */
	private const string HANDLE = 'cbuild-start';

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param string             $url    The builder's address with the part picked.
	 * @param string             $text   Its words.
	 * @param array<int, string> $starts Each variation's address, by its ID, or none.
	 */
	public function __construct( private string $url, private string $text, private array $starts ) {}

	/**
	 * Print the button, with the script that matches it to Add to cart.
	 *
	 * @since 1.11.0
	 */
	public function button(): void {
		if ( array() === $this->starts ) {
			printf( '<p class="cbuild-start"><a class="button wp-element-button cbuild-start__link" href="%1$s" rel="nofollow">%2$s</a></p>', esc_url( $this->url ), esc_html( $this->text ) );
		} else {
			printf(
				'<p class="cbuild-start"><a class="button wp-element-button cbuild-start__link" href="%1$s" rel="nofollow" data-cbuild-start="%1$s" data-cbuild-starts="%2$s">%3$s</a></p>',
				esc_url( $this->url ),
				esc_attr( (string) wp_json_encode( array_map( 'esc_url_raw', $this->starts ) ) ),
				esc_html( $this->text )
			);
		}
		wp_print_inline_script_tag( Inline::text( Inline::START_MATCH ) );
	}

	/**
	 * Its rules.
	 *
	 * @since 1.11.0
	 */
	public function styles(): void {
		// A handle with no file: WordPress prints what is added to it and asks for nothing.
		wp_register_style( self::HANDLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::HANDLE, Inline::text( Inline::START_STYLES ) );
		wp_enqueue_style( self::HANDLE );
	}

	/**
	 * The script that follows the variation chosen.
	 *
	 * @since 1.11.0
	 */
	public function follow(): void {
		wp_add_inline_script( 'wc-add-to-cart-variation', Inline::text( Inline::START_FOLLOW ) );
	}
}
