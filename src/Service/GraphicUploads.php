<?php
/**
 * Taking a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicsFreed;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Port\GraphicNotKept;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicsCarted;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An upload, from the file PHP received to a kept graphic (spec: Your own graphic, Uploads (A1)), in the order the
 * OWASP File Upload Cheat Sheet's controls ask. From 1.10.0 the checks that refuse and write nothing (offered, counted,
 * held to the limits, the room on the site and on the disk) are `UploadAdmission`'s, asked here in the same order;
 * this class keeps the file, frees what it replaces and queues the retention (the release audit's ALL-C-3, D-2980):
 *
 * - **Offered:** the kit named must have its Your own graphic switch on, or the upload is refused as not there.
 * - **Counted by the hour** against the address that sent it, before a session is started for it, so a request with
 *   no cookie, which a session can't count, is held all the same (D-2220).
 * - **Held to the limits before it is decoded:** its size, the type its content is and the pixels its header claims.
 * - **Room for it:** a shopper (an account, or a visitor's session) past the shop's count replaces their oldest
 *   graphic no order holds, once the new one is kept; where an order holds each, the upload is refused. From 1.10.0
 *   a build they saved and a line of their cart hold one as an order does (D-2745, D-2833).
 * - **Room on the site:** where the site keeps as many graphics no order holds as the shop allows, one that replaces
 *   none is refused, so the uploads folder can't fill the disk (D-2220).
 * - **Room on the disk:** where the disk would keep less free space than the shop's margin after the most a graphic may
 *   take, the upload is refused before anything is written, and the shop told once an hour (D-2493, D-2547).
 * - **Re-encoded** by the image editor at full size into the private folder, under a random token, with a display copy
 *   beside it (D-2297). The uploaded bytes are never kept, and nothing the request sent, its file's name least of all,
 *   reaches a path. A saved file past the shop's byte limit is refused, so the site's count bounds the folder (D-2298).
 * - **Recorded,** and where the record fails, the saved files are deleted: a failure leaves nothing behind. Recorded,
 *   it is counted again, so uploads that passed the site's count together keep none past it (D-2298).
 * - **The retention's job** is queued once, daily, from the first upload, and by an upload the full site refuses, so
 *   a full site's job, cancelled by a deactivation, comes back (D-2274).
 *
 * @since 1.9.0
 */
final class GraphicUploads {

	/**
	 * Whether the upload may come: every check that refuses and writes nothing (1.10.0, ALL-C-3, D-2980).
	 *
	 * @var UploadAdmission
	 */
	private UploadAdmission $admission;

	/**
	 * The saved builds, whose graphics an upload never replaces; null in a copy built as 1.9.0 built it (D-2745).
	 *
	 * @var SavedBuildStore|null
	 */
	private ?SavedBuildStore $saved = null;

	/**
	 * The shopper's cart, whose lines' graphics an upload never replaces; null in a copy built as 1.9.0 built it
	 * (D-2833).
	 *
	 * @var GraphicsCarted|null
	 */
	private ?GraphicsCarted $carted = null;

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore   $store   The records.
	 * @param GraphicFiles   $files   The private folder.
	 * @param GraphicImages  $images  Reads and re-encodes the image.
	 * @param GraphicOwners  $owners  Who is asking.
	 * @param GraphicTerms   $terms   The shop's limits.
	 * @param GraphicRemoval $removal Deletes a replaced graphic.
	 * @param Clock          $clock   When it came.
	 * @param Queue          $queue   Queues the retention's job.
	 * @param GraphicDecks   $decks   Whether the kit offers a graphic.
	 * @param UploadRate     $rate    The hourly count.
	 * @param Logger         $logger  Where a graphic the site could not keep is said, once an hour each way (D-2224).
	 */
	public function __construct( private GraphicStore $store, private GraphicFiles $files, private GraphicImages $images, GraphicOwners $owners, GraphicTerms $terms, private GraphicRemoval $removal, private Clock $clock, private Queue $queue, GraphicDecks $decks, UploadRate $rate, private Logger $logger ) {
		$this->admission = new UploadAdmission( $decks, $rate, $owners, $terms, $images, $store, $logger, $queue, $clock );
	}

	/**
	 * A copy that checks the disk's free space before it writes (1.10.0, D-2493). Called only from the container's
	 * additions (D-208); one built as 1.9.0 built it checks none (D-2547).
	 *
	 * @since 1.10.0
	 *
	 * @param DiskSpace $space The disk's free space.
	 */
	public function withSpace( DiskSpace $space ): self {
		$copy            = clone $this;
		$copy->admission = $this->admission->withSpace( $space );
		return $copy;
	}

