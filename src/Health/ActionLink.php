<?php
/**
 * A Site Health result's action link.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A link in a Site Health result's actions, its address and its words escaped: one shape for the Catalogue check's
 * link and the jobs' test's links (the 1.13.0 whole read's W6-13, D-3920).
 *
 * @since 1.13.0
 */
final class ActionLink {

	/**
	 * The link.
	 *
	 * @since 1.13.0
	 *
	 * @param string $url   Where it goes.
	 * @param string $words What it says, plain.
	 */
	public static function to( string $url, string $words ): string {
		return sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $words ) );
	}
}
