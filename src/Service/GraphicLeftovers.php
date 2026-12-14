<?php
/**
 * The files of graphics whose records went by another path.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\OldGraphicFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A graphic's record can be deleted by a path that is not `GraphicRemoval`'s: WordPress deletes every post an account
 * wrote when a network's admin deletes it, on each of its sites, whatever the post type says
 * (wp-admin/includes/ms.php:183-186 in WordPress 7.1.5), where the plugin may not be loaded; and a shop's own code may
 * call `wp_delete_post()`. So whenever a graphic's post is deleted its file goes with it, by the token, whatever its
 * type (`forget()`, on `before_delete_post`; the network's must-use file does the same where the plugin is not loaded),
 * and the daily retention deletes any file of the folder that has no record and is older than the retention for a
 * graphic no order holds (`sweep()`), for a delete that failed or came before either was there (audit SEC-3, UPD-4,
 * D-2272). A file is named by its token, or from 1.10.0 by its token's stem, and either is matched to its record
 * (D-2700).
 *
 * @since 1.9.0
 */
final class GraphicLeftovers {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore $store  The records.
	 * @param GraphicFiles $files  The private folder.
	 * @param Logger       $logger Where a file that could not be deleted is said, once an hour.
	 */
	public function __construct( private GraphicStore $store, private GraphicFiles $files, private Logger $logger ) {}

	/**
	 * The whole folder, a batch at a time, from 1.10.0 (the release audit's UPD-2, D-2836); null before.
	 *
	 * @var OldGraphicFiles|null
	 */
	private ?OldGraphicFiles $walk = null;

	/**
	 * A copy whose sweep reads the whole folder, a batch at a time, where it read the first files the folder listed:
	 * the files of graphics an order holds could fill that list every day, and a leftover past them was never
	 * reached (the release audit's UPD-2, D-2836). Called only from the container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param OldGraphicFiles $walk The folder's old files, a batch at a time.
	 */
	public function withWalk( OldGraphicFiles $walk ): self {
		$copy       = clone $this;
		$copy->walk = $walk;
		return $copy;
	}

	/**
	 * Delete a graphic's file, whatever its type, as its record is deleted.
	 *
	 * @since 1.9.0
	 *
	 * @param string $token The graphic's token, its post's name.
	 */
	public function forget( string $token ): void {
		if ( ! GraphicToken::is( $token ) ) {
			return;
		}
		// Each line's print file too, which is named by its line as well (A4's audit, A-2, D-2685).
		foreach ( array( ...GraphicToken::files( $token ), ...GraphicPrintNames::of( $this->files, $token ) ) as $file ) {
			$this->deleted( $file );
		}
	}

	/**
	 * Delete the files of the folder last written before a moment that have no record. How many were deleted.
	 *
	 * @since 1.9.0
	 *
	 * @param int $before The moment, as a UTC timestamp.
	 */
	public function sweep( int $before ): int {
		// Under a key other than the folder's files', a stem and a token look alike and neither can be matched to a
		// record, so every file stays until the key is put back (A4's lane audit, F2, D-2705).
		if ( ! NameKeyHolds::of( $this->files ) ) {
			$this->logger->hourly( 'graphic_name_key_changed', Logger::ERROR, 'The key shoppers\' graphics are named by is missing or not the one their files were stored under, so those files cannot be read and none is deleted as a leftover. Put back the cbuild_graphic_name_key option from the backup the files came with.' );
			return 0;
		}
		$most = GraphicJobs::BATCH * GraphicJobs::PAGES;
		if ( null === $this->walk ) {
			return $this->swept( $this->files->older( $before, $most ) );
		}
		// Every old file is read, a run's worth at a time, and a run stops once it has deleted a run's worth: what is
		// left goes the next day (UPD-2, D-2836).
		$deleted = 0;
		$this->walk->each(
			$before,
			$most,
			function ( array $names ) use ( &$deleted, $most ): bool {
				$deleted += $this->swept( $names );
				return $deleted < $most;
			}
		);
		return $deleted;
	}

	/**
	 * Delete those of a list of files that have no record. How many were deleted.
	 *
	 * @param list<string> $names The files' names.
	 */
	private function swept( array $names ): int {
		$tokens = array();
		foreach ( $names as $name ) {
			// The port lists graphics' files alone; a name that is none is never deleted here.
			$token = GraphicToken::ofFile( $name );
			if ( null !== $token ) {
				$tokens[ $name ] = $token;
			}
		}
		// Looked up by key: a page is up to 2,000 names, each asked of both lists (the 1.10.0 audit's ALL-C-6).
		$recorded = array_flip( $this->store->recorded( array_values( $tokens ) ) );
		$left     = array_filter( $tokens, static fn( string $token ): bool => ! isset( $recorded[ $token ] ) );
		// From 1.10.0 a file is named by its token's stem, which no record names: those that are a record's stay (D-2700).
		$stems   = array_flip( GraphicStemsFound::of( $this->store, array_values( array_unique( $left ) ) ) );
		$deleted = 0;
		foreach ( $left as $name => $prefix ) {
			if ( ! isset( $stems[ $prefix ] ) && $this->deleted( $name ) ) {
				++$deleted;
			}
		}
		return $deleted;
	}

	/**
	 * Delete a file, and say so once an hour where it stays. Whether it is gone.
	 *
	 * @param string $file The file's name.
	 */
	private function deleted( string $file ): bool {
		if ( $this->files->delete( $file ) ) {
			return true;
		}
		$this->logger->hourly( 'graphic_file_not_deleted', Logger::ERROR, 'A shopper\'s graphic\'s file whose record is gone could not be deleted.' );
		return false;
	}
}
