<?php
/**
 * Where the site's count of graphics stands against its limit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * As `SiteCount::state()` reads it, for Site Health (#297, D-2732).
 *
 * @since 1.10.0
 */
enum SiteCountState: string {

	/**
	 * Below four fifths of the limit.
	 */
	case Room = 'room';

	/**
	 * Four fifths of the limit or more, below it.
	 */
	case Near = 'near';

	/**
	 * At the limit or past it: an upload that replaces none is refused.
	 */
	case Full = 'full';
}
