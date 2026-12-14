<?php
/**
 * Port: a graphic's record written only over what was read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two requests that each read a graphic's list of orders, changed it and wrote it lost one's change (the whole pass's
 * ALL-E13, D-2838). A write through this lands only where the record is still what the request read.
 *
 * @since 1.10.0
 */
interface GraphicMetaSwap {

	/**
	 * Write a graphic's record where it is still the one read. Whether it was written.
	 *
	 * @since 1.10.0
	 *
	 * @param int                  $post The graphic's post's ID.
	 * @param mixed                $from The record exactly as it was read.
	 * @param array<string, mixed> $to   The record to keep.
	 */
	public function swap( int $post, mixed $from, array $to ): bool;
}