	/**
	 * A copy that never replaces a graphic a build the shopper saved holds (1.10.0, the lane audit's should-fix 10,
	 * D-2745). Called only from the container's additions (D-208); one built as 1.9.0 built it reads no saved build.
	 *
	 * @since 1.10.0
	 *
	 * @param SavedBuildStore $saved The saved builds.
	 */
	public function withSaved( SavedBuildStore $saved ): self {
		$copy        = clone $this;
		$copy->saved = $saved;
		return $copy;
	}

	/**
	 * A copy that never replaces a graphic a line of the shopper's cart carries, which would stop that line at checkout
	 * (1.10.0, the release audit's P-1, D-2833). Called only from the container's additions (D-208); one built as 1.9.0
	 * built it reads no cart.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicsCarted $carted Whether the cart holds a graphic.
	 */
	public function withCarted( GraphicsCarted $carted ): self {
		$copy         = clone $this;
		$copy->carted = $carted;
		return $copy;
	}

	/**
	 * Take an uploaded file.
	 *
	 * @since 1.9.0
	 *
	 * @param string $path  The file PHP received.
	 * @param int    $bytes Its size.
	 * @param int    $kit   The kit product's ID the shopper is building.
	 * @param string $who   What the sender is counted as (`Rest\Sender::who()`).
	 * @throws GraphicRefused Where it is refused, with the reason's code.
	 * @throws SpaceRefused Where the disk would keep less than the shop's margin free after it (D-2493).
	 * @throws EditorRefused Where no image editor of the site can save its type (#294, D-2731).
	 */
	public function upload( string $path, int $bytes, int $kit, string $who ): Graphic {
		[ $owner, $type, $limits ] = $this->admission->sender( $path, $bytes, $kit, $who );
		// The oldest that no order, build the shopper saved or line of their cart holds, as many as leave room (D-2745,
		// D-2833).
		$own   = $this->store->ofOwner( $owner->key );
		$freed = GraphicsFreed::of( $own, $limits->count, $this->held( $own, $owner ) );
		$this->admission->room( $limits, array() !== $freed );
		$graphic = $this->kept( $path, $owner->key, $type, $limits->bytes );
		if ( array() === $freed ) {
			$this->counted( $graphic, $limits );
		}
		foreach ( $freed as $token ) {
			$old = $this->store->find( $token );
			if ( null !== $old ) {
				$this->removal->remove( $old );
			}
		}
		PurgeDaily::queue( $this->queue, $this->clock );
		return $graphic;
	}

	/**
	 * The tokens an upload never replaces though no order holds them: those the builds the shopper saved hold (D-2745)
	 * and, of their own graphics, those a line of their cart carries (the release audit's P-1, D-2833).
	 *
	 * @param list<Graphic> $own   The shopper's graphics.
	 * @param GraphicOwner  $owner Who is asking.
	 * @return list<string>
	 */
	private function held( array $own, GraphicOwner $owner ): array {
		$held = null === $this->saved ? array() : SavedArtTokens::of( $this->saved, $owner );
		foreach ( $own as $graphic ) {
			if ( true === $this->carted?->carts( $graphic->token ) ) {
				$held[] = $graphic->token;
			}
		}
		return $held;
	}

