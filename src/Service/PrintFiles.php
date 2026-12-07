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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\PrintImages;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print file of an approved line (spec: Proof, rights, approval and the print file (A3); D-2207): made in the
 * background from the original at full resolution and the line's own placement and deck, at the shop's resolution,
 * bleed and type, into the private graphics folder beside the original. CMYK is made only where it can be, and the
 * outcome says where it was not.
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
	 */
	public function __construct( private GraphicReviews $reviews, private GraphicStore $store, private GraphicFiles $files, private PrintImages $images, private PrintTerms $terms ) {}

	/**
	 * Make a line's print file, and say how it went.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function make( int $order, int $item ): PrintOutcome {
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
		$layout   = PrintLayout::of( $line, new ArtSize( $graphic->width, $graphic->height ), $settings->dpi(), $settings->bleed() );
		if ( null === $layout ) {
			return PrintOutcome::TooLarge;
		}
		$name   = PrintFile::name( $line->token, $settings->type() );
		$to     = $this->files->path( $name );
		$colour = null === $to ? null : $this->images->make( $from, $layout, $to, $settings->type(), $settings->cmyk() );
		if ( null === $colour ) {
			return PrintOutcome::Failed;
		}
		$this->reviews->printed( $order, $item, $name );
		return $settings->cmyk() && 'cmyk' !== $colour ? PrintOutcome::MadeInSrgb : PrintOutcome::Made;
	}
}
