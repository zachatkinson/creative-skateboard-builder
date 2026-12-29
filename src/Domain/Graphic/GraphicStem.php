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
	 * The HMAC's algorithm.
	 *
	 * @since 1.10.0
	 */
	public const string ALGO = 'sha256';

	/**
	 * The stem's length in hexadecimal digits: a token's (held equal by `GraphicStemTest`), so
	 * the stem has its shape. Written out, since a release reaches no new constant on a class the previous one shipped
	 * (D-1351).
	 *
	 * @since 1.10.0
	 */
	private const int DIGITS = 32;

	/**
	 * The stem a token's files are stored under.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $key   The site's key.
	 */
	public static function of( string $token, string $key ): string {
		return substr( hash_hmac( self::ALGO, $token, $key ), 0, self::DIGITS );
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
		return null === $token ? $name : self::of( $token, $key ) . substr( $name, self::DIGITS );
	}

	/**
	 * The name, by its token, of a file stored under the token's stem: `name()` turned back, its ending kept.
	 *
	 * @since 1.10.0
	 *
	 * @param string $stored The file's stored name.
	 * @param string $token  The graphic's token.
	 */
	public static function named( string $stored, string $token ): string {
		return $token . substr( $stored, self::DIGITS );
	}

	/**
	 * The mark the graphics' folder keeps of the key its files are stored under: the key's HMAC of a fixed word, which
	 * says whether a key is that one and names no file (A4's lane audit, F2, D-2705).
	 *
	 * @since 1.10.0
	 *
	 * @param string $key The site's key.
	 */
	public static function mark( string $key ): string {
		return hash_hmac( self::ALGO, 'folder', $key );
	}
}
