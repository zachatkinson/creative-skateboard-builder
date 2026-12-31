<?php
/**
 * A request for a kit's builder, answered.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangesView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProofView;
use CreativeBranding\SkateboardBuilder\Port\CartArts;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\RiserNeed;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StateBearings;
use CreativeBranding\SkateboardBuilder\Service\StateStep;
use CreativeBranding\SkateboardBuilder\Service\StepShelf;
use CreativeBranding\SkateboardBuilder\Service\StepStop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one road from an address to what the builder shows (spec: The builder; Quality bar, DRY and SOLID). The page
 * that renders the builder and the state route that re-renders it both ask here with the same address, so a step
 * reached by a form with JavaScript off and the same step reached by the script cannot differ.
 *
 * It decides which step an address lands on, and nothing of fit or price:
 *
 * - **The step asked for,** or the first with nothing picked where the address names none.
 * - **Risers only when needed** (spec: A step, P2). A risers slot the kit does not require is a step only while the
 *   build asks for risers or holds some. Asked for when it is no step, it gives way to the step after it.
 * - **No step past a slot the kit requires and the build leaves empty.** Next, or a link to a later step, stays on
 *   that slot's step and says why, which the page shows as its error summary.
 *
 * @since 0.6.0
 */
final class Builder {

	/**
	 * A signed-in customer's width, from their saved builds (from 1.0.0).
	 *
	 * @var RememberedWidth|null
	 */
	private ?RememberedWidth $remembered = null;

	/**
	 * A saved build opened from My builds, checked against the shop (from 1.0.0).
	 *
	 * @var SavedBuilds|null
	 */
	private ?SavedBuilds $saved = null;

	/**
	 * The step's shelf, for the deck a new width moves the build to.
	 *
	 * @var StepShelf|null
	 */
	private ?StepShelf $shelf = null;

	/**
	 * The guided start's recommendations (from 1.3.0, #134).
	 *
	 * @var GuidedStart|null
	 */
	private ?GuidedStart $guided = null;

	/**
	 * The 3D view's scene of the build (from 1.4.0, #139).
	 *
	 * @var SceneView|null
	 */
	private ?SceneView $scene = null;

	/**
	 * The editor of a shopper's own graphic (from 1.9.0, Module A).
	 *
	 * @var GraphicView|null
	 */
	private ?GraphicView $graphic = null;

	/**
	 * The review's proof of a shopper's own graphic (from 1.10.0, A3).
	 *
	 * @var ProofView|null
	 */
	private ?ProofView $proof = null;

	/**
	 * The graphic each build in the shopper's cart carries, which the cart's Edit build puts back (from 1.13.0, #384).
	 *
	 * @var CartArts|null
	 */
	private ?CartArts $carts = null;

	/**
	 * Whether the cart holds a deck bought alone with a graphic, by its token, for the review's takeover words (from
	 * 1.14.0, #415).
	 *
	 * @var (Closure(string): bool)|null
	 */
	private ?Closure $alone = null;

	/**
	 * Constructor.
	 *
	 * @since 0.6.0
	 *
	 * @param BuildState  $builds Works a build's state out.
	 * @param StateAnswer $writer Writes it down.
	 * @param BuilderView $view   Says it as the template shows it.
	 */
	public function __construct( private BuildState $builds, private StateAnswer $writer, private BuilderView $view ) {}

	/**
	 * The same builder, which asks a signed-in customer's width of their saved builds and checks a saved build opened
	 * from My builds against the shop. Only this release's container calls it, so a builder an earlier release's
	 * container makes mid-update does neither (D-208).
	 *
	 * @since 1.0.0
	 *
	 * @param RememberedWidth|null $remembered A signed-in customer's width.
	 * @param SavedBuilds|null     $saved      The customers' saved builds.
	 */
	public function withSaved( ?RememberedWidth $remembered, ?SavedBuilds $saved ): self {
		$builder             = clone $this;
		$builder->remembered = $remembered;
		$builder->saved      = $saved;
		return $builder;
	}

