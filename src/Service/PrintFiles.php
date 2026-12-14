<?php
/**
 * Makes an approved graphic's print file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimit;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintMemory;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\PrintImages;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print file of an approved line (spec: Proof, rights, approval and the print file (A3); D-2207): made in the
 * background from the original at full resolution and the line's own placement and deck, at the shop's resolution,
 * bleed and type, in sRGB with its profile (D-2503), into the private graphics folder beside the original, where
 * the disk has room for it (D-2550).
 *
 * @since 1.10.0
 */
final class PrintFiles {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicReviews $reviews  The orders' graphics.
	 * @param GraphicStore   $store    The graphics' records.
	 * @param GraphicFiles   $files    Their private folder.
	 * @param PrintImages    $images   Makes the file.
	 * @param PrintTerms     $terms    The shop's printing settings.
	 * @param DiskSpace      $space    The disk's free space.
	 * @param GraphicTerms   $graphics The graphics' settings, the free space to keep among them (D-2546).
	 */
	public function __construct( private GraphicReviews $reviews, private GraphicStore $store, private GraphicFiles $files, private PrintImages $images, private PrintTerms $terms, private DiskSpace $space, private GraphicTerms $graphics ) {}

	/**
	 * Make a line's print file, and say how it went. Where GD makes it, the memory is asked first, and where it has no
	 * room for every image GD holds at once, nothing is made (D-2504). Where ImageMagick makes it, nothing is made
	 * where the file is past the limits its host sets (PERF-3, D-3052). Nor is it where the disk would keep less than the
	 * shop's free space after the largest the file may be (D-2493, D-2550).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function make( int $order, int $item ): PrintOutcome {
		$planned = $this->planned( $order, $item );
		if ( $planned instanceof PrintOutcome ) {
			return $planned;
		}
		[ $from, $layout, $pixels, $type, $token ] = $planned;
		$room                                      = $this->images->room();
		if ( null !== $room && $room < $pixels ) {
			return PrintOutcome::NoMemory;
		}
		// Where ImageMagick makes it, its host's limits are read first: a file past one fails with no reason given.
		$past = $this->images->limits( $type )?->past( $layout );
		if ( null !== $past ) {
			return PrintLimit::Side === $past ? PrintOutcome::PastSide : PrintOutcome::PastRoom;
		}
		if ( ! SpaceMargin::of( $this->graphics->settings() )->fits( $this->space->free(), PrintFile::most( $layout ) ) ) {
			return PrintOutcome::NoSpace;
		}
		// The line's own file: a graphic several lines hold is placed on each one's deck (A4's audit, F1, D-2685).
		$name = PrintFile::name( $token, $type, $item );
		$to   = $this->files->path( $name );
		if ( null === $to || ! $this->images->make( $from, $layout, $to, $type ) ) {
			return PrintOutcome::Failed;
		}
		$this->reviews->printed( $order, $item, $name );
		// Made again in another type, the line's file in the type before goes, so the line keeps one (A-6).
		foreach ( array_diff( PrintFile::names( $token, $item ), array( $name ) ) as $before ) {
			$this->files->delete( $before );
		}
		return PrintOutcome::Made;
	}

	/**
	 * The file a line's job would make, and the memory GD needs to make it, for the note where it has no room; null
	 * where the job would make none (D-2504).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @return array{width: int, height: int, megabytes: int}|null
	 */
	public function needs( int $order, int $item ): ?array {
		$planned = $this->planned( $order, $item );
		if ( $planned instanceof PrintOutcome ) {
			return null;
		}
		return array(
			'width'     => $planned[1]->width,
			'height'    => $planned[1]->height,
			'megabytes' => PrintMemory::megabytes( $planned[2] ),
		);
	}

	/**
	 * What the job makes the file from, or why it makes none: the original's path, the layout, the pixels GD holds to
	 * make it, the file's type and the graphic's token.
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @return PrintOutcome|array{0: string, 1: PrintLayout, 2: int, 3: string, 4: string}
	 */
	private function planned( int $order, int $item ): PrintOutcome|array {
		$found = $this->reviews->lines( $order )[ $item ] ?? null;
		if ( null === $found || ReviewState::Approved !== $found['review']->state ) {
			return PrintOutcome::NotApproved;
		}
		$line    = $found['line'];
		$graphic = $this->store->find( $line->token );
		$from    = null === $graphic ? null : $this->files->path( $graphic->fileName() );
		if ( null === $graphic || null === $from || $this->files->size( $graphic->fileName() ) < 1 ) {
			return PrintOutcome::Missing;
		}
		$settings = $this->terms->settings();
		$art      = new ArtSize( $graphic->width, $graphic->height );
		$layout   = PrintLayout::of( $line, $art, $settings->dpi(), $settings->bleed() );
		if ( null === $layout ) {
			return PrintOutcome::TooLarge;
		}
		return array( $from, $layout, PrintMemory::pixels( $layout, $art ), $settings->type(), $line->token );
	}
}
