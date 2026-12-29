<?php
/**
 * A step's form: its cards, then None and the way back and on (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\PriceChange;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\StepField;
use CreativeBranding\SkateboardBuilder\Front\WidthHelp;
use CreativeBranding\SkateboardBuilder\Service\AllWidths;
use CreativeBranding\SkateboardBuilder\Service\RiserNeed;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StepStop;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\FindingWords;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Words\PriceWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A step's form: its cards, then None and the way back and on.
 *
 * @since 1.7.0
 */
final class StepView {

	/**
	 * The step: its form's fields, its options as cards, and where Back and Next go.
	 *
	 * @param State                                      $state   The build's state.
	 * @param array<string, mixed>                       $answer  The state's answer.
	 * @param BuildLink                                  $link    The address of what is shown.
	 * @param callable(BuildLink): string                $url     Makes an address.
	 * @param list<string>                               $steps   The slots that are steps.
	 * @param array<string, int>                         $counted The part the total counts in each slot.
	 * @param array<string, array<string, mixed>>        $lines   The total's lines, by slot.
	 * @param array<string, array<string, mixed>>        $about   The answer's steps, by slot.
	 * @param array<string, list<array<string, string>>> $swaps Each slot's smart swaps' controls (#135).
	 * @param string                                     $fit   From 1.13.0, what the request asked of "Help me pick a
	 *                                                          width", which the link shown leaves behind (#381).
	 * @return array<string, mixed>
	 */
	public static function step( State $state, array $answer, BuildLink $link, callable $url, array $steps, array $counted, array $lines, array $about, array $swaps = array(), string $fit = '' ): array {
		$slot                 = $state->step;
		$step                 = $about[ $slot ] ?? array();
		$shelf                = isset( $answer['shelf'] ) ? Cast::map( $answer['shelf'] ) : null;
		[ $options, $folded ] = self::cards( PartCard::for( $state, $answer, $counted, $about, $swaps ), $answer, $shelf );
		$found                = EmptySearch::found( $shelf ?? array(), $slot, $options );
		$width                = WidthQuestion::shown( $shelf ?? array() );
		// All widths asked is a width chosen, as one size is (#381, D-3800).
		$every = AllWidths::VALUE === $link->shelf->width;
		// Where the step has filters or Show more, the step the form is on, so that they keep the shopper on it and Next,
		// which names the next, leaves them behind (D-150).
		$filters = FiltersView::filters( $answer, $slot );
		$on      = null !== $shelf || $filters['shown'] || null !== ( $answer['more'] ?? null );
		$label   = self::label( $step, $slot );
		// The sizing chart opens only where asked, and closes to the step as it is (#420, D-4124).
		$shown = WidthChange::onto( ShelfView::shelf( $shelf ?? array(), $slot, $folded, $state->id, $state->kit->settings->guide, $label, $link->shelf->width, $url( $link->shelved( new ShelfQuery( AllWidths::VALUE ) ) ) . '#' . BuilderAnchors::SEARCH, false, HelpAsked::of( $fit, $state->kit->settings, WidthHelp::opened( $url( $link ) ), $url( $link->shelved( $link->shelf ) ) ) ), isset( $counted[ SlotKey::DECK ] ) );
		return ArtworkState::away(
			array(
				'slot'    => $slot,
				'legend'  => $label,
				'help'    => Cast::str( $step['help'] ?? null ),
				'hasHelp' => '' !== Cast::str( $step['help'] ?? null ),
			) + self::lead( $state, $counted, $every ? AllWidths::VALUE : $width ) + array(
				'name'   => LinkKeys::field( $slot ),
				'before' => FormFields::fields( BuildLink::PARAM, $link->picks, $link->none, $state->kit->slots->before( $slot ) ),
				'after'  => FormFields::fields( BuildLink::PARAM, $link->picks, $link->none, $state->kit->slots->after( $slot ) ),
				'tail'   => FormFields::tail( $link, $slot, $on, $width, $state->kit->slots->keys() ),
			) + ArtworkState::none() + array(
				// From 1.1.0: the deck step's cards are compact, two columns of them on a desktop (F14, #99).
				'compact'   => SlotKey::DECK === $slot,
				'options'   => $options,
				'hidden'    => HiddenParts::of( $answer, $step ),
				'filters'   => null === $shelf ? $filters : FiltersView::filters( array(), '' ),
				'more'      => null === $shelf ? ShowMore::more( $answer, count( $options ) ) : ShowMore::page( $shelf, count( $options ), $link ),
				'shelf'     => $shown,
				// The deck step asking its width lists nothing yet, and says nothing is missing; a search that lists nothing
				// says so itself, so the fit rule is not given as the reason (#83). Whether it is asking is the width
				// question's own answer, not worked out again here (FRT-408).
				'empty'     => array() === $options && true !== ( Cast::map( $shown['width'] ?? null )['asking'] ?? null ) && true !== $found['shown'],
				'emptyText' => StepWords::nothing( $link, SlotKey::DECK === $slot ? WidthQuestion::shown( $shelf ?? array(), 'text' ) : '' ),
				'found'     => $found,
				'leave'     => self::leave( $state, Cast::bool( $step['required'] ?? null ), $counted, Cast::map( $lines[ $slot ] ?? null ) ),
				// The words a pick's answer can bring to the cards, kept unseen from the press to the next (#228, D-2616), as
				// custom properties the lists hold once (D-2781).
				'room'      => array( 'style' => StepRoom::of( $options, Cast::str( $answer['dearest'] ?? null ), Cast::int( $answer['step_parts'] ?? null ) ) ),
			) + self::moves( $state, $link, $url, $steps, $about, isset( $counted[ $slot ] ) ) + array(
				'stepName' => StepField::name(),
			)
		);
	}