	/**
	 * The builder with the step's shelf, which a new width asks for the picked deck's look in it (#81).
	 *
	 * @since 1.1.0
	 *
	 * @param StepShelf $shelf The step's shelf.
	 */
	public function withShelf( StepShelf $shelf ): self {
		$builder        = clone $this;
		$builder->shelf = $shelf;
		return $builder;
	}

	/**
	 * The builder with the guided start, which recommends builds from a shopper's answers at its start (#134). Only
	 * this release's container calls it, so a builder an earlier release's container makes mid-update asks the
	 * questions and shows no builds (D-208).
	 *
	 * @since 1.3.0
	 *
	 * @param GuidedStart $guided The guided start.
	 */
	public function withGuide( GuidedStart $guided ): self {
		$builder         = clone $this;
		$builder->guided = $guided;
		return $builder;
	}

	/**
	 * The builder with the 3D view's scene, which the view carries where the kit's 3D view is on (#139). Only this
	 * release's container calls it, so a builder an earlier release's container makes mid-update carries none (D-208).
	 *
	 * @since 1.4.0
	 *
	 * @param SceneView $scene The 3D view's scene.
	 */
	public function withScene( SceneView $scene ): self {
		$builder        = clone $this;
		$builder->scene = $scene;
		return $builder;
	}

	/**
	 * The builder with the editor of a shopper's own graphic, which the view carries on the deck step where the kit
	 * offers one (Module A). Only this release's container calls it (D-208).
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicView $graphic The editor's view.
	 */
	public function withGraphic( GraphicView $graphic ): self {
		$builder          = clone $this;
		$builder->graphic = $graphic;
		return $builder;
	}

	/**
	 * The builder with the review's proof of a shopper's own graphic, which the view carries at the review where one
	 * is placed (A3). Only this release's container calls it (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param ProofView $proof The proof's view.
	 */
	public function withProof( ProofView $proof ): self {
		$builder        = clone $this;
		$builder->proof = $proof;
		return $builder;
	}

	/**
	 * The builder with the graphic of each build in the shopper's cart, which the cart's Edit build puts back on the
	 * deck as the build opens (#384, D-3842). Only this release's container calls it (D-208).
	 *
	 * @since 1.13.0
	 *
	 * @param CartArts $carts The graphic each build in the cart carries.
	 */
	public function withCarts( CartArts $carts ): self {
		$builder        = clone $this;
		$builder->carts = $carts;
		return $builder;
	}

	/**
	 * The builder with what tells it the cart holds a deck bought alone with the build's graphic, which the review's
	 * words say the add takes over (#415, D-4077). Only this release's container calls it (D-208); a builder given none
	 * says no takeover, so no request without WooCommerce's cart reaches it (the 1.14.0 whole read's SRV-86).
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(string): bool $alone Whether the cart holds one, by the graphic's token (`Cart\AloneInCart::of()`).
	 */
	public function withAlone( Closure $alone ): self {
		$builder        = clone $this;
		$builder->alone = $alone;
		return $builder;
	}

