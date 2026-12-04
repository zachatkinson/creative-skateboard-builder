<?php
/**
 * A build's composed pictures: asked for, drawn in the background, and found by their names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotPicks;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Canvas;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\PictureBytes;
use CreativeBranding\SkateboardBuilder\Port\PictureFailure;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one place a build's composed picture is named, asked for and drawn (spec: Options and jobs; D-197). A
 * picture is asked for, never waited on: an add to the cart, Edit build's among them, queues the build's job, and the
 * job draws a picture for each use. The job takes the build's IDs only and works the build out again; a build that
 * does not pass validation now, or whose picks are not all its own, gets no picture. The queue is capped: while it
 * holds QUEUED_MOST builds, nothing more is asked for and the deck's photo stands in, so a stream of made-up builds
 * costs one count each. A part with no layer image is left out of the drawing, as it is in the page's. From 1.1.0
 * another plugin answers for each part's layer in each use's picture, drawn as it is, blurred or left out, and the
 * answer is in the picture's name, so a flag set after a picture was drawn draws another (D-309).
 *
 * @since 0.7.0
 */
final class ComposedPictures {

	/**
	 * The job that draws a build's pictures. `Options::JOB_COMPOSE_PICTURE` names the same action for the hooks.
	 *
	 * @since 0.7.0
	 */
	public const string JOB = 'cbuild_compose_picture';

	/**
	 * The daily job that prunes the pictures. `Options::JOB_PRUNE_PICTURES` names the same action for the hooks.
	 *
	 * @since 0.7.0
	 */
	public const string PRUNE = 'cbuild_prune_pictures';

	/**
	 * A day, in seconds: how often the pruning runs.
	 *
	 * @since 0.7.0
	 */
	public const int DAY = 86400;

	/**
	 * How long a picture is kept after it was last shown, in days (spec: Options and jobs).
	 *
	 * @since 0.7.0
	 */
	public const int KEPT_DAYS = 30;

	/**
	 * The most the pictures' folder may hold, in bytes: 200 MB, about a thousand builds' three pictures (D-198).
	 *
	 * @since 0.7.0
	 */
	public const int MOST_BYTES = 200 * 1024 * 1024;

	/**
	 * What the pictures' test finds: pictures can be made, the host has no library, or the folder cannot be written.
	 * From 1.7.0, `PictureHealth::FAILED`: the last picture could not be drawn (S12-2, D-1351).
	 *
	 * @since 0.7.0
	 */
	public const string HEALTH_FINE       = 'pictures_fine';
	public const string HEALTH_NO_LIBRARY = 'pictures_no_library';
	public const string HEALTH_UNWRITABLE = 'pictures_unwritable';

	/**
	 * The cart's thumbnail.
	 *
	 * @since 0.7.0
	 */
	public const string CART = 'cart';

	/**
	 * A build link's share card, in Open Graph's proportions.
	 *
	 * @since 0.7.0
	 */
	public const string SHARE = 'share';

	/**
	 * The emails', as a JPEG, which every mail client shows.
	 *
	 * @since 0.7.0
	 */
	public const string EMAIL = 'email';

	/**
	 * Each use's canvas: pixels across, pixels down, and the type.
	 *
	 * @since 0.7.0
	 */
	public const array CANVASES = array(
		self::CART  => array( 480, 480, 'image/webp' ),
		self::SHARE => array( 1200, 630, 'image/webp' ),
		self::EMAIL => array( 600, 600, 'image/jpeg' ),
	);

	/**
	 * The most builds waiting for their pictures. A build's three took 0.46 s and 7 MB with GD in wp-env, so a full
	 * queue is about one of Action Scheduler's 30-second runs (D-197).
	 *
	 * @since 0.7.0
	 */
	public const int QUEUED_MOST = 50;

	/**
	 * The most of the queue a page's asks may take: a build link's page and the review's answer are asked by anyone,
	 * so they share these places, and an add to the cart, which a shopper makes, keeps the rest (the audit of
	 * milestone 7; D-205).
	 *
	 * @since 0.7.0
	 */
	public const int PAGE_MOST = 10;

	/**
	 * Who asks: an add to the cart, or a page.
	 *
	 * @since 0.7.0
	 */
	public const string FROM_CART = 'cart';
	public const string FROM_PAGE = 'page';

