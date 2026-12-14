<?php
/**
 * The free space on the disk that holds shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read before a graphic or a print file is written, and by Site Health (D-2493).
 *
 * @since 1.10.0
 */
interface DiskSpace {

	/**
	 * The free bytes, or null where the host gives none to read: `disk_free_space()` missing, disabled or answering
	 * false.
	 *
	 * @since 1.10.0
	 */
	public function free(): ?int;
}
