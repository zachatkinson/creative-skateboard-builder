<?php
/**
 * Places a shopper's graphic on a kit's deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFloor;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\PictureSettings;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Scene;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor's one service (spec: The editor (A2), The server decides). A placement is taken only for the shopper's own
 * graphic (staff, who may see any, place only theirs: D-3900), on a deck of the kit's deck step that takes one, in a kit whose switch is on; it is kept on the
 * deck, measured there and kept with the visit. Each read checks it all again, on the deck picked then, so a new width
 * keeps the graphic's middle and scale and checks its resolution and safe area again.
 *
 * @since 1.9.0
 */
final class ArtPlacing {

	/**
	 * The shop's printing settings, from 1.10.0, or none (D-2511).
	 *
	 * @var PrintTerms|null
	 */
	private ?PrintTerms $printing = null;

	/**
	 * From 1.10.0, what deletes a graphic Remove graphic takes off where nothing else holds it, or none (#300).
	 *
	 * @var RemovedGraphics|null
	 */
	private ?RemovedGraphics $removed = null;

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param BuildState       $states Works out a kit's build, which says whether the deck is one of its deck step's.
	 * @param PlaceableGraphic $mine The shopper's own graphic alone, all they may place: staff read any graphic, but
	 *                               place none but their own (from 1.13.0, SEC-3, D-3900).
	 * @param GraphicDecks     $decks  Whether the kit offers a graphic and the deck takes one.
	 * @param PlacedArts       $placed Where each is placed, with the visit.
	 */
	public function __construct( private BuildState $states, private PlaceableGraphic $mine, private GraphicDecks $decks, private PlacedArts $placed ) {}

	/**
	 * The same, measuring each deck with the shop's bleed, whose guides the editor and the proof draw and whose edge
	 * a placement reaches, as the print file has it (D-2511); without, 1/8 in. Called only from the container's
	 * additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param PrintTerms $printing The shop's printing settings.
	 */
	public function withPrinting( PrintTerms $printing ): self {
		$placing           = clone $this;
		$placing->printing = $printing;
		return $placing;
	}

	/**
	 * Place a graphic on a kit's deck, by the numbers the editor sent or by a framing, and keep it. Null where the
	 * graphic is not the shopper's, or the deck takes none there. From 1.10.0 a graphic placed where another was lets
	 * go of that one, as Remove graphic does (D-2833); a placing an earlier container builds keeps it uploaded.
	 *
	 * @since 1.9.0
	 *
	 * @param int             $kit   The kit product's ID.
	 * @param int             $deck  The deck's part ID.
	 * @param string          $token The graphic's token.
	 * @param Placement|Frame $how   Where, or how to frame it.
	 * @param Placement|null  $from  Where a framing starts from, as the editor shows it; null for where it was kept
	 *                               (#423, D-4229).
	 */
	public function place( int $kit, int $deck, string $token, Placement|Frame $how, ?Placement $from = null ): ?PlacedGraphic {
		$graphic = $this->mine->of( $token );
		$size    = null === $graphic ? null : $this->deckOf( $kit, $deck );
		if ( null === $graphic || null === $size ) {
			return null;
		}
		$art    = new ArtSize( $graphic->width, $graphic->height );
		$kept   = $this->placed->of( $kit );
		$was    = $from ?? ( null !== $kept && $kept['token'] === $token ? Placement::read( $kept['at'] ) : null );
		$sent   = $how instanceof Frame ? $how->placed( $size, $art, $was ) : $how;
		$placed = PlacedArt::check( $size, $art, $sent, $this->floor() );
		$this->placed->keep( $kit, $token, $placed->placement->written() );
		if ( null !== $kept && $kept['token'] !== $token ) {
			// "Use another image": the one it replaces is let go as Remove graphic lets one go, deleted where no saved
			// build, line of the cart or order holds it (the release audit's SEC-7, D-2833).
			$this->removed?->letGo( $kept['token'] );
		}
		return new PlacedGraphic( $kit, $deck, $graphic, $size, $placed );
	}

	/**
	 * Whether a kit that offers a graphic names a deck that can't take one: not of its deck step, sold out, no longer
	 * taking one, or a build the shop can't price. The plain form asks before it keeps the file, so such an upload is
	 * neither stored nor counted (ALL-C-1, D-2391). False where the kit offers none, which the upload refuses itself.
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit  The kit product's ID.
	 * @param int $deck The deck's part ID.
	 */
	public function refusesDeck( int $kit, int $deck ): bool {
		return $this->decks->offered( $kit ) && null === $this->deckOf( $kit, $deck );
	}

	/**
	 * The deck a build counts that may take a graphic, where the kit offers one; null otherwise.
	 *
	 * @since 1.9.0
	 *
	 * @param State $state The build's state.
	 */
	public function deckOn( State $state ): ?int {
		$part = $state->counted()[ SlotKey::DECK ] ?? null;
		return null !== $part && $this->takes( $state->id, $part->id ) ? $part->id : null;
	}

