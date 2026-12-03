<?php
/**
 * Port: asking for every part to be read again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the installer may ask of the index without knowing how it is built: after an install, an upgrade or an
 * activation, the index holds nothing, or what the parts held before the plugin was switched off.
 *
 * @since 0.3.0
 */
interface Reindex {

	/**
	 * Ask for everything to be indexed again, from the start. Asked twice, it starts once.
	 *
	 * @since 0.3.0
	 */
	public function requestReindex(): void;

	/**
	 * Queue the index job of every part the picture draws whose layer image has not one resized copy, each job making
	 * its part's copies as a save's does. A job already waiting is not queued twice (D-214).
	 *
	 * @since 0.8.0
	 * @api 1.6.0's `RenditionsMigration`, loaded before the update, calls it on this release's index
	 *      (PreviousContainerTest, D-1271).
	 *
	 * @return int How many parts' jobs were asked for.
	 */
	public function requestRenditions(): int;

	/**
	 * The same, for one batch: the parts after an ID, in ID order, up to so many of them read (S14-2, O6).
	 *
	 * @since 1.7.0
	 *
	 * @param int $after The last part ID the batch before read, or 0 for the first.
	 * @param int $most  How many parts a batch reads.
	 * @return array{queued: int, last: int|null} How many parts' jobs were asked for, and the last ID read, or null
	 *                                            when no part is left after the batch.
	 */
	public function requestRenditionsAfter( int $after, int $most ): array;
}