	/**
	 * The pictures wanted() has asked for in the life of this service, by name.
	 *
	 * @var list<string>
	 */
	private array $wanted = array();

	/**
	 * How each part is drawn in each use's picture: none on a copy an earlier release's container built.
	 *
	 * @var ComposedLayers|null
	 */
	private ?ComposedLayers $layers = null;

	/**
	 * Where the last picture that failed is kept, since 1.7.0, given by the container through `withLayers()`. Null
	 * only while a 1.6.0 container builds the service: then no failure is kept and Site Health says none, as 1.6.0
	 * (D-1352).
	 *
	 * @var PictureFailure|null
	 */
	private ?PictureFailure $failure = null;

	/**
	 * Constructor.
	 *
	 * @since 0.7.0
	 *
	 * @param Kits         $kits    The kits.
	 * @param BuildState   $states  Works a build out.
	 * @param LayerArtwork $artwork The parts' layer images.
	 * @param PictureFiles $files   The pictures' files.
	 * @param Queue        $queue   Where the job waits.
	 * @param Clock        $clock   The time.
	 * @param Logger       $logger  Where a picture that cannot be drawn is written, at most hourly for a kit.
	 */
	public function __construct(
		private Kits $kits,
		private BuildState $states,
		private LayerArtwork $artwork,
		private PictureFiles $files,
		private Queue $queue,
		private Clock $clock,
		private Logger $logger
	) {}

	/**
	 * The same service, asking another plugin how each part is drawn in each use's picture (D-309). Only 1.1.0's
	 * container calls it: a copy built by an earlier release's, in the request that replaces the files, keeps that
	 * release's constructor and draws every layer as it is (D-208).
	 *
	 * @since 1.1.0
	 *
	 * @param ComposedLayers      $layers  How each part is drawn in each use's picture.
	 * @param PictureFailure|null $failure @since 1.7.0. Where the last picture that failed is kept (D-1352).
	 */
	public function withLayers( ComposedLayers $layers, ?PictureFailure $failure = null ): self {
		$pictures          = clone $this;
		$pictures->layers  = $layers;
		$pictures->failure = $failure;
		return $pictures;
	}

	/**
	 * Ask for a build's pictures. Nothing is asked while the queue is full, or a page's share of it for a page's
	 * ask, or for a build that names no part.
	 *
	 * @since 0.7.0
	 *
	 * @param int                $kit   The kit product's ID.
	 * @param array<string, int> $picks The part's ID for each slot filled, in step order.
	 * @param string             $from  FROM_CART or FROM_PAGE.
	 * @return bool Whether it was asked for.
	 */
	public function ask( int $kit, array $picks, string $from = self::FROM_CART ): bool {
		$most = self::FROM_PAGE === $from ? self::PAGE_MOST : self::QUEUED_MOST;
		if ( $kit < 1 || array() === $picks || $this->queue->pending( self::JOB, $most ) >= $most ) {
			return false;
		}
		$this->queue->enqueueDistinct(
			self::JOB,
			array(
				'kit'   => $kit,
				'picks' => $picks,
			) 
		);
		return true;
	}

	/**
	 * A build's state answered: on a review that could go to the cart, where its link is offered to be shared, its
	 * picture is asked for, as a page asks, unless it is made. So the card's first unfurl is the picture, once the job
	 * has run (the audit of milestone 7).
	 *
	 * @since 0.7.0
	 *
	 * @param State $state The state answered.
	 */
	public function offered( State $state ): void {
		if ( State::REVIEW !== $state->step || ! $state->ready() || array() !== $state->refused ) {
			return;
		}
		$counted = $state->counted();
		$card    = $this->drawings( $state->id, $state->kit, $counted, array( self::SHARE => self::CANVASES[ self::SHARE ] ) )[ self::SHARE ] ?? null;
		if ( null === $card || null !== $this->files->url( $card->name() ) ) {
			// Nothing of the build is drawn, or its picture is made.
			return;
		}
		$picks = array();
		foreach ( $counted as $slot => $part ) {
			$picks[ $slot ] = $part->id;
		}
		$this->ask( $state->id, $picks, self::FROM_PAGE );
	}

