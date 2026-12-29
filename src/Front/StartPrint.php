<?php
/**
 * What the start button prints on a product's page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Inline;
use CreativeBranding\SkateboardBuilder\Support\InlineStyle;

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
 * Where it stands in for Add to cart, on a deck's page that sells the deck only with artwork, it is the page's main
 * action and drawn as WooCommerce draws Add to cart: its primary `button alt` with `wp-element-button`, never
 * `single_add_to_cart_button`, which WooCommerce's scripts bind to, with no match script, so it keeps the theme's main
 * action's words and hover (#419, D-4122). From 1.15.0 a model of Add to cart is printed before it, and a script after
 * it gives it the model's look and the rules that style it, as a template's block may style Add to cart alone (#424,
 * D-4230). Beside Add to cart it stays the
 * theme's second button (D-377).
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
	 * @since 1.14.0 Takes `$main`.
	 *
	 * @param string             $url    The builder's address with the part picked.
	 * @param string             $text   Its words.
	 * @param array<int, string> $starts Each variation's address, by its ID, or none.
	 * @param bool               $main   Whether it stands in for Add to cart, which the page does not draw (#419).
	 */
	public function __construct( private string $url, private string $text, private array $starts, private bool $main = false ) {}

	/**
	 * Print the button, with the script that matches it to Add to cart where the page has one.
	 *
	 * @since 1.11.0
	 */
	public function button(): void {
		// The theme's button classes, ahead of the plugin's own, which the markup names; standing in for Add to cart, the
		// model it is drawn from before it, and the class its rules name (#424, D-4230).
		$classes = $this->main ? 'button alt wp-element-button cbuild-start__link--main' : 'button wp-element-button';
		if ( $this->main ) {
			echo StartModel::markup( $this->text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it is built.
		}
		if ( array() === $this->starts ) {
			printf( '<p class="cbuild-start"><a class="%1$s cbuild-start__link" href="%2$s" rel="nofollow">%3$s</a></p>', esc_attr( $classes ), esc_url( $this->url ), esc_html( $this->text ) );
		} else {
			printf(
				'<p class="cbuild-start"><a class="%1$s cbuild-start__link" href="%2$s" rel="nofollow" data-cbuild-start="%2$s" data-cbuild-starts="%3$s">%4$s</a></p>',
				esc_attr( $classes ),
				esc_url( $this->url ),
				esc_attr( (string) wp_json_encode( array_map( 'esc_url_raw', $this->starts ) ) ),
				esc_html( $this->text )
			);
		}
		// Standing in for Add to cart, it has none to match (#419), and is drawn from its model (#424).
		wp_print_inline_script_tag( Inline::text( $this->main ? StartModel::SCRIPT : Inline::START_MATCH ) );
	}

	/**
	 * Its rules.
	 *
	 * @since 1.11.0
	 */
	public function styles(): void {
		InlineStyle::add( self::HANDLE, Inline::text( Inline::START_STYLES ) );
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
