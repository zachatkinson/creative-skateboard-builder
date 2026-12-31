<?php
/**
 * The state route's settings, where the shop's settings keep them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings the state route reads for itself, its rate limit and its proxy header, which `Service\RouteTerms`
 * reads by its own keys outside the domain's build terms (S1-17, D-1633). The shop's settings answer it beside
 * `ShopSettings`, as a port of its own: an object of 1.14.0's settings class that a request has already loaded lacks
 * these methods, and `Service\ShopRoute` asks for them only where the object has them (D-1351, D-4240).
 *
 * @since 1.15.0
 */
interface RouteSettings {

	/**
	 * The settings as stored, by key, of which `Service\RouteTerms` reads its own; empty where none are stored.
	 *
	 * @since 1.15.0
	 *
	 * @return array<mixed>
	 */
	public function route(): array;

	/**
	 * Store the route's settings over the shop's others, which stay as they are.
	 *
	 * @since 1.15.0
	 *
	 * @param array<string, mixed> $route The route's settings, by key.
	 */
	public function saveRoute( array $route ): void;
}