	/**
	 * The job: draw a build's pictures, each use's once.
	 *
	 * @since 0.7.0
	 *
	 * @param int          $kit   The kit product's ID.
	 * @param array<mixed> $picks The part's ID for each slot filled, as the job was queued with them.
	 * @return int How many of its pictures are there now.
	 *
	 * @throws \CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney When the build cannot be priced in the
	 *                                                                         shop's currency settings.
	 */
	public function compose( int $kit, array $picks ): int {
		$compositions = $this->compositions( $kit, $picks );
		if ( array() !== $compositions && $this->full() ) {
			// The folder's cap holds before each job draws, not only once a day (the audit of milestone 7, D-205); the
			// folder is listed only when its count says it is at the cap, or no prune has counted it (S12-11, D-1777).
			$this->prune();
		}
		$there = 0;
		$last  = '';
		foreach ( $compositions as $composition ) {
			$failed = $this->files->draw( $composition );
			if ( null === $failed ) {
				++$there;
				continue;
			}
			$last = $failed;
			$this->logger->hourly(
				'picture_failed_' . $kit,
				Logger::WARNING,
				'A build\'s picture could not be drawn, so the deck\'s photo stands in for it. Site Health says whether the host can draw pictures.',
				array(
					'kit'    => $kit,
					'reason' => $failed,
				) 
			);
		}
		// Site Health reports the last failure until a job draws every picture it has (S12-2).
		if ( '' !== $last || $there > 0 ) {
			$this->failure?->failed( $last );
		}
		if ( $there > 0 ) {
			// The pruning starts with the first picture, and runs daily from then; deactivation unschedules it.
			$now = $this->clock->now()->getTimestamp();
			$this->queue->recurringUnique( $now + self::DAY, self::DAY, self::PRUNE );
		}
		return $there;
	}

	/**
	 * The address of a build's picture for one use, or null while it is not made, or where nothing of it is drawn.
	 * It reads the build's parts from the shop and lays them out, and runs no fit: a file of the name is there only
	 * where the job drew it, for a build that passed validation, with these parts' images in these places. So the
	 * cart, which asks for each of its builds on every view, pays for the parts it already reads and a file's check.
	 *
	 * @since 0.7.0
	 * @since 1.7.0 This release's pages ask `wanted()` (C-104).
	 * @api 1.6.0's classes call it (`tests/Fixtures/previous-release/members.json`), and a request that began on 1.6.0
	 *      still runs them (D-208, D-1445).
	 *
	 * @param int                $kit     The kit product's ID.
	 * @param array<string, int> $picks   The part's ID for each slot filled.
	 * @param string             $purpose One of CART, SHARE and EMAIL.
	 */
	public function url( int $kit, array $picks, string $purpose ): ?string {
		$composition = $this->composition( $kit, $picks, $purpose );
		return null === $composition ? null : $this->found( $composition );
	}

	/**
	 * A build's picture for one use, as a page that shows it on every view wants it: its address once made; until
	 * then null, and it is asked for, as a page asks, where this host can draw it. The build's parts are read once a
	 * call, and a picture is asked for once in the life of the service, a request, so a cart that shows a line in two
	 * places, or a Mini-Cart on every page, asks the queue once for it (the auditor's 1.1.0 minor 7).
	 *
	 * @since 1.1.0
	 *
	 * @param int                $kit     The kit product's ID.
	 * @param array<string, int> $picks   The part's ID for each slot filled.
	 * @param string             $purpose One of CART, SHARE and EMAIL.
	 */
	public function wanted( int $kit, array $picks, string $purpose ): ?string {
		$composition = $this->composition( $kit, $picks, $purpose );
		if ( null === $composition ) {
			return null;
		}
		$url  = $this->found( $composition );
		$name = $composition->name();
		if ( null === $url && ! in_array( $name, $this->wanted, true ) && null !== $this->files->library( $composition->canvas->type ) ) {
			$this->wanted[] = $name;
			$this->ask( $kit, $picks, self::FROM_PAGE );
		}
		return $url;
	}

