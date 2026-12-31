<?php
/**
 * The model of Add to cart the start button is drawn from where it stands in for it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * On a deck's page that draws no Add to cart, the start button is the page's main action, drawn as Add to cart (#419,
 * D-4122). A theme or a template's block may style Add to cart through a rule that names WooCommerce's
 * `single_add_to_cart_button` inside its `form.cart`, as Kadence Shop Kit's Add to cart block does, and the button may
 * not carry that class, which WooCommerce's scripts and others bind to (#424, D-4234). So a model of Add to cart is
 * printed before the button, as WooCommerce's form would hold it: hidden, inert, out of the accessibility tree, a
 * `type="button"` in a form with nothing to submit. The script printed after the button (assets/src/inline/
 * start-model.ts) gives the button the model's look and the rules that style it, its hover too.
 *
 * A class of its own, as `Support\Inline` and `StartPrint` shipped before it and gain no constant or static method
 * (D-1351).
 *
 * @since 1.15.0
 */
final class StartModel {

	/**
	 * The script that draws the button as the model, in assets/src/inline/, as `Support\Inline::text()` reads it.
	 *
	 * @since 1.15.0
	 */
	public const string SCRIPT = 'start-model.ts';

	/**
	 * The model's markup, its words the button's.
	 *
	 * @since 1.15.0
	 *
	 * @param string $text The button's words.
	 */
	public static function markup( string $text ): string {
		return sprintf(
			'<div class="cbuild-start__model" hidden><form class="cart" inert aria-hidden="true"><button type="button" class="single_add_to_cart_button button alt wp-element-button" tabindex="-1">%s</button></form></div>',
			esc_html( $text )
		);
	}
}
