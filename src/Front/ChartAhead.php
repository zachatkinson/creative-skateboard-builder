<?php
/**
 * The sizing chart, asked for ahead of its "I don't know".
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Rest\ChartAnswer;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sizing chart's answer asked for before the shopper opens it (#434, D-4231): where the page's deck step offers
 * the chart closed, a `<link rel="prefetch">` to the state route's address the store will ask when "I don't know" is
 * pressed, written as the store writes it, so the browser fetches it while the shopper reads the step and the store's
 * ask is answered from the browser's cache, which the route's answer for the chart open allows (`ChartAnswer`). Not
 * for a signed-in shopper, whose store asks with a nonce the prefetch lacks.
 *
 * @since 1.15.0
 */
final class ChartAhead {

	/**
	 * Where the page's store asks for each view: the state route for the kit, the page, and its language (D-148).
	 *
	 * @since 1.15.0
	 *
	 * @param int $kit The kit product's ID.
	 * @return array{endpoint: string, page: int, locale: string}
	 */
	public static function where( int $kit ): array {
		return array(
			'endpoint' => rest_url( RestNamespace::NAME . '/kits/' . $kit . '/state' ),
			'page'     => is_singular() ? get_queried_object_id() : 0,
			'locale'   => determine_locale(),
		);
	}

	/**
	 * The link that asks for the chart ahead, or nothing: where the view offers no chart, offers it open, for a build
	 * with a part picked, or to a signed-in shopper.
	 *
	 * @since 1.15.0
	 *
	 * @param array<string, mixed>                               $view  The view the server drew.
	 * @param array{endpoint: string, page: int, locale: string} $where Where the store asks.
	 */
	public static function link( array $view, array $where ): string {
		$guide = Cast::map( Cast::map( Cast::map( Cast::map( $view['step'] ?? null )['shelf'] ?? null )['width'] ?? null )['guide'] ?? null );
		$ask   = Cast::map( $guide['ask'] ?? null );
		$url   = Cast::str( $ask['url'] ?? null );
		if ( true !== ( $ask['shown'] ?? null ) || true === ( $guide['open'] ?? null ) || '' === $url || is_user_logged_in() ) {
			return '';
		}
		// Only an address whose answer the browser may keep: a build with a part picked draws what the shopper has.
		$fields = array_map( static fn( array $pair ): string => $pair[0], self::build( $url ) );
		if ( array() !== array_diff( $fields, array_map( array( LinkKeys::class, 'field' ), ChartAnswer::FIELDS ) ) ) {
			return '';
		}
		return '<link rel="prefetch" href="' . esc_url( self::route( $where, $url ) ) . '">';
	}

	/**
	 * The state route's address for a link's address, as the store's `route()` writes it (`route-client.ts`): the
	 * endpoint's own query, then the link's build fields in its order, then the page, the language and `_fields`, each
	 * written as a URL's search parameters are, so the browser's cache holds it under the address the store asks.
	 *
	 * @since 1.15.0
	 *
	 * @param array{endpoint: string, page: int, locale: string} $where Where the store asks.
	 * @param string                                             $url   The link's address.
	 */
	public static function route( array $where, string $url ): string {
		$base  = explode( '?', $where['endpoint'], 2 );
		$pairs = self::pairs( $base[1] ?? '' );
		$build = self::build( $url );
		$pairs = array_merge( $pairs, array() === $build ? array( array( BuildLink::PARAM, '' ) ) : $build );
		if ( $where['page'] > 0 ) {
			$pairs[] = array( 'page', (string) $where['page'] );
		}
		$pairs[] = array( 'locale', $where['locale'] );
		$pairs[] = array( '_fields', 'view' );
		return $base[0] . '?' . implode( '&', array_map( static fn( array $pair ): string => self::encoded( $pair[0] ) . '=' . self::encoded( $pair[1] ), $pairs ) );
	}

	/**
	 * A link's build fields, in its order: those under the build's parameter.
	 *
	 * @param string $url The link's address.
	 * @return list<array{string, string}>
	 */
	private static function build( string $url ): array {
		return array_values( array_filter( self::pairs( (string) wp_parse_url( $url, PHP_URL_QUERY ) ), static fn( array $pair ): bool => str_starts_with( $pair[0], rtrim( LinkKeys::field( '' ), ']' ) ) ) );
	}

	/**
	 * A query's names and values, in order and decoded, as a URL's search parameters read them.
	 *
	 * @param string $query The query, without its `?`.
	 * @return list<array{string, string}>
	 */
	private static function pairs( string $query ): array {
		$pairs = array();
		foreach ( explode( '&', $query ) as $part ) {
			if ( '' === $part ) {
				continue;
			}
			$pair    = explode( '=', $part, 2 );
			$pairs[] = array( urldecode( $pair[0] ), urldecode( $pair[1] ?? '' ) );
		}
		return $pairs;
	}

	/**
	 * A name or value written as a URL's search parameters write it: `application/x-www-form-urlencoded`, which writes a
	 * space `+` and `~` `%7E`, and leaves `*` as it is, where `rawurlencode()` writes `%20`, `~` and `%2A`.
	 *
	 * @param string $text The name or value.
	 */
	private static function encoded( string $text ): string {
		return strtr(
			rawurlencode( $text ),
			array(
				'%20' => '+',
				'~'   => '%7E',
				'%2A' => '*',
			)
		);
	}
}