	/**
	 * A composition's picture's address, marked as shown, or null while it is not made.
	 *
	 * @param Composition $composition The composition.
	 */
	private function found( Composition $composition ): ?string {
		$url = $this->files->url( $composition->name() );
		if ( null !== $url ) {
			$this->files->used( $composition->name(), $this->clock->now()->getTimestamp() );
		}
		return $url;
	}

	/**
	 * A preset's tile picture: the cart's square, once made; until then null, and it is asked for as a page asks
	 * (D-252): once a request, and not on a host that can draw nothing (D-212, S2-3). Kept for a 1.6.0 container
	 * (D-208); this release's tiles call wanted() (C-104).
	 *
	 * @since 1.0.0
	 * @since 1.7.0 Asked for through wanted().
	 * @api
	 *
	 * @param int                $kit   The kit product's ID.
	 * @param array<string, int> $picks The preset's picks.
	 */
	public function tile( int $kit, array $picks ): ?string {
		return $this->wanted( $kit, $picks, self::CART );
	}

	/**
	 * Whether a part may be shown as it is where a use's picture is not made: false where another plugin blurs it or
	 * leaves it out of that use's picture, so its own photo is no stand-in for it (#106; D-309).
	 *
	 * @since 1.1.0
	 *
	 * @param int    $kit     The kit product's ID.
	 * @param string $slot    The slot's key.
	 * @param int    $part    The part's ID.
	 * @param string $purpose One of CART, SHARE and EMAIL.
	 */
	public function shown( int $kit, string $slot, int $part, string $purpose ): bool {
		return ComposedLayers::AS_IS === $this->answer( $part, $slot, $kit, $purpose );
	}

	/**
	 * Whether a build's picture for this use can be drawn on this host: it has something to draw, and a library reads
	 * the layers and writes the canvas. A page whose picture cannot be is not waiting for one (the audit of the fixes; D-212).
	 *
	 * @since 0.7.0
	 *
	 * @param int                $kit     The kit product's ID.
	 * @param array<string, int> $picks   The part's ID for each slot filled.
	 * @param string             $purpose One of CART, SHARE and EMAIL.
	 */
	public function drawable( int $kit, array $picks, string $purpose ): bool {
		$composition = $this->composition( $kit, $picks, $purpose );
		return null !== $composition && null !== $this->files->library( $composition->canvas->type );
	}

	/**
	 * A build's composition for one use, or null when the kit, a slot or a part is gone, or nothing is drawn.
	 *
	 * @param int                $kit     The kit product's ID.
	 * @param array<string, int> $picks   The part's ID for each slot filled.
	 * @param string             $purpose One of CART, SHARE and EMAIL.
	 */
	private function composition( int $kit, array $picks, string $purpose ): ?Composition {
		$found = $this->kits->kit( $kit );
		if ( null === $found || array() === $picks || ! isset( self::CANVASES[ $purpose ] ) ) {
			return null;
		}
		$asked = SlotPicks::asked( $found->slots, $picks );
		if ( count( $asked ) !== count( $picks ) ) {
			return null;
		}
		$read  = $this->kits->picked( $asked );
		$parts = array();
		foreach ( $picks as $slot => $part ) {
			if ( ! isset( $read[ $slot ] ) ) {
				// A part the shop no longer sells: no picture of the build is found.
				return null;
			}
			$parts[ $slot ] = $read[ $slot ];
		}
		return $this->drawings( $kit, $found, $parts, array( $purpose => self::CANVASES[ $purpose ] ) )[ $purpose ] ?? null;
	}

	/**
	 * The daily job: delete the pictures not shown for KEPT_DAYS, then the oldest until the folder is under its cap.
	 *
	 * @since 0.7.0
	 *
	 * @return int How many files were deleted.
	 */
	public function prune(): int {
		return $this->files->prune( $this->clock->now()->getTimestamp() - self::KEPT_DAYS * self::DAY, self::MOST_BYTES );
	}

	/**
	 * Whether the folder is at its cap, by the count its files keep, or no prune has counted it yet; files that keep no
	 * count, as 1.6.0's, are listed before every job, as they were (D-1777).
	 */
	private function full(): bool {
		$counted = $this->counted();
		$bytes   = null === $counted ? null : $counted->bytes();
		return null === $bytes || $bytes >= self::MOST_BYTES;
	}

