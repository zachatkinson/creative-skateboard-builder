<?php
/**
 * The build pictures' folder kept under its cap.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\PictureBytes;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The pictures folder's upkeep: the pictures not shown for `ComposedPictures::KEPT_DAYS` deleted, then the oldest until
 * the folder is under `MOST_BYTES`; and whether it is at its cap by the count its files keep (S12-11, D-1777).
 * `ComposedPictures` asked for, drew and found the pictures and kept the folder too (the 1.11.0 audit's ALL-C-5,
 * D-3335); it delegates the upkeep here, as its health to `PictureHealth`. A class of its own, as `ComposedPictures`
 * is 0.7.0's (D-1351).
 *
 * @since 1.11.0
 */
final readonly class PictureUpkeep {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param PictureFiles $files The pictures' files.
	 * @param Clock        $clock The time.
	 */
	public function __construct( private PictureFiles $files, private Clock $clock ) {}

	/**
	 * Delete the pictures not shown for KEPT_DAYS, then the oldest until the folder is under its cap.
	 *
	 * @since 1.11.0
	 *
	 * @return int How many files were deleted.
	 */
	public function prune(): int {
		return $this->files->prune( $this->clock->now()->getTimestamp() - ComposedPictures::KEPT_DAYS * ComposedPictures::DAY, ComposedPictures::MOST_BYTES );
	}

	/**
	 * Whether the folder is at its cap, by the count its files keep, or no prune has counted it yet; files that keep no
	 * count, as 1.6.0's, are listed before every job, as they were (D-1777).
	 *
	 * @since 1.11.0
	 */
	public function full(): bool {
		$bytes = $this->files instanceof PictureBytes ? $this->files->bytes() : null;
		return null === $bytes || $bytes >= ComposedPictures::MOST_BYTES;
	}
}
