<?php
/**
 * The state route's own settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How often one address may ask the state route, and the header a trusted proxy names the visitor's address in. They
 * are the route's, not the shop's commerce, so they sit outside the domain (the 1.6.0 audit's S1-17, D-1633). The
 * settings hold them beside the build terms, and a setting that is missing or malformed reads as its default.
 * Until 1.13.0 the rules stay written once, in `Domain\Kit\BuildTerms`, which 1.11.0's copy of this class still reads
 * (`reaches.json`), and this class asks them; 1.13.0 moves them here (D-1956, D-3686).
 *
 * @since 1.7.0
 */
final readonly class RouteTerms {

	/**
	 * The settings' keys.
	 *
	 * @since 1.7.0
	 */
	public const string RATE  = BuildTerms::RATE;
	public const string PROXY = BuildTerms::PROXY;

	/**
	 * How many times a minute one address may ask the state route: the default, and the least and the most a shop
	 * may set.
	 *
	 * @since 1.7.0
	 */
	public const int RATE_DEFAULT = BuildTerms::RATE_DEFAULT;
	public const int RATE_MIN     = BuildTerms::RATE_MIN;
	public const int RATE_MAX     = BuildTerms::RATE_MAX;

	/**
	 * Constructor.
	 *
	 * @param int    $rateLimit   Requests a minute from one address.
	 * @param string $proxyHeader The header a trusted proxy names the visitor's address in, '' for none.
	 */
	private function __construct( public int $rateLimit, public string $proxyHeader ) {}

	/**
	 * From the settings. Anything that is not a setting reads as its default.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		$stored = is_array( $stored ) ? $stored : array();
		return new self( self::rateFrom( $stored[ self::RATE ] ?? null ) ?? self::RATE_DEFAULT, self::headerFrom( $stored[ self::PROXY ] ?? null ) ?? '' );
	}

	/**
	 * The rate limit, or null when it is not a whole number the shop may set.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value The setting.
	 */
	public static function rateFrom( mixed $value ): ?int {
		return BuildTerms::rateFrom( $value );
	}

	/**
	 * The proxy's header, '' for none, or null when it is not a header's name.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value The setting.
	 */
	public static function headerFrom( mixed $value ): ?string {
		return BuildTerms::headerFrom( $value );
	}
}