	/**
	 * The pictures' files as what counts the folder's bytes, where they do.
	 */
	private function counted(): ?PictureBytes {
		return $this->files instanceof PictureBytes ? $this->files : null;
	}

	/**
	 * Whether this host can make pictures, for Site Health: `PictureHealth`'s verdict on these files (C-103).
	 *
	 * @since 0.7.0
	 * @since 1.7.0 The verdict is `PictureHealth::of()`.
	 *
	 * @return array{status: string, code: string}
	 */
	public function health(): array {
		return PictureHealth::of( $this->files, $this->failure );
	}

	/**
	 * A build's drawings, by use: none for a build that does not pass validation, one with a pick that is not its
	 * slot's, or one with nothing to draw.
	 *
	 * @param int          $kit   The kit product's ID.
	 * @param array<mixed> $picks The part's ID for each slot filled.
	 * @return array<string, Composition>
	 *
	 * @throws \CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney When the build cannot be priced.
	 */
	private function compositions( int $kit, array $picks ): array {
		$found = $this->kits->kit( $kit );
		if ( null === $found ) {
			return array();
		}
		// Every slot it does not pick was left: a pick is read whatever the slots left say.
		$state = $this->states->of( $kit, $picks, null, State::REVIEW, null, $found->slots->keys() );
		if ( null === $state || ! $state->ready() || array() !== $state->refused ) {
			return array();
		}
		$counted = $state->counted();
		$ids     = array();
		foreach ( $counted as $slot => $part ) {
			$ids[ $slot ] = $part->id;
		}
		if ( $ids !== $picks ) {
			// The build counted is the picks alone (D-213), in step order; picks sent in another order, or for a part the
			// state holds otherwise, are no build this picture is named for.
			return array();
		}
		return $this->drawings( $kit, $state->kit, $counted, self::CANVASES );
	}

	/**
	 * A build's drawings on some canvases, leaving out an empty one.
	 *
	 * @param int                                    $id       The kit product's ID.
	 * @param Kit                                    $kit      The kit.
	 * @param array<string, Part>                    $parts    The build's parts, by slot in step order.
	 * @param array<string, array{int, int, string}> $canvases By use, as CANVASES.
	 * @return array<string, Composition>
	 */
	private function drawings( int $id, Kit $kit, array $parts, array $canvases ): array {
		$built = Picks::none();
		foreach ( $parts as $slot => $part ) {
			$built = $built->with( $slot, $part );
		}
		$layout = Layout::of( $built, $kit->picture );
		$art    = $this->artwork->of( $layout, $parts );
		$drawn  = array();
		foreach ( $canvases as $use => [ $width, $height, $type ] ) {
			// Each use's own answers: a part left out has no art in it, and one blurred is marked (D-309).
			$shown   = $art;
			$blurred = array();
			foreach ( $parts as $slot => $part ) {
				if ( ! isset( $art[ $part->id ] ) ) {
					continue;
				}
				$answer = $this->answer( $part->id, $slot, $id, $use );
				if ( ComposedLayers::LEFT_OUT === $answer ) {
					unset( $shown[ $part->id ] );
				} elseif ( ComposedLayers::BLURRED === $answer ) {
					$blurred[ $part->id ] = true;
				}
			}
			$composition = Composition::of( new Canvas( $width, $height, $type ), $layout, $shown, $blurred );
			if ( ! $composition->isEmpty() ) {
				$drawn[ $use ] = $composition;
			}
		}
		return $drawn;
	}

	/**
	 * How a part is drawn in a use's picture: AS_IS, BLURRED or LEFT_OUT, and AS_IS for any other answer. The one place
	 * the port's answer is read (the auditor's 1.1.0 minor 5).
	 *
	 * @param int    $part The part's ID.
	 * @param string $slot The slot's key.
	 * @param int    $kit  The kit product's ID.
	 * @param string $purpose The use.
	 */
	private function answer( int $part, string $slot, int $kit, string $purpose ): string {
		$answer = $this->layers?->answer( $part, $slot, $kit, $purpose );
		return ComposedLayers::BLURRED === $answer || ComposedLayers::LEFT_OUT === $answer ? $answer : ComposedLayers::AS_IS;
	}
}
