<?php
/**
 * The site's key that graphics' stored names are made with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `cbuild_graphic_name_key`: 32 random bytes, as 64 hexadecimal digits, made once by the update or activation, under the
 * migrations' lock, and autoloaded, as every read of a graphic's file needs it (A4's audit, Routes F7, D-2700). Stored
 * rather than taken from WordPress's salts: a salt is changed by security plugins and after a breach, and a change
 * would leave every file under a name nothing finds; this key changes only when it is not there. It is a secret, never
 * shown or sent, and holds nothing of anyone's; uninstall deletes it with the plugin's other options.
 *
 * @since 1.10.0
 */
final class GraphicNameKey {

	/**
	 * The option.
	 *
	 * @since 1.10.0
	 */
	public const OPTION = 'cbuild_graphic_name_key';

	/**
	 * A key: 64 hexadecimal digits, from 32 random bytes. Untyped, since uninstall.php loads this file below the floor
	 * (gate 39).
	 *
	 * @since 1.10.0
	 */
	public const PATTERN = '[0-9a-f]{64}';

	/**
	 * The stem's HMAC algorithm and length, `GraphicStem::ALGO` and `::DIGITS`, for the network's must-use file, which
	 * uninstall.php loads below the floor, where the domain's typed constants can't be (gate 39). `NetworkFileTest` holds
	 * them to the domain's, as `GraphicKeys::TOKEN` is held to `GraphicToken::ROUTE` (D-2272, D-2703).
	 *
	 * @since 1.10.0
	 */
	public const ALGO = 'sha256';

	/**
	 * See `ALGO`.
	 *
	 * @since 1.10.0
	 */
	public const DIGITS = 32;

	/**
	 * The file in the graphics' folder that keeps the mark of the key its files are stored under (D-2705). Untyped, as
	 * `PATTERN` is.
	 *
	 * @since 1.10.0
	 */
	public const MARK = 'name-key.txt';

	/**
	 * The post meta a graphic's record keeps its stem in, so the sweep finds the records of stored names in one query
	 * (A4's lane audit, F4, D-2706). Untyped, as `PATTERN` is.
	 *
	 * @since 1.10.0
	 */
	public const STEM = '_cbuild_graphic_stem';

	/**
	 * The key, or null where there is none, or the option holds something that is not a key.
	 *
	 * @since 1.10.0
	 */
	public static function current(): ?string {
		$key = get_option( self::OPTION );
		return is_string( $key ) && 1 === preg_match( '/\A' . self::PATTERN . '\z/', $key ) ? $key : null;
	}

	/**
	 * The key, made where there is none: by the update, and by the first file stored after the option is lost (A4's
	 * lane audit, F3, D-2704). One that is there is kept, since files are named by it; a value that is no key named
	 * none, and is replaced. Null only where the table takes no write.
	 *
	 * @since 1.10.0
	 */
	public static function made(): ?string {
		$key = self::current();
		if ( null !== $key ) {
			return $key;
		}
		$new = bin2hex( random_bytes( 32 ) );
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, $new, '', true );
		} else {
			update_option( self::OPTION, $new, true );
		}
		// Read back from the table, past the cache: core's add_option() writes over a row another request inserted in the
		// same instant, so a request whose write was overwritten before this read names its files by the key the table
		// holds. One whose read lands before the other's write stores its file under the losing key, which its record's stem
		// still finds (D-2719).
		wp_cache_delete( 'alloptions', 'options' );
		OptionCache::forget( self::OPTION );
		return self::current();
	}
}
