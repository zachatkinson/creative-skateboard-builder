<?php
/**
 * Whether the site keeps any shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one read activation asks before it queues a graphic's job: one page of one record (the 1.13.0 whole read's
 * W5-5). `GraphicPurgeOwed` and `PrintFilesOwed` each wrote it; both shipped (1.9.0, 1.10.0) and gain no static method
 * (D-1351), so it is a class of its own. `Adapter\WooGraphicsUsed::inUse()` asks something else, the ticked
 * confirmations too, and keeps its own.
 *
 * @since 1.13.0
 */
final class GraphicsKept {

	/**
	 * Whether any graphic's record is kept.
	 *
	 * @since 1.13.0
	 *
	 * @param GraphicStore $store The graphics' records.
	 */
	public static function any( GraphicStore $store ): bool {
		return $store->page( 0, 1 )->read() > 0;
	}
}