	/**
	 * What the builder shows at an address, or null when the shop has no such kit.
	 *
	 * @since 0.6.0
	 *
	 * @param int       $kit  The kit product's ID. The caller has checked that a visitor may see it.
	 * @param BuildLink $link The address, as it was sent.
	 * @param string    $base The address of the page the builder is on, with no build in it.
	 * @return array{state: State, answer: array<string, mixed>, view: array<string, mixed>}|null
	 *
	 * @throws InvalidMoney When the build cannot be priced in the shop's currency settings.
	 */
	public function show( int $kit, BuildLink $link, string $base ): ?array {
		if ( '' !== $link->saved && null !== $this->saved ) {
			return $this->reopen( $kit, $link, $base, $this->saved );
		}
		// Choose a different deck is the request's own: the link shown is made again, and leaves it behind (#375). The
		// cards' form carries it, so a deck picked there keeps the cards in place; the summary is back at the next step.
		$choosing = LinkAdded::choose( $link );
		// So is "Help me pick a width": its answer is drawn, and the link shown leaves it behind (#381, D-3885).
		$fit   = LinkAdded::fit( $link );
		$gone  = $this->fromCart( $kit, $link );
		$link  = $this->remembering( $kit, $link );
		$state = $this->read( $kit, $link );
		if ( null === $state ) {
			return null;
		}
		// A variable deck's page opened the mode for its product with no width chosen: the width asked picks its deck at
		// it (the M25 walkthrough's W1, D-4247).
		$link  = AloneBoard::shelved( $state, $link, $this->shelf );
		$board = AloneBoard::picked( $state, $link, $this->shelf );
		if ( null !== $board ) {
			$link  = $board;
			$state = $this->read( $kit, $link );
			if ( null === $state ) {
				return null;
			}
		}
		$moved = $this->moved( $state, $link );
		if ( null !== $moved ) {
			// A new width moves the picked deck to its look in that width, or clears it where its look is not made in it
			// (D-4032), and what no longer fits is explained (#81).
			$link  = $link->pick( SlotKey::DECK, $moved['part'] )->after( $link->was ?? $link->picks );
			$state = $this->read( $kit, $link );
			if ( null === $state ) {
				return null;
			}
		}
		$steps              = self::asked( $state, $link );
		[ $step, $stopped ] = self::landing( $state, $link, $steps );
		$state              = $state->at( $step );
		$link               = self::shownAt( $state, $link, $step );
		$answer             = $this->writer->of( $state, $link );
		$view               = $this->view->of( $state, $answer, $link, $base, $steps, $stopped, $moved['said'] ?? '', $fit );
		// The view's parts the container gives this builder, each where its release's container gave it (D-208).
		$view = ( new BuilderExtras( $this->guided, $this->scene, $this->graphic, $this->proof ) )->onto( $view, $state, $answer, $link, $base, $choosing, $this->alone );
		// The variable deck deck-alone mode was opened for: its own widths asked (D-4247).
		$view = AloneBoard::onto( $view, $state, $link, $this->shelf );
		return array(
			'state'  => $state,
			'answer' => $answer,
			'view'   => BuilderExtras::gone( $view, $gone ),
		);
	}

	/**
	 * What the builder shows for a build opened from My builds: one that changed since it was saved says so before its
	 * review, with the closest parts in place (spec: A saved build that has changed, D-254). One that has not opens as
	 * it was, and one that is not the customer's, or not this kit's, opens as the address's picks alone.
	 *
	 * @param int         $kit   The kit product's ID.
	 * @param BuildLink   $link  The address, naming the saved build.
	 * @param string      $base  The address of the page the builder is on.
	 * @param SavedBuilds $saved The customer's saved builds.
	 * @return array{state: State, answer: array<string, mixed>, view: array<string, mixed>}|null
	 *
	 * @throws InvalidMoney When the build cannot be priced in the shop's currency settings.
	 */
	private function reopen( int $kit, BuildLink $link, string $base, SavedBuilds $saved ): ?array {
		$user     = get_current_user_id();
		$reopened = $saved->reopened( $user, $link->saved );
		$build    = null === $reopened ? $saved->find( $user, $link->saved ) : $reopened->build;
		$mine     = null !== $build && $kit === $build->kit;
		$reopened = $mine ? $reopened : null;
		// Its graphic back on the deck as it was saved, before the view is drawn, or a sentence where the shop no longer
		// keeps it (D-2150).
		$gone  = ! $mine || null === $this->graphic ? '' : $this->graphic->reopened( $kit, $build->art );
		$shown = null === $reopened
			? $this->show( $kit, new BuildLink( $link->picks, null, $link->step, $link->assembly ), $base )
			: $this->show( $kit, new BuildLink( $reopened->check->picks, null, State::REVIEW, $reopened->build->assembly ), $base );
		if ( null === $shown ) {
			return null;
		}
		$shown['view'] = BuilderExtras::gone( $shown['view'], $gone );
		if ( null === $reopened ) {
			return $shown;
		}
		$panel           = $this->writer->reopened( $reopened );
		$shown['view']   = ChangesView::reopened( $shown['view'], $panel, $shown['state'], $reopened->build->assembly );
		$shown['answer'] = $shown['answer'] + array( 'reopened' => $panel );
		return $shown;
	}

