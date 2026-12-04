<?php
/**
 * A manifest source that keeps what it read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Forgets the manifest it keeps, so the next read asks the releases again (Dashboard > Updates > Check again). An
 * interface of its own beside `ManifestSource`, which 1.6.0 shipped without it (D-1352, D-1760).
 *
 * @since 1.7.0
 */
interface ManifestCache {

	/**
	 * Forget the kept manifest.
	 *
	 * @since 1.7.0
	 */
	public function forget(): void;
}
