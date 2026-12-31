<?php
/**
 * Deck-alone mode on the deck step: the step alone, and the choice once a graphic is placed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\LeastRest;
use CreativeBranding\SkateboardBuilder\Front\AloneBoard;
use CreativeBranding\SkateboardBuilder\Front\AloneMode;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #374 (D-3812 to D-3815): the deck's page opens the kit's deck step in deck-alone mode. While the step shows a deck
 * that takes the shopper's graphic, in a kit that offers one, the rail stops at the deck and neither Next goes on; in
 * the cards (Choose a different deck) the step's submit brings the picked deck's artwork back. Once a graphic is placed
 * on the deck, `alone` is the panel under the editor: the deck's proof (the review's, `ProofView`), its name and price,
 * Add this deck to cart, a plain form to the deck's page with exactly the fields the server reads, and Build a complete
 * with it, a link to the next step out of the mode, with the parts' "from" price. The server judges the add.
 *
 * Every key is set on every render: the server merges a view into the last within a request (#375).
 *
 * @since 1.13.0
 */
final class AloneView {

	/**
	 * The view with deck-alone mode drawn: where the mode is off or the step is not its, `alone` empty and nothing else
	 * changed but the step's form, which keeps the mode.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $view   The builder's view, with its editor and proof.
	 * @param State                $state  The build's state, at the step shown.
	 * @param array<string, mixed> $answer The state's answer.
	 * @param BuildLink            $link   The address shown.
	 * @param string               $base   The builder page's address.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, State $state, array $answer, BuildLink $link, string $base ): array {
		$alone = LinkAdded::alone( $link );
		if ( $alone && State::REVIEW !== $state->step ) {
			$step = Cast::map( $view['step'] ?? null );
			// Every link the page makes keeps the mode: the step's form too (D-3812).
			$step['tail'] = array_merge(
				Cast::items( $step['tail'] ?? null ),
				array( FormFields::pair( LinkKeys::field( AloneMode::KEY ), '1' ) )
			);
			$view['step'] = SlotKey::DECK === $state->step ? self::ownPrices( $step ) : $step;
		}
		// The product's own width asked, before its deck is picked, is the mode's too (D-4247).
		$on = $alone && SlotKey::DECK === $state->step && ( true === ( Cast::map( $view['graphic'] ?? null )['shown'] ?? null ) || AloneBoard::asking( $state, $link ) );
		if ( ! $on ) {
			$view['alone'] = self::none( false );
			return $view;
		}
		// The deck bought alone, at its own price: the build's total holds the kit's assembly (W2, D-4033).
		$view          = AloneTotal::onto( self::stepAlone( $view ), $answer, $link );
		$artwork       = true === ( Cast::map( $view['step'] ?? null )['artwork'] ?? null );
		$shown         = $artwork && true === ( Cast::map( $view['proof'] ?? null )['shown'] ?? null );
		$view['alone'] = $shown ? AloneChoice::of( $state, $answer, $link, $base ) : self::none( true, $artwork && self::open( $view ) );
		return $view;
	}

	/**
	 * The deck step's cards in the mode, each at its own price alone: no change against the pick, which is the
	 * complete's, less the build discount, and no Included, a complete's word, beside a deck bought alone (#401, D-4076).
	 *
	 * @param array<string, mixed> $step The step's view.
	 * @return array<string, mixed>
	 */
	private static function ownPrices( array $step ): array {
		$own             = static fn( mixed $card ): array => array(
			'delta'    => '',
			'hasDelta' => false,
		) + Cast::map( $card );
		$step['options'] = array_map( $own, Cast::items( $step['options'] ?? null ) );
		if ( isset( $step['shelf'] ) ) {
			$shelf                       = Cast::map( $step['shelf'] );
			$sold                        = Cast::map( $shelf['soldOut'] ?? null );
			$shelf['soldOut']            = $sold;
			$shelf['soldOut']['options'] = array_map( $own, Cast::items( $sold['options'] ?? null ) );
			$step['shelf']               = $shelf;
		}
		return $step;
	}

