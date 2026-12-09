<?php
/**
 * Where a visitor on a kit's page goes when its builder is on another page (C-81, D-1284).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a visitor on a kit's page goes when the kit's builder is on another page: that page, with the build they came
 * with and the request's arguments CarriedArgs keeps (D-008, D-146, F10).
 *
 * @since 1.7.0
 */
final class KitRedirect {

	/**
	 * Constructor.
	 *
	 * @param BuilderAddress|null $address Where each kit's builder is, or null in a copy an earlier release's container
	 *                                     built, which asks `BuilderUrl::of()` (D-208).
	 */
	public function __construct( private ?BuilderAddress $address ) {}

	/**
	 * Where a visitor on the kit's own page goes instead, or null where the builder is on that page.
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function of( int $kit ): ?string {
		$url = KitAddress::of( $this->address, $kit );
		// WordPress's false for no post is never the address, as an empty text is not (TEST-1, D-2140).
		if ( get_permalink( $kit ) === $url ) {
			return null;
		}
		// The request's arguments, and WordPress's request for the query variables that found the page, are read here
		// and judged by CarriedArgs (M14's audit, F10). WordPress has no function that gives the request: `wp` hands it
		// to a listener, which a copy an earlier release's container built would not be (D-208).
		$args = CarriedArgs::of( self::requested(), $GLOBALS['wp'] ?? null );
		$sent = RequestedBuild::sent();
		if ( is_array( $sent ) && array() !== $sent ) {
			$args[ BuildLink::PARAM ] = urlencode_deep( $sent );
		}
		return array() === $args ? $url : add_query_arg( $args, $url );
	}

	/**
	 * The request's query arguments, unslashed, for CarriedArgs to judge. A page cache can take some out of `$_GET`
	 * before WordPress runs: WP Super Cache's Tracking Parameters unsets `utm_*`, `gclid`, `fbclid` and the like there
	 * and leaves the server's `QUERY_STRING` as it came (`wp-cache-phase2.php:68` to `:96` in 3.1.5). So what `$_GET`
	 * lacks is read from the query string, and where both have a key `$_GET`'s value is kept (F44, D-585).
	 *
	 * @return array<mixed>
	 */
	private static function requested(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read to be passed on; CarriedArgs judges each value.
		$sent = wp_unslash( $_GET );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed below; CarriedArgs judges each value.
		$raw = isset( $_SERVER['QUERY_STRING'] ) && is_string( $_SERVER['QUERY_STRING'] ) ? wp_unslash( $_SERVER['QUERY_STRING'] ) : '';
		$all = array();
		if ( '' !== $raw ) {
			parse_str( $raw, $all );
		}
		return $sent + $all;
	}
}