	/**
	 * Which of a step's decks take the shopper's graphic in this kit: the kit asked once, and the decks read once each,
	 * not each card in turn, where the 1.9.0 audit's D-16 asked each card (D-2267, D-2451). None where the kit offers
	 * no graphic.
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit   The kit's ID.
	 * @param int ...$decks The decks' part IDs.
	 * @return list<int>
	 */
	public function taking( int $kit, int ...$decks ): array {
		return array() !== $decks && $this->decks->offered( $kit ) ? $this->decks->taking( ...$decks ) : array();
	}

	/**
	 * Whether the shopper's graphic is kept for a kit that offers one while the deck the build counts takes none: the
	 * graphic goes back on as a deck that takes one is picked (the 1.9.0 audit's D-6, D-2267).
	 *
	 * @since 1.9.0
	 *
	 * @param State $state The build's state.
	 */
	public function waiting( State $state ): bool {
		$kept = $this->placed->of( $state->id );
		$part = $state->counted()[ SlotKey::DECK ] ?? null;
		return null !== $kept && null !== $part && $this->decks->offered( $state->id ) && ! $this->decks->takes( $part->id ) && null !== $this->mine->of( $kept['token'] );
	}

	/**
	 * The graphic placed on a build's deck, checked again on the deck it counts now, or null where none is placed, the
	 * graphic is gone or not the shopper's, or the deck takes none. A new width keeps the graphic's middle and the width
	 * it prints at, so its resolution, and checks them again on the new deck (spec: A new width).
	 *
	 * @since 1.9.0
	 *
	 * @param State $state The build's state.
	 */
	public function placedOn( State $state ): ?PlacedGraphic {
		$kept = $this->placed->of( $state->id );
		$deck = null === $kept ? null : $this->deckOn( $state );
		$part = $state->counted()[ SlotKey::DECK ] ?? null;
		if ( null === $kept || null === $deck || null === $part ) {
			return null;
		}
		$graphic = $this->mine->of( $kept['token'] );
		$size    = null === $graphic ? null : $this->sizeOf( $part, $state->kit->picture );
		if ( null === $graphic || null === $size ) {
			return null;
		}
		$art = new ArtSize( $graphic->width, $graphic->height );
		return new PlacedGraphic( $state->id, $deck, $graphic, $size, PlacedArt::check( $size, $art, Placement::read( $kept['at'] ) ?? Frame::Fit->placed( $size, $art, null ), $this->floor() ) );
	}

	/**
	 * Whether the build being added holds a graphic on its deck, which holds it out of the cart until the shop can take
	 * orders for one (spec: Module A, A3). Only what the editor would show holds it: a graphic still there and the
	 * shopper's, on the deck the build counts, which takes one, in a kit that offers one. A switch to a deck that takes
	 * none, a graphic the retention deleted or another upload replaced, or a sign-in that makes the shopper another
	 * owner, holds nothing, as the editor then shows no graphic to remove (audit #3, D-2221).
	 *
	 * @since 1.9.0
	 * @api Nothing of this release calls it: `GraphicCheckout::placed()` works the build out once and answers what is
	 *      placed, where this answered only whether (PERF-5, D-3054). 1.9.0's `Cart\GraphicCartHooks` called it, and
	 *      1.15.0's container still lists it (`tests/Fixtures/previous-release/services.json`, PreviousContainerTest),
	 *      so a request that began on 1.15.0 may run it (D-208). It goes in 1.17.0 if 1.16.0's list no longer names it
	 *      (D-3686).
	 *
	 * @deprecated 1.10.0 Use `GraphicCheckout::placed()`.
	 *
	 * @param int          $kit   The kit product's ID.
	 * @param array<mixed> $picks The build's picks: slot key to part ID.
	 */
	public function holds( int $kit, array $picks ): bool {
		if ( null === $this->placed->of( $kit ) ) {
			return false;
		}
		try {
			// A form's IDs are text, each read as the cart reads it (`PostId`); what is no ID is no pick.
			$state = $this->states->of( $kit, array_map( PostId::of( ... ), $picks ) );
		} catch ( InvalidMoney ) {
			// The build's own check refuses a build that can't be priced, in its own words.
			return false;
		}
		return null !== $state && null !== $this->placedOn( $state );
	}

	/**
	 * The graphic the editor shows on a build's deck, as a saved build keeps it, or null where it shows none (Zach's
	 * answer to the spec review's S6, D-2150).
	 *
	 * @since 1.9.0
	 *
	 * @param State $state The build's state.
	 */
	public function saved( State $state ): ?SavedArt {
		$placed = $this->placedOn( $state );
		return null === $placed ? null : new SavedArt( $placed->graphic->token, $placed->placed->placement->written() );
	}

