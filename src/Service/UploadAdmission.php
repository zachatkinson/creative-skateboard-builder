<?php
/**
 * Whether a shopper's graphic may come.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The half of an upload that refuses and writes nothing (spec: Your own graphic, Uploads (A1)): whether the kit
 * offers a graphic, the sender's hourly count, a session to own it, the limits its header is held to before it is
 * decoded, then the room for it on the site and on the disk. `GraphicUploads`, which keeps the file, asks each in
 * order and held them all beside the keeping until 1.10.0 (the release audit's ALL-C-3, D-2980). It is built from
 * that class's own arguments, its constructor being 1.9.0's (D-208).
 *
 * @since 1.10.0
 */
final class UploadAdmission {

	/**
	 * The disk's free space, where the container gives it (D-2547).
	 *
	 * @var DiskSpace|null
	 */
	private ?DiskSpace $space = null;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicDecks  $decks  Whether the kit offers a graphic.
	 * @param UploadRate    $rate   The hourly count.
	 * @param GraphicOwners $owners Who is asking.
	 * @param GraphicTerms  $terms  The shop's limits.
	 * @param GraphicImages $images Reads the image's header.
	 * @param GraphicStore  $store  The records, for the site's count.
	 * @param Logger        $logger Where a graphic the site had no room for is said, once an hour each way (D-2224).
	 * @param Queue         $queue  Queues the retention's job for a full site.
	 * @param Clock         $clock  Now.
	 */
	public function __construct( private GraphicDecks $decks, private UploadRate $rate, private GraphicOwners $owners, private GraphicTerms $terms, private GraphicImages $images, private GraphicStore $store, private Logger $logger, private Queue $queue, private Clock $clock ) {}

	/**
	 * A copy that checks the disk's free space (D-2493); one without checks none (D-2547).
	 *
	 * @since 1.10.0
	 *
	 * @param DiskSpace $space The disk's free space.
	 */
	public function withSpace( DiskSpace $space ): self {
		$copy        = clone $this;
		$copy->space = $space;
		return $copy;
	}

	/**
	 * Who sends the file and what it is, where it may come at all, in the order the OWASP File Upload Cheat Sheet's
	 * controls ask: offered, counted by the hour before a session is started (D-2220), owned, and held to the limits
	 * before it is decoded.
	 *
	 * @since 1.10.0
	 *
	 * @param string $path  The file PHP received.
	 * @param int    $bytes Its size.
	 * @param int    $kit   The kit product's ID the shopper is building.
	 * @param string $who   What the sender is counted as (`Rest\Sender::who()`).
	 * @return array{GraphicOwner, GraphicType, UploadLimits} Who owns it, the type its content is and the shop's limits.
	 * @throws GraphicRefused Where it is refused, with the reason's code.
	 */
	public function sender( string $path, int $bytes, int $kit, string $who ): array {
		if ( ! $this->decks->offered( $kit ) ) {
			$refused = GraphicRefused::because( UploadRefusal::Off );
			throw $refused;
		}
		$limits = $this->terms->limits();
		$wait   = $this->rate->wait( $who, $limits->hourly );
		if ( $wait > 0 ) {
			$refused = GraphicRefused::because( UploadRefusal::Hourly, $wait );
			throw $refused;
		}
		$owner = $this->owners->current( true );
		if ( null === $owner ) {
			$refused = GraphicRefused::because( UploadRefusal::NoSession );
			throw $refused;
		}
		// No header to read where no file came, empty or refused by PHP for its size (D-2222).
		$type = $limits->accepted( $bytes, '' !== $path && $bytes > 0 ? $this->images->header( $path ) : GraphicHeader::none() );
		return array( $owner, $type, $limits );
	}

	/**
	 * Whether there is room for it: on the site, for a graphic that replaces none of the shopper's own, and on the
	 * disk, before anything is decoded or written.
	 *
	 * @since 1.10.0
	 *
	 * @param UploadLimits $limits   The shop's limits.
	 * @param bool         $replaces Whether it replaces one of the shopper's own.
	 * @throws GraphicRefused Where the site is full.
	 * @throws SpaceRefused Where the disk would keep less than the shop's margin free after it (D-2493).
	 */
	public function room( UploadLimits $limits, bool $replaces ): void {
		if ( ! $replaces ) {
			$held = $this->store->unordered();
			if ( $limits->siteFull( $held ) ) {
				// The job that empties a full site, in case a deactivation cancelled it, so it is never held full for
				// good (UPD-1, D-2274).
				PurgeDaily::queue( $this->queue, $this->clock );
				$this->full( $held, $limits );
			}
		}
		$this->roomOnDisk( $limits->bytes );
	}

	/**
	 * Whether the site is past its count once a graphic that replaces none is recorded: uploads sent together all
	 * pass the site's count before any is added (SEC-4, D-2298).
	 *
	 * @since 1.10.0
	 *
	 * @param UploadLimits $limits The shop's limits.
	 * @return int|null How many graphics no order holds the site keeps, where that is past its count.
	 */
	public function past( UploadLimits $limits ): ?int {
		$held = $this->store->unordered();
		return $limits->pastSite( $held ) ? $held : null;
	}

	/**
	 * A full site's refusal, said for the shop once an hour with the count and the limit, so it isn't only the shopper
	 * who learns of it (Cowork's 1.9.0 review, #297, D-2732).
	 *
	 * @since 1.10.0
	 *
	 * @param int          $held   How many graphics no order holds the site keeps.
	 * @param UploadLimits $limits The shop's limits.
	 * @throws GraphicRefused Always.
	 */
	public function full( int $held, UploadLimits $limits ): never {
		$this->logger->hourly(
			'graphic_site_full',
			Logger::ERROR,
			'A shopper\'s graphic was refused: the site keeps as many graphics no order holds as Graphics the site keeps allows.',
			array(
				'held'  => $held,
				'limit' => $limits->site,
			)
		);
		$refused = GraphicRefused::because( UploadRefusal::SiteFull );
		throw $refused;
	}

	/**
	 * Whether the disk keeps the shop's margin free after the most a kept graphic's files may take, the byte limit
	 * (D-2298): where it would not, the shop is told once an hour and the upload refused before anything is written
	 * (D-2493, D-2547).
	 *
	 * @param int $most The most bytes the saved file may have.
	 * @throws SpaceRefused Where it would not.
	 */
	private function roomOnDisk( int $most ): void {
		if ( null === $this->space || SpaceMargin::of( $this->terms->settings() )->fits( $this->space->free(), $most ) ) {
			return;
		}
		$this->logger->hourly( 'graphic_no_space', Logger::ERROR, 'A shopper\'s graphic was refused: the disk has less free space than the shop keeps.' );
		$refused = SpaceRefused::now();
		throw $refused;
	}
}
