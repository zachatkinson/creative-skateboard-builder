<?php
/**
 * The state route's own settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use function is_int;
use function is_string;
use function preg_match;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How often one address may ask the state route, and the header a trusted proxy names the visitor's address in. They
 * are the route's, not the shop's commerce, so they sit outside the domain (the 1.6.0 audit's S1-17, D-1633). The
 * settings hold them beside the build terms, and a setting that is missing or malformed reads as its default.
 * From 1.14.0 the rules are written here, and this class reads nothing of `Domain\Kit\BuildTerms`, so from 1.15.0 no
 * previous release's copy of this class reads that class's copies (`reaches.json`). They stay as `BuildTerms`' own
 * read and write of the two settings, which this class reads through `toArray()`, and `RouteTermsTest` holds them
 * equal (D-1956, D-3686, D-4120).
 *
 * @since 1.7.0
 */
final readonly class RouteTerms {

	/**
	 * The settings' keys.
	 *
	 * @since 1.7.0
	 */
	public const string RATE  = 'rate_limit';
	public const string PROXY = 'trusted_proxy_header';

	/**
	 * How many times a minute one address may ask the state route: the default, and the least and the most a shop
	 * may set.
	 *
	 * @since 1.7.0
	 */
	public const int RATE_DEFAULT = 120;
	public const int RATE_MIN     = 10;
	public const int RATE_MAX     = 6000;

	/**
	 * A request header's name of up to 64 characters.
	 */
	private const string HEADER = '/\A[A-Za-z][A-Za-z0-9-]{0,63}\z/D';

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
		return is_int( $value ) && $value >= self::RATE_MIN && $value <= self::RATE_MAX ? $value : null;
	}

	/**
	 * The proxy's header, '' for none, or null when it is not a header's name.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value The setting.
	 */
	public static function headerFrom( mixed $value ): ?string {
		if ( '' === $value ) {
			return '';
		}
		return is_string( $value ) && 1 === preg_match( self::HEADER, $value ) ? $value : null;
	}
}
