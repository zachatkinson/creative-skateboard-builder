<?php
/**
 * The sizing chart's address on the state route, and which of its answers the browser may keep.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What `ChartAhead` and `Rest\ChartCache` decide, from plain values (#434, D-4231, D-2141): the state route's address
 * for the chart's link, written as the store writes it, and whether a build's fields leave its answer nothing of the
 * shopper's that its address does not hold, so the shopper's browser may keep it.
 *
 * @since 1.15.0
 */
final class ChartRoute {

	/**
	 * The build's fields the answer's address may hold: the step, the chart open, and the step it was on.
	 *
	 * @since 1.15.0
	 */
	public const array FIELDS = array( 'step', WidthHelp::KEY, LinkKeys::ON );

	/**
	 * Whether an answer may be kept: a view (status 200) of the chart open, for a build of those fields alone.
	 *
	 * @since 1.15.0
	 *
	 * @param int   $status The answer's status.
	 * @param mixed $build  The request's build, as its parameter holds it.
	 */
	public static function kept( int $status, mixed $build ): bool {
		$build = Cast::map( $build );
		return 200 === $status && WidthHelp::OPEN === ( $build[ WidthHelp::KEY ] ?? null ) && self::only( array_keys( $build ) );
	}

	/**
	 * The chart's address where the view offers it closed, else empty.
	 *
	 * @since 1.15.0
	 * @deprecated 1.16.0 Only `ChartAhead`, deprecated, reads it: the store asks for the chart ahead (#445, D-4278).
	 *
	 * @param array<string, mixed> $view The view the server drew.
	 */
	public static function offered( array $view ): string {
		$guide = Cast::map( Cast::map( Cast::map( Cast::map( $view['step'] ?? null )['shelf'] ?? null )['width'] ?? null )['guide'] ?? null );
		$ask   = Cast::map( $guide['ask'] ?? null );
		return true === ( $ask['shown'] ?? null ) && true !== ( $guide['open'] ?? null ) ? Cast::str( $ask['url'] ?? null ) : '';
	}

	/**
	 * Whether a link's build fields are those alone, so the answer to its address may be kept.
	 *
	 * @since 1.15.0
	 * @deprecated 1.16.0 Only `ChartAhead`, deprecated, reads it: the store asks for the chart ahead (#445, D-4278).
	 *
	 * @param string $url The link's address.
	 */
	public static function keeps( string $url ): bool {
		// Each field's key, `step` of `cbuild[step]`: what is past the build's parameter and its bracket, less the last.
		$from = strlen( LinkKeys::field( '' ) ) - 1;
		return self::only( array_map( static fn( array $pair ): string => substr( $pair[0], $from, -1 ), self::build( $url ) ) );
	}

	/**
	 * Whether a build's keys are among `FIELDS` alone: the one rule `kept()` and `keeps()` read (the 1.15.0 audit's P-7,
	 * D-4259).
	 *
	 * @param array<int|string> $keys The build's keys.
	 */
	private static function only( array $keys ): bool {
		return array() === array_diff( $keys, self::FIELDS );
	}

	/**
	 * The state route's address for a link's address, as the store's `route()` writes it (`route-client.ts`): the
	 * endpoint's own query, then the link's build fields in its order, then the page, the language and `_fields`, each
	 * written as a URL's search parameters are, so the browser's cache holds it under the address the store asks.
	 *
	 * @since 1.15.0
	 * @deprecated 1.16.0 Only `ChartAhead`, deprecated, reads it: the store asks for the chart ahead (#445, D-4278).
	 *
	 * @param string $endpoint The state route's address for the kit.
	 * @param int    $page     The page's ID, or 0.
	 * @param string $locale   The page's language.
	 * @param string $url      The link's address.
	 */
	public static function of( string $endpoint, int $page, string $locale, string $url ): string {
		$base  = explode( '?', $endpoint, 2 );
		$pairs = self::pairs( $base[1] ?? '' );
		$build = self::build( $url );
		$pairs = array_merge( $pairs, array() === $build ? array( array( BuildLink::PARAM, '' ) ) : $build );
		if ( $page > 0 ) {
			$pairs[] = array( 'page', (string) $page );
		}
		$pairs[] = array( 'locale', $locale );
		$pairs[] = array( '_fields', 'view' );
		return $base[0] . '?' . implode( '&', array_map( static fn( array $pair ): string => self::encoded( $pair[0] ) . '=' . self::encoded( $pair[1] ), $pairs ) );
	}

	/**
	 * A link's build fields, in its order: those under the build's parameter.
	 *
	 * @param string $url The link's address.
	 * @return array<int, array{string, string}>
	 */
	private static function build( string $url ): array {
		$query = explode( '#', explode( '?', $url, 2 )[1] ?? '' )[0];
		return array_filter( self::pairs( $query ), static fn( array $pair ): bool => str_starts_with( $pair[0], rtrim( LinkKeys::field( '' ), ']' ) ) );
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