	/**
	 * The step's part of the document on the review, where there is no step: every field there, and nothing shown.
	 *
	 * @param int $kit The kit product's ID.
	 * @return array<string, mixed>
	 */
	public static function none( int $kit ): array {
		return array(
			'slot'    => '',
			'legend'  => '',
			'help'    => '',
			'hasHelp' => false,
			'lead'    => '',
			'hasLead' => false,
			'name'    => '',
			'before'  => array(),
			'after'   => array(),
			'tail'    => array(),
		) + ArtworkState::none() + array(
			'compact'   => false,
			'options'   => array(),
			'hidden'    => HiddenParts::of( array(), array() ),
			'filters'   => FiltersView::filters( array(), '' ),
			'more'      => ShowMore::none(),
			'shelf'     => WidthChange::none( ShelfView::shelf( array(), '', array(), $kit ) ),
			'empty'     => false,
			'emptyText' => '',
			'found'     => EmptySearch::found( array(), '', array() ),
			'leave'     => array(
				'shown'   => false,
				'onward'  => false,
				'id'      => '',
				'label'   => '',
				'checked' => false,
				'delta'   => '',
			),
			'room'      => array( 'style' => '' ),
			'back'      => array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			),
			'next'      => array(
				'value'   => '',
				'text'    => '',
				'ahead'   => array(
					'text'  => '',
					'value' => '',
				),
				'ready'   => true,
				'missing' => '',
			),
			'stepName'  => '',
		);
	}

	/**
	 * The step's cards: on a shelf of looks, each look's and the sold-out ones folded below; otherwise each option's.
	 *
	 * @param PartCard                  $card   The step's card maker.
	 * @param array<string, mixed>      $answer The state's answer.
	 * @param array<string, mixed>|null $shelf  The answer's shelf, or null.
	 * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
	 */
	private static function cards( PartCard $card, array $answer, ?array $shelf ): array {
		if ( null === $shelf ) {
			return array( array_map( static fn( mixed $option ): array => $card->of( Cast::map( $option ) ), Cast::items( $answer['options'] ?? null ) ), array() );
		}
		$looked = static function ( mixed $look ) use ( $card ): array {
			$look = Cast::map( $look );
			return $card->of( Cast::map( $look['part'] ?? null ), $look );
		};
		return array( array_map( $looked, Cast::items( $shelf['looks'] ?? null ) ), array_map( $looked, Cast::items( $shelf['sold_out'] ?? null ) ) );
	}

	/**
	 * The step's lead. The risers step says why it appeared: the wheels picked are over what the trucks clear (R3).
	 * Otherwise the deck step's, which a plugin words through `cbuild_kit_text`'s `step_lead` from 1.5.0 (options audit
	 * C3, D-597), shown until a width is chosen: then the width says it, and its line goes to the cards (#122).
	 *
	 * @param State              $state   The build's state.
	 * @param array<string, int> $counted The part the total counts in each slot.
	 * @param string             $width   The width the deck step's shelf lists, or empty.
	 * @return array{lead: string, hasLead: bool}
	 */
	private static function lead( State $state, array $counted, string $width ): array {
		$slot = $state->step;
		$lead = '';
		foreach ( SlotKey::RISERS === $slot ? $state->steps : array() as $held ) {
			foreach ( $held->counted()->findings ?? array() as $finding ) {
				$lead = '' === $lead ? FindingWords::riserLead( $finding ) : $lead;
			}
		}
		return array(
			'lead'    => '' !== $lead ? $lead : OwnerWords::text( __( 'Start with a width. Every later step offers only what fits the deck you choose.', 'creative-skateboard-builder' ), 'step_lead', $state->id, $slot ),
			'hasLead' => '' !== $lead || ( SlotKey::DECK === $slot && ! isset( $counted[ $slot ] ) && '' === $width ),
		);
	}

	/**
	 * None, where the step needs no pick: checked only where it is offered, since a hidden one would be the group's
	 * checked radio, and Safari tabs to that alone.
	 *
	 * @param State                $state    The build's state.
	 * @param bool                 $required Whether the step needs a pick.
	 * @param array<string, int>   $counted  The part the total counts in each slot.
	 * @param array<string, mixed> $line     The step's line of the total.
	 * @return array{shown: bool, onward: bool, id: string, label: string, checked: bool, delta: string}
	 */
	private static function leave( State $state, bool $required, array $counted, array $line ): array {
		$slot = $state->step;
		return array(
			'shown'   => ! $required,
			// Risers the wheels don't need are a step only while the build holds some: left out, the step goes, and the
			// answer moves the builder on to the next, as Next would (#228, D-2617).
			'onward'  => ! $required && SlotKey::RISERS === $slot && ! RiserNeed::of( $state ),
			'id'      => 'cbuild-' . $state->id . '-' . $slot . '-none',
			'label'   => SlotKey::RISERS === $slot ? __( 'No risers', 'creative-skateboard-builder' ) : __( 'None', 'creative-skateboard-builder' ),
			'checked' => ! $required && ! isset( $counted[ $slot ] ),
			'delta'   => PriceWords::delta( ( isset( $counted[ $slot ] ) ? PriceChange::Less : PriceChange::Included )->value, Cast::str( $line['amount'] ?? null ) ),
		);
	}

	/**
	 * Back, a link to the step before, and Next, the form's button to the step after.
	 *
	 * @param State                               $state  The build's state.
	 * @param BuildLink                           $link   The address of what is shown.
	 * @param callable(BuildLink): string         $url    Makes an address.
	 * @param list<string>                        $steps  The slots that are steps.
	 * @param array<string, array<string, mixed>> $about  The answer's steps, by slot.
	 * @param bool                                $picked Whether the step has a pick the total counts.
	 * @return array{back: array{shown: bool, url: string, text: string}, next: array{value: string, text: string, ahead: array{text: string, value: string}, ready: bool, missing: string}}
	 */
	private static function moves( State $state, BuildLink $link, callable $url, array $steps, array $about, bool $picked ): array {
		$slot  = $state->step;
		$step  = $about[ $slot ] ?? array();
		$place = array_flip( $steps )[ $slot ];
		$next  = $steps[ $place + 1 ] ?? State::REVIEW;
		$after = State::REVIEW === $next ? null : ( $steps[ $place + 2 ] ?? State::REVIEW );
		$back  = $place > 0 ? $steps[ $place - 1 ] : null;
		return array(
			'back' => self::backTo( $back, $link, $url, null === $back ? '' : self::label( $about[ $back ] ?? array(), $back ) ),
			'next' => array(
				'value'   => $next,
				'text'    => self::nextTo( self::named( $next, $about ) ),
				// The next step's own Next, its words and its step, which the store shows at this one's press, so its answer
				// renames nothing and a press goes where it says (#228, D-2615, D-2780). The review has none: it adds to the cart.
				'ahead'   => array(
					'text'  => null === $after ? '' : self::nextTo( self::named( $after, $about ) ),
					'value' => $after ?? '',
				),
				// Next goes on once the step has a pick, or where the step needs none: the rule the server stops a step
				// on, a required slot with nothing counted (#100). Until then the store dims it, and a press says this.
				'ready'   => ! StepStop::stops( Cast::bool( $step['required'] ?? null ), $picked ),
				'missing' => StepWords::missing( $slot, self::label( $step, $slot ) ),
			),
		);
	}

	/**
	 * Next, to a step by its name, such as "Next: Wheels", or to the review.
	 *
	 * @param string $name The step's name, such as Wheels, or Review.
	 */
	private static function nextTo( string $name ): string {
		/* translators: %s: the next step's name, such as Wheels. */
		return sprintf( __( 'Next: %s', 'creative-skateboard-builder' ), $name );
	}

	/**
	 * A step's name, as Next says it: its label, or Review.
	 *
	 * @param string                              $slot  The step's slot, or the review.
	 * @param array<string, array<string, mixed>> $about The answer's steps, by slot.
	 */
	private static function named( string $slot, array $about ): string {
		return StepName::of( $slot, static fn( string $key ): string => self::label( $about[ $key ] ?? array(), $key ) );
	}

	/**
	 * A step's label, as the answer gives it, or its slot's key where it gives none (FRT-409).
	 *
	 * @param array<string, mixed> $step The answer's step.
	 * @param string               $slot The step's slot.
	 */
	private static function label( array $step, string $slot ): string {
		return Cast::str( $step['label'] ?? $slot );
	}

	/**
	 * Back to a step: shown with its address and its words where there is a step to go back to.
	 *
	 * @param string|null                 $to    The step to go back to, or null for none.
	 * @param BuildLink                   $link  The address of what is shown.
	 * @param callable(BuildLink): string $url   Makes an address.
	 * @param string                      $label The step's label.
	 * @return array{shown: bool, url: string, text: string}
	 */
	public static function backTo( ?string $to, BuildLink $link, callable $url, string $label ): array {
		return array(
			'shown' => null !== $to,
			'url'   => null === $to ? '' : $url( $link->at( $to ) ),
			'text'  => null === $to ? '' : StepWords::back( $label ),
		);
	}
}