	/**
	 * Put the graphic of the cart's build that the cart's Edit build opens back on the kit's deck, before the view is
	 * drawn, as a saved build's reopen does (#384, D-3842): the graphic and its placement of that build, not the last
	 * one placed on the kit, or none for a build without one. What it says where the shop no longer keeps the graphic,
	 * or empty. Only Edit build's own link asks it, so a step's links after it keep what the shopper placed since.
	 *
	 * @param int       $kit  The kit product's ID.
	 * @param BuildLink $link The address.
	 */
	private function fromCart( int $kit, BuildLink $link ): string {
		$carts   = $this->carts;
		$graphic = $this->graphic;
		if ( ! LinkAdded::cart( $link ) || null === $carts || null === $graphic ) {
			return '';
		}
		$line = $carts->of( $kit, $link->replace );
		return null === $line ? '' : $graphic->reopened( $kit, $line['art'] );
	}

	/**
	 * The build's state for an address, read as `show()` reads it each time the address changes (the 1.15.0 audit's
	 * A-7), or null where the kit is not there.
	 *
	 * @param int       $kit  The kit product's ID.
	 * @param BuildLink $link The address.
	 */
	private function read( int $kit, BuildLink $link ): ?State {
		return $this->builds->of( $kit, $link->picks, $link->was, $link->step, $link->assembly, $link->none );
	}

	/**
	 * The address with the width a signed-in customer's last saved build brings, which skips the question, where it asks
	 * none and holds no deck: a width asked for, or the deck's, comes first (spec: The deck's width first, "Remembered").
	 *
	 * @param int       $kit  The kit product's ID.
	 * @param BuildLink $link The address.
	 */
	private function remembering( int $kit, BuildLink $link ): BuildLink {
		if ( null === $this->remembered || '' !== $link->shelf->width || isset( $link->picks[ SlotKey::DECK ] ) ) {
			return $link;
		}
		$width = $this->remembered->of( $kit );
		if ( '' === $width ) {
			return $link;
		}
		$shelf = $link->shelf;
		return $link->shelved( new ShelfQuery( $width, $shelf->chips, $shelf->query, $shelf->sort, $shelf->from, $shelf->shown, $shelf->ranked ) );
	}

	/**
	 * The build's steps, with the risers slot among them where a link asks for it, as Add risers at the review asks,
	 * though nothing needs it (spec: Risers, "Anyone can add them"). A step's form naming it gives way as before: its
	 * Next was made before the form's own pick of smaller wheels.
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address.
	 * @return list<string>
	 */
	private static function asked( State $state, BuildLink $link ): array {
		$steps = self::steps( $state );
		$slots = $state->kit->slots->keys();
		if ( $link->asked && SlotKey::RISERS === $link->step && ! in_array( SlotKey::RISERS, $steps, true ) && in_array( SlotKey::RISERS, $slots, true ) ) {
			return array_values( array_intersect( $slots, array_merge( $steps, array( SlotKey::RISERS ) ) ) );
		}
		return $steps;
	}

	/**
	 * The step the build lands on, and the problem that stopped it short of the one asked, if any. A slot that is no
	 * step now gives way to the first step after it, and the last to the review. An earlier required step left empty
	 * stops it there; risers the wheels just made a step stop it there too, so the shopper sees the riser the build
	 * now counts before going on (their form sends the pick, or No risers).
	 *
	 * @param State        $state The build's state.
	 * @param BuildLink    $link  The address.
	 * @param list<string> $steps The build's steps.
	 * @return array{0: string, 1: BuildProblem|null}
	 */
	private static function landing( State $state, BuildLink $link, array $steps ): array {
		$step = $state->step;
		if ( State::REVIEW !== $step && ! in_array( $step, $steps, true ) ) {
			$step = array_values( array_intersect( $state->kit->slots->after( $step ), $steps ) )[0] ?? State::REVIEW;
		}
		$unseen = RiserNeed::of( $state ) && ! isset( $link->picks[ SlotKey::RISERS ] ) && ! in_array( SlotKey::RISERS, $link->none, true );
		foreach ( $state->steps as $about ) {
			if ( $about->slot->key === $step ) {
				break;
			}
			if ( SlotKey::RISERS === $about->slot->key && $unseen ) {
				return array( SlotKey::RISERS, null );
			}
			if ( StepStop::stops( $about->slot->required, null !== $about->counted() ) && in_array( $about->slot->key, $steps, true ) ) {
				return array( $about->slot->key, new BuildProblem( Problem::SlotEmpty, $about->slot->key, null ) );
			}
		}
		return array( $step, null );
	}

