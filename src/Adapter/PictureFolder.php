<?php
/**
 * What the composed pictures' folder keeps, touches and prunes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Time\Day;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WpPictureFiles' rules for its folder (D-196, D-1777), from the files' times and sizes WordPress's filesystem gives:
 * which pictures a prune deletes and what the rest hold, when a shown picture's time is moved on, the count kept of
 * the folder's size, and the folder whose permissions say whether it can be written. WpPictureFiles reads and writes
 * the files, so the rules are unit tested apart from them (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `WpPictureFiles::prune()`, `::used()`, `::bytes()` and `::writable()`.
 */
final class PictureFolder {

	/**
	 * How long a shown picture goes untouched: its file's time is a day's measure of when it was last used.
	 */
	private const int TOUCHED = Day::SECONDS;

	/**
	 * The files a prune deletes, in order, and what the rest hold: first each last used before the moment, then the
	 * oldest of the rest until the folder holds no more than a size.
	 *
	 * @since 1.9.0
	 *
	 * @param list<array{0: int, 1: string, 2: int}> $files     Each file's time, path and size.
	 * @param int                                    $before    The moment, a UTC timestamp.
	 * @param int                                    $mostBytes The most the folder may hold.
	 * @return array{0: list<string>, 1: int}
	 */
	public static function prune( array $files, int $before, int $mostBytes ): array {
		$gone = array();
		$kept = array();
		foreach ( $files as $file ) {
			if ( $file[0] < $before ) {
				$gone[] = $file[1];
				continue;
			}
			$kept[] = $file;
		}
		sort( $kept );
		$total = array_sum( array_column( $kept, 2 ) );
		while ( $total > $mostBytes && array() !== $kept ) {
			[ , $path, $bytes ] = array_shift( $kept );
			$gone[]             = $path;
			$total             -= $bytes;
		}
		return array( $gone, $total );
	}

	/**
	 * Whether a shown picture's time is moved on: where its file is there and was last used over a day ago.
	 *
	 * @since 1.9.0
	 *
	 * @param int|false $then Its file's time, false where there is none.
	 * @param int       $now  The time, a UTC timestamp.
	 */
	public static function stale( int|false $then, int $now ): bool {
		return false !== $then && $then < $now - self::TOUCHED;
	}

	/**
	 * The folder's size as counted, or null where no prune has counted it.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $stored What the option holds.
	 */
	public static function bytes( mixed $stored ): ?int {
		return is_numeric( $stored ) ? max( 0, (int) $stored ) : null;
	}

	/**
	 * The folder, or the nearest folder above it that is there: the one whose permissions say whether it can be made
	 * and written.
	 *
	 * @since 1.9.0
	 *
	 * @param string                $dir   The folder.
	 * @param Closure(string): bool $there Whether a folder is there.
	 */
	public static function existing( string $dir, Closure $there ): string {
		while ( ! $there( $dir ) && dirname( $dir ) !== $dir ) {
			$dir = dirname( $dir );
		}
		return $dir;
	}
}