	/**
	 * Put a saved build's graphic back on its kit's deck as the build opens, so the editor shows it as it was saved; a
	 * build saved with none opens with none. True where the build was saved with a graphic the shopper no longer has:
	 * the retention deleted it, or another upload replaced it, and the build opens without it and says so (D-2150).
	 *
	 * @since 1.9.0
	 *
	 * @param int           $kit The kit product's ID.
	 * @param SavedArt|null $art The graphic the build was saved with, or none.
	 */
	public function reopen( int $kit, ?SavedArt $art ): bool {
		$gone = null !== $art && null === $this->mine->of( $art->token );
		if ( null === $art || $gone ) {
			$this->placed->forget( $kit );
			return $gone;
		}
		$this->placed->keep( $kit, $art->token, $art->at );
		return false;
	}

	/**
	 * The same placing, Remove graphic deleting an upload nothing else holds (#300, D-2737). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param RemovedGraphics $removed Deletes the graphic taken off.
	 */
	public function withRemoved( RemovedGraphics $removed ): self {
		$placing          = clone $this;
		$placing->removed = $removed;
		return $placing;
	}

	/**
	 * Take the graphic off a kit's deck. From 1.10.0 it is deleted too where no saved build, line of the cart or order
	 * holds it (#300, D-2737); a placing an earlier container builds keeps it uploaded, as 1.9.0 did.
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function remove( int $kit ): void {
		$token = $this->placed->of( $kit )['token'] ?? '';
		$this->placed->forget( $kit );
		if ( '' !== $token ) {
			$this->removed?->letGo( $token );
		}
	}

	/**
	 * Reads the one deck a placement names, since 1.10.0's audit, given by the container through `withOffered()`.
	 * Without it the deck is found by working the whole build out, as 1.9.0 did.
	 *
	 * @var OfferedDeck|null
	 */
	private ?OfferedDeck $offered = null;

	/**
	 * This placing, reading the one deck a placement names and not every slot's parts (the release audit's PERF-4,
	 * D-3055).
	 *
	 * @since 1.10.0
	 *
	 * @param OfferedDeck $offered Reads a deck as the kit's deck step offers it.
	 */
	public function withOffered( OfferedDeck $offered ): self {
		$placing          = clone $this;
		$placing->offered = $offered;
		return $placing;
	}

	/**
	 * Whether the kit offers the shopper's graphic and the deck takes one: the rule `deckOn()` and `deckOf()` ask, and
	 * `ArtRequired::asked()` asks of the same port for its own question (the whole service read's W1-1).
	 *
	 * @param int $kit  The kit product's ID.
	 * @param int $deck The deck's part ID.
	 */
	private function takes( int $kit, int $deck ): bool {
		return $this->decks->offered( $kit ) && $this->decks->takes( $deck );
	}

	/**
	 * The deck's sizes, where the kit offers a graphic and the part is one its deck step takes that takes one; null
	 * otherwise, and where the build cannot be priced. The one deck is read where the container gave `OfferedDeck`.
	 *
	 * @param int $kit  The kit product's ID.
	 * @param int $deck The deck's part ID.
	 */
	private function deckOf( int $kit, int $deck ): ?DeckSize {
		if ( ! $this->takes( $kit, $deck ) ) {
			return null;
		}
		if ( null !== $this->offered ) {
			$found = $this->offered->of( $kit, $deck );
			return null === $found ? null : $this->sizeOf( $found[0], $found[1]->picture );
		}
		try {
			$state = $this->states->of( $kit, array( SlotKey::DECK => $deck ) );
		} catch ( InvalidMoney ) {
			return null;
		}
		$part = $state?->counted()[ SlotKey::DECK ] ?? null;
		return null === $state || null === $part || $part->id !== $deck ? null : $this->sizeOf( $part, $state->kit->picture );
	}

	/**
	 * The fewest dots an inch the shop takes, its `graphic_least_dpi` from 1.11.0 (#323, D-3182); without its printing
	 * settings, the default.
	 */
	private function floor(): int {
		return null === $this->printing ? PrintBand::SOFT : PrintFloor::of( $this->printing->settings() );
	}

	/**
	 * A deck's sizes, as the 3D view measures them, with the shop's bleed (D-2511), or null where it has no width to
	 * measure.
	 *
	 * @param Part            $deck     The deck.
	 * @param PictureSettings $settings The kit's picture settings.
	 */
	private function sizeOf( Part $deck, PictureSettings $settings ): ?DeckSize {
		$scene = Scene::of( Picks::none()->with( SlotKey::DECK, $deck ), $settings );
		return null === $scene ? null : DeckSize::ofScene( $scene->deck, $this->printing?->settings()->bleedMicrometres() ?? DeckSize::BLEED );
	}
}
