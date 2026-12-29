<?php
/**
 * How many pixels GD can decode and save again in a request's memory.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function intdiv;
use function max;

/**
 * GD decodes a graphic into PHP's own memory and saves it again from there: measured at 8.2 bytes a pixel above the
 * request's own memory for a 30-megapixel PNG (`GraphicUploadBenchmarkTest`, D-2238). Under GD the most pixels the shop
 * takes is the lower of its setting and what the request's memory leaves room for, so an upload is refused in words
 * before it is decoded rather than stopping PHP part way.
 *
 * @since 1.9.0
 */
final class GdMemory {

	/**
	 * Bytes a pixel takes while GD decodes and saves it: the 8.2 measured, rounded up to the next whole byte.
	 *
	 * @since 1.9.0
	 */
	public const int BYTES_PER_PIXEL = 9;

	/**
	 * Bytes kept back for the rest of the request's work while the graphic is saved: 32 MB.
	 *
	 * @since 1.9.0
	 */
	public const int MARGIN = 33554432;

	/**
	 * The fewest pixels a size is named for: below a megapixel, the memory is all but used up, and a shopper is told to
	 * try again later or with a smaller image, not a size too small to mean anything (D-2240).
	 *
	 * @since 1.9.0
	 */
	public const int FLOOR = UploadLimits::MEGAPIXEL;

	/**
	 * The most pixels the memory left takes, or null where PHP's memory has no limit.
	 *
	 * @since 1.9.0
	 *
	 * @param int $limit The request's memory limit for image work, in bytes; -1 for none.
	 * @param int $used  The memory the request has taken now, in bytes: PHP holds its limit against it.
	 */
	public static function pixels( int $limit, int $used ): ?int {
		if ( $limit < 0 ) {
			return null;
		}
		return max( 0, intdiv( $limit - $used - self::MARGIN, self::BYTES_PER_PIXEL ) );
	}

	/**
	 * The memory limit image work runs under, as `wp_raise_memory_limit( 'image' )` would set it: the higher of PHP's
	 * and WordPress's for images, -1 where either has none; but where PHP's limit can't be changed, as a host that pins
	 * it with `php_admin_value` has it, WordPress raises nothing, so PHP's own is the limit (PERF-1, D-2290).
	 *
	 * @since 1.9.0
	 *
	 * @param int  $current    PHP's `memory_limit`, in bytes; -1 for none.
	 * @param int  $image      WordPress's limit for image work, in bytes; -1 for none.
	 * @param bool $changeable Whether PHP's limit may be changed (`wp_is_ini_value_changeable()`).
	 */
	public static function limit( int $current, int $image, bool $changeable ): int {
		if ( ! $changeable || -1 === $current ) {
			return $current;
		}
		return -1 === $image ? -1 : max( $current, $image );
	}
}