	/**
	 * Whether the upload takes the page's autofocus (#373, D-3890): the editor's upload offered and no graphic on the
	 * deck yet, so the deck page's Add artwork to this board lands on it, in view and focused.
	 *
	 * @param array<string, mixed> $view The builder's view, with its editor.
	 */
	private static function open( array $view ): bool {
		return EditorOpen::of( Cast::map( $view['graphic'] ?? null ) );
	}

	/**
	 * The deck step alone: the rail at the deck, and no Next to the next step. In the cards the Next that shows, the
	 * bar's (the step's own gives way to it at every width), sends the cards' ask empty, so it brings the picked deck's
	 * artwork back (D-3813).
	 *
	 * @param array<string, mixed> $view The builder's view.
	 * @return array<string, mixed>
	 */
	private static function stepAlone( array $view ): array {
		$view['progress'] = array_values( array_filter( Cast::items( $view['progress'] ?? null ), static fn( mixed $place ): bool => SlotKey::DECK === ( Cast::map( $place )['key'] ?? null ) ) );
		$step             = Cast::map( $view['step'] ?? null );
		$bar              = Cast::map( $view['bar'] ?? null );
		$back             = Cast::map( $bar['back'] ?? null );
		$back['ahead']    = array(
			'url'   => '',
			'label' => '',
		);
		$bar['back']      = $back;
		$cards            = true !== ( $step['artwork'] ?? null );
		$next             = array(
			'value' => '',
			'text'  => ArtRequiredWords::button(),
			'ahead' => array(
				'text'  => '',
				'value' => '',
			),
		);
		// PHP keeps a name's last value, and the Next comes after the form's own ask: the step shows the deck's artwork,
		// every pick and the mode kept. A pick with the script sends the same name, so it does too.
		$step['stepName'] = LinkKeys::field( ArtworkState::KEY );
		$step['next']     = $next + Cast::map( $step['next'] ?? null );
		$bar['next']      = array(
			'onStep'   => $cards,
			'onReview' => false,
			'name'     => $step['stepName'],
		) + $next + Cast::map( $bar['next'] ?? null );
		$view['step']     = $step;
		$view['bar']      = $bar;
		return $view;
	}

	/**
	 * Build a complete with it: the deck picked, the step after it, out of the mode; the assembly and who the board is
	 * for kept. The art is kept by kit on the server, so the complete's deck step has it.
	 *
	 * @since 1.13.0
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address shown.
	 * @param int       $deck  The deck's ID.
	 */
	public static function complete( State $state, BuildLink $link, int $deck ): BuildLink {
		$next = $state->kit->slots->after( SlotKey::DECK )[0] ?? State::REVIEW;
		return new BuildLink( array( SlotKey::DECK => $deck ), null, $next, $link->assembly );
	}

	/**
	 * The least the other parts of a complete cost together: each slot the kit requires but the deck, at its cheapest
	 * part in stock that fits the deck, as the build would charge it (D-3815), priced by the domain (D-3967). Null where
	 * one has none.
	 *
	 * @since 1.13.0
	 *
	 * @param State $state The build's state, with the deck picked.
	 */
	public static function from( State $state ): ?int {
		$slots = array();
		foreach ( $state->steps as $step ) {
			if ( SlotKey::DECK !== $step->slot->key && $step->slot->required ) {
				$slots[] = $step->options;
			}
		}
		return LeastRest::of( $slots, $state->discount );
	}

	/**
	 * The panel with nothing to show.
	 *
	 * @since 1.13.0
	 *
	 * @param bool $on     Whether the mode is on the step.
	 * @param bool $upload Whether the upload takes the page's autofocus.
	 * @return array<string, mixed>
	 */
	public static function none( bool $on, bool $upload = false ): array {
		return array(
			'on'       => $on,
			'shown'    => false,
			'upload'   => $upload,
			'action'   => '',
			'fields'   => array(),
			'name'     => '',
			'price'    => '',
			'add'      => '',
			'complete' => array(
				'url'  => '',
				'text' => '',
				'from' => '',
			),
		);
	}
}
