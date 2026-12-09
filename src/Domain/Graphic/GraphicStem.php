<?php
/**
 * The name a graphic's files are stored under, keyed by a secret of the site's.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function hash_hmac;
use function substr;

/**
 * From 1.10.0 a graphic's files are stored under the first 32 hexadecimal digits of the token's HMAC-SHA256 under the
 * site's own key, so a token seen in a log, an address or a shopper's browser names no file: on a server that reads
 * none of the folder's rules, as nginx, a file is reachable only by its stored name, which nothing ever publishes
 * (A4's audit, Routes F7, D-2700, amending D-2102). The stem has a token's shape, so every pattern on stored names
 * holds. Files uploaded before 1.10.0 keep their token's name until they expire.
 *
 * @since 1.10.0
 */
final class GraphicStem {

	/**
	 * The stem a token's files are stored under.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $key   The site's key.
	 */
	public static function of( string $token, string $key ): string {
		return substr( hash_hmac( 'sha256', $token, $key ), 0, 32 );
	}

	/**
	 * The name a graphic's file is stored under: its token replaced by the stem, its ending kept. A name that is no
	 * graphic's file is kept as it is.
	 *
	 * @since 1.10.0
	 *
	 * @param string $name The file's name, by its token.
	 * @param string $key  The site's key.
	 */
	public static function name( string $name, string $key ): string {
		$token = GraphicToken::ofFile( $name );
		return null === $token ? $name : self::of( $token, $key ) . substr( $name, 32 );
	}
}