	/**
	 * The address of what is shown: the step landed on, with the asked step's filters and shelf only where it is that
	 * step, and the picks before only while their change is being explained. The guided start's answers stay in the
	 * address of the start they were given at, and in no other (#134); a smart swap's Undo stays with the build it made
	 * until the next move (D-397).
	 *
	 * @param State     $state The build's state, at the step landed on.
	 * @param BuildLink $link  The address, as asked.
	 * @param string    $step  The step landed on.
	 */
	private static function shownAt( State $state, BuildLink $link, string $step ): BuildLink {
		$shown = $link->at( $step );
		if ( $step === $link->step ) {
			$shown = $shown->filtered( $link->brand, $link->size )->shelved( $link->shelf )->showing( $link->shown );
		}
		if ( null !== $state->changes && null !== $link->was ) {
			$shown = $shown->after( $link->was );
		}
		if ( BuildStart::is( $state, $shown ) ) {
			$shown = $shown->guided( $link->guide );
		}
		if ( null === $state->changes && array() !== $link->undo ) {
			$shown = $shown->undoing( $link->undo );
		}
		return $shown;
	}

	/**
	 * The deck a width asked for moves the build to, with what to say of it: the picked deck's look in that width, or no
	 * deck where its look is not made in it and the builder's form asked it, as Change on the width says (the M23
	 * walkthrough's W1, D-4032; #81). Null where nothing is picked, the deck is in that width already or has no width of
	 * its own, or an address with no picks before names it at a width it is not made in (D-301).
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address.
	 * @return array{part: int|null, said: string}|null
	 */
	private function moved( State $state, BuildLink $link ): ?array {
		$picked = null;
		foreach ( $state->steps as $step ) {
			if ( SlotKey::DECK === $step->slot->key ) {
				$picked = $step->picked;
			}
		}
		$width = $picked?->part->specs->measure( SpecKey::DeckWidth );
		// A size's name, never All widths or none (#381, D-3800).
		$asked = SizeName::read( $link->shelf->width );
		if ( null === $this->shelf || null === $picked || null === $width || null === $asked || SizeName::of( $width ) === $link->shelf->width ) {
			return null;
		}
		return NewWidth::of( $this->shelf->of( $state->at( SlotKey::DECK ), new ShelfQuery( $link->shelf->width, shown: Shelf::MOST ) ), $picked, $asked, null !== $link->was );
	}

	/**
	 * The slots that are steps, in step order: every slot but a risers slot the kit does not require, while the build
	 * holds no risers and its wheels need none (spec: A step, risers only when needed), and but bearings the wheels
	 * come with (spec: Bearings). Wheels that need risers keep
	 * the step with "No risers" chosen, so a shopper who left them out can still see why and change it.
	 *
	 * @since 0.6.0
	 *
	 * @param State $state The build's state.
	 * @return list<string>
	 */
	private static function steps( State $state ): array {
		$steps    = array();
		$needed   = RiserNeed::of( $state );
		$included = StateBearings::included( $state );
		foreach ( $state->steps as $step ) {
			if ( ( $needed || ! self::skipped( $step ) ) && ! ( $included && SlotKey::BEARINGS === $step->slot->key && null === $step->counted() ) ) {
				$steps[] = $step->slot->key;
			}
		}
		return $steps;
	}

	/**
	 * Whether a slot is no step for this build.
	 *
	 * @param StateStep $step The slot, as the state holds it.
	 */
	private static function skipped( StateStep $step ): bool {
		return SlotKey::RISERS === $step->slot->key && ! $step->slot->required && null === $step->counted();
	}
}