	/**
	 * The file re-encoded into the private folder with its display copy, under the names `GraphicFile` gives them
	 * (COH-A1, PERF-3, D-2296, D-2297), and recorded.
	 *
	 * @param string      $path  The file PHP received.
	 * @param string      $owner The owner's key.
	 * @param GraphicType $type  The type its content is.
	 * @param int         $most  The most bytes the saved file may have: the shop's byte limit (SEC-4, D-2298).
	 * @throws GraphicRefused Where the image editor can't save it, the saved file is past the limit or the record can't
	 *                        be kept, with nothing left behind.
	 * @throws EditorRefused Where no image editor of the site saves its type.
	 */
	private function kept( string $path, string $owner, GraphicType $type, int $most ): Graphic {
		$token = GraphicToken::of( random_bytes( 16 ) );
		// No record of it is looked for while its files are stored (D-2726).
		RecordStem::fresh( $this->files, $token );
		$file  = GraphicFile::printed( $token, $type );
		$names = GraphicFile::all( $token, $type );
		$to    = $this->files->path( $file );
		if ( null === $to ) {
			// The site's failure, not the file's: said as the shop being unable to take one now (UPD-6, D-2277).
			$this->unsaved( 'graphic_no_folder', $type );
			$refused = GraphicRefused::because( UploadRefusal::Unavailable );
			throw $refused;
		}
		if ( ! $this->images->editable( $type ) ) {
			// Nor is it a failure that passes: no editor saves the type, so the shopper is told the shop can't take it,
			// not to try again later, and Site Health and the Build tab say so (#294, D-2731).
			$this->unsaved( 'graphic_no_editor', $type );
			$refused = EditorRefused::now();
			throw $refused;
		}
		$saved = $this->images->encode( $path, $to, $type, $this->paths( GraphicFile::views( $token, $type ) ) );
		if ( null === $saved ) {
			$this->unsaved( 'graphic_not_saved', $type );
			$this->forget( $names );
			$refused = GraphicRefused::because( UploadRefusal::Unreadable );
			throw $refused;
		}
		$bytes = $this->files->size( $file );
		if ( $bytes > $most ) {
			// Saved again at print quality, a noisy photo can be three times what was sent (SEC-4, D-2298).
			$this->forget( $names );
			$refused = GraphicRefused::because( UploadRefusal::Saved );
			throw $refused;
		}
		$graphic = new Graphic( $token, $owner, $type, $saved->width, $saved->height, $bytes, $this->clock->now(), 0 );
		try {
			$this->store->add( $graphic );
			// The stem its file was stored under, where the key changed since (D-2719).
			RecordStem::of( $this->store, $this->files, $token, $to );
		} catch ( GraphicNotKept ) {
			$this->logger->hourly( 'graphic_not_recorded', Logger::ERROR, 'A shopper\'s graphic was refused: its record could not be kept.', array( 'type' => $type->value ) );
			$this->forget( $names );
			$refused = GraphicRefused::because( UploadRefusal::Unavailable );
			throw $refused;
		}
		return $graphic;
	}

	/**
	 * A new graphic counted again once it is recorded, where it replaces none: uploads sent together all pass the
	 * site's count before any is added, so one that now finds the site past its count takes itself back out and is
	 * refused, and none is kept past it (SEC-4, D-2298).
	 *
	 * @param Graphic      $graphic The graphic, recorded.
	 * @param UploadLimits $limits  The shop's limits.
	 * @throws GraphicRefused Where the site is past its count.
	 */
	private function counted( Graphic $graphic, UploadLimits $limits ): void {
		$held = $this->admission->past( $limits );
		if ( null !== $held ) {
			$this->removal->remove( $graphic );
			$this->admission->full( $held, $limits );
		}
	}

	/**
	 * Where each file of the folder goes, by its key; one the folder can't give is left out.
	 *
	 * @param array<string, string> $names The files' names, by key.
	 * @return array<string, string>
	 */
	private function paths( array $names ): array {
		$paths = array();
		foreach ( $names as $key => $name ) {
			$path = $this->files->path( $name );
			if ( null !== $path ) {
				$paths[ $key ] = $path;
			}
		}
		return $paths;
	}

	/**
	 * Delete each of a graphic's files that is there.
	 *
	 * @param list<string> $names The files' names.
	 */
	private function forget( array $names ): void {
		foreach ( $names as $name ) {
			$this->files->delete( $name );
		}
	}

	/**
	 * Say, for the shop and once an hour, why a graphic could not be kept: the type alone, never the file, its name or
	 * who sent it (audit #6, D-2224). No folder and no editor are the site's fault, said as errors; a file the editor
	 * can't save may be the shopper's.
	 *
	 * @param 'graphic_no_folder'|'graphic_no_editor'|'graphic_not_saved' $why Why.
	 * @param GraphicType                                                 $type The type its content is.
	 */
	private function unsaved( string $why, GraphicType $type ): void {
		$said = array(
			'graphic_no_folder' => 'A shopper\'s graphic was refused: the uploads folder could not be written.',
			'graphic_no_editor' => 'A shopper\'s graphic was refused: no image editor on the site can save its type.',
			'graphic_not_saved' => 'A shopper\'s graphic was refused: the image editor could not save it.',
		);
		$this->logger->hourly( $why, 'graphic_not_saved' === $why ? Logger::WARNING : Logger::ERROR, $said[ $why ], array( 'type' => $type->value ) );
	}
}
