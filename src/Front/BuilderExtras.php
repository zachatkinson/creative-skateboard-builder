<?php
/**
 * The builder's view, with the parts the container gives the builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\AloneView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtDrawn;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtworkState;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ConfirmAsked;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicHeld;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GuideView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProofOnTop;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProofView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\TakeOverSaid;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\UploadLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use CreativeBranding\SkateboardBuilder\Words\TitleWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts of the builder's view the container gives the builder with its with-ers (D-208): Help me choose's builds,
 * the 3D view's scene, the shopper's own graphic and its proof, deck-alone mode, and the sentence that a build's graphic
 * is no longer kept. `Builder` decides the step and keeps its with-ers, which 1.12.0's container calls; this composes
 * what they gave it onto the view (the 1.13.0 whole read's F6-1, D-3968).
 *
 * @since 1.13.0
 */
final readonly class BuilderExtras {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param GuidedStart|null $guided  The guided start's recommendations, or none.
	 * @param SceneView|null   $scene   The 3D view's scene, or none.
	 * @param GraphicView|null $graphic The editor of a shopper's own graphic, or none.
	 * @param ProofView|null   $proof   The review's proof of it, or none.
	 */
	public function __construct( private ?GuidedStart $guided, private ?SceneView $scene, private ?GraphicView $graphic, private ?ProofView $proof ) {}

	/**
	 * The view with each part the builder was given.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed>         $view     The builder's view.
	 * @param State                        $state    The build's state, at the step shown.
	 * @param array<string, mixed>         $answer   The state's answer.
	 * @param BuildLink                    $link     The address shown.
	 * @param string                       $base     The builder page's address.
	 * @param int                          $choosing The deck the request asks the cards in place of, or 0 (#375).
	 * @param (Closure(string): bool)|null $alone Whether the cart holds a deck bought alone with a graphic, by its token
	 *                                            (from 1.14.0, #415); none says no takeover (SRV-86).
	 * @return array<string, mixed>
	 */
	public function onto( array $view, State $state, array $answer, BuildLink $link, string $base, int $choosing, ?Closure $alone = null ): array {
		if ( null !== $this->guided && $link->guide->asked && BuildStart::is( $state, $link ) && Shown::guide( $state->id, $state->kit->settings ) ) {
			$view['guide'] = GuideView::guide( $state, $answer, $link, $base, $this->guided->of( $state, $link->guide ) );
		}
		// The 3D view's scene, where the kit's 3D view is on (#139, D-470): null before a deck with a width, as HOOKS.md
		// and the schema promise (F47, D-586). A builder given no scene, by an earlier release's container, has none (D-208).
		if ( null !== $this->scene && $state->kit->settings->view3d ) {
			$view['scene'] = $this->scene->of( $state );
		}
		$view = $this->drawnGraphic( $view, $state, $link, $base, $choosing, $alone ?? static fn(): bool => false );
		// The proof of the shopper's own graphic (A3, D-2203); under the shop's floor it holds Add to cart, saying why (D-3300).
		if ( null !== $this->proof ) {
			$deck  = $link->at( SlotKey::DECK )->address( $base, $state->kit->slots );
			$proof = $this->proof->of( $state, LinkAdded::alone( $link ) );
			// From 1.16.0 the review's link back to the editor, and the box named where the add was refused for it (#442).
			$proof['change'] = true === $proof['shown'] ? $deck : '';
			$view['proof']   = $proof;
			$view            = ConfirmAsked::onto( GraphicHeld::onto( $view, $deck ), $link->address( $base, $state->kit->slots ) );
			// The graphic seen once at the review, in the proof: the board opens on its top (D-4273).
			$view = ProofOnTop::onto( $view, State::REVIEW === $state->step );
		}
		// Deck-alone mode, from the deck's page: the deck step alone, then the deck on its own or a complete (#374).
		return AloneView::onto( $view, $state, $answer, $link, $base );
	}

	/**
	 * The view with the sentence that the build's graphic is no longer kept, and a link to the deck step, the rail's
	 * own (D-2268), where there is one to say (D-2150).
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $view The builder's view.
	 * @param string               $gone What it says, or empty.
	 * @return array<string, mixed>
	 */
	public static function gone( array $view, string $gone ): array {
		if ( '' === $gone ) {
			return $view;
		}
		$deck            = Cast::map( array_column( Cast::items( $view['progress'] ?? null ), null, 'key' )[ SlotKey::DECK ] ?? null );
		$view['graphic'] = array(
			'gone'  => $gone,
			'again' => array(
				'url'  => Cast::str( $deck['url'] ?? null ),
				'text' => GraphicWords::again(),
			),
		) + Cast::map( $view['graphic'] ?? null );
		return $view;
	}

	/**
	 * The editor of the shopper's own graphic and what it draws, said and puts away on the deck step.
	 *
	 * @param array<string, mixed>  $view     The builder's view.
	 * @param State                 $state    The build's state, at the step shown.
	 * @param BuildLink             $link     The address shown.
	 * @param string                $base     The builder page's address.
	 * @param int                   $choosing The deck the request asks the cards in place of, or 0 (#375).
	 * @param Closure(string): bool $alone   Whether the cart holds a deck bought alone with a graphic, by its token.
	 * @return array<string, mixed>
	 */
	private function drawnGraphic( array $view, State $state, BuildLink $link, string $base, int $choosing, Closure $alone ): array {
		// The editor of the shopper's own graphic, on the deck step where the kit offers one (Module A, D-2154), and the
		// graphic placed, on the picture's deck and the 3D deck's underside on every step (D-2162).
		if ( null === $this->graphic ) {
			return $view;
		}
		$art             = $this->graphic->placed( $state );
		$editor          = $this->graphic->of( $state, Cast::str( $view['url'] ?? null ), $art );
		$view['graphic'] = $editor;
		$view            = ArtDrawn::onto( $view, $art, true === $editor['shown'] );
		// The review says a takeover of the deck bought alone once the add is done (#415, D-4077).
		$view         = TakeOverSaid::onto( $view, $state, $art, $alone );
		$view['step'] = UploadLink::onto( $this->graphic->marked( $state, Cast::map( $view['step'] ?? null ) ), $editor );
		// The deck step's artwork state: the picked deck a summary, the cards away (#375, D-3804).
		$view['step'] = ArtworkState::onto( $view['step'], $choosing, $link, static fn( BuildLink $to ): string => $to->address( $base, $state->kit->slots ) );
		// Where the picked deck's upload is, said after the build on the deck's pick (#295, D-2736, D-2743).
		$view['status'] = UploadLink::said( Cast::str( $view['status'] ?? null ), $editor, $link );
		// What the plain form was refused for is an error, said first in the title as the rail's are: without the
		// script the new page's title is what is announced (UX-5, D-2257).
		if ( '' !== $editor['said'] ) {
			$view['title'] = TitleWords::erred( Cast::str( $view['title'] ?? null ) );
		}
		return $view;
	}
}
