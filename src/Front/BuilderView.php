<?php
/**
 * What the builder's template shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BarView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardPicture;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangesView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PartClasses;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PresetsView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ReviewView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShelfView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepWords;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns a build's answer into the document the builder's one template is bound to (spec: The builder; Rules,
 * Markup): every sentence written out, every address made, and every yes or no the template shows or hides by.
 * The server renders the template from it, and the script, given the same document by the state route, renders the
 * same template again. So the template holds no rule, and the script holds no word and builds no address.
 *
 * It decides nothing of fit, price or which step a build is on. It reads the answer and words it.
 *
 * The document is the builder's own: the template and the script are its only readers, and its fields may change in
 * any release. What other code may rely on is the rest of the state route's answer.
 *
 * @since 0.6.0
 */
final class BuilderView {









	/**
	 * The step's form's ID, by which the phone bar's button sends it. A page holds one builder.
	 *
	 * @since 0.6.0
	 */
	public const string STEP_FORM = 'cbuild-step-form';

	/**
	 * The review's form's ID, as the step's.
	 *
	 * @since 0.6.0
	 */
	public const string REVIEW_FORM = 'cbuild-review-form';

	/**
	 * The guide's questions and the builds it recommends, as `PresetsView::guide()` gives them.
	 *
	 * @since 1.3.0
	 * @api The previous release's container builds this class during an update and keeps its public methods
	 *      (PreviousContainerTest, D-208); the builder itself calls PresetsView (D-1142).
	 *
	 * @param State                     $state       The build's state.
	 * @param array<string, mixed>      $answer      The state's answer, for the shop's currency.
	 * @param BuildLink                 $link        The address.
	 * @param string                    $base        The address of the page the builder is on, with no build in it.
	 * @param array<string, mixed>|null $recommended What `GuidedStart` recommends from the answers, or null.
	 * @return array<string, mixed>
	 */
	public static function guide( State $state, array $answer, BuildLink $link, string $base, ?array $recommended ): array {
		return PresetsView::guide( $state, $answer, $link, $base, $recommended );
	}

	/**
	 * Whether the builder is at its start, as `PresetsView::atStart()` says.
	 *
	 * @since 1.3.0
	 * @api The previous release's container keeps this public method (PreviousContainerTest, D-208; D-1142).
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address.
	 */
	public static function atStart( State $state, BuildLink $link ): bool {
		return PresetsView::atStart( $state, $link );
	}

	/**
	 * The document.
	 *
	 * @since 0.6.0
	 *
	 * @param State                $state   The build's state, on the step shown: one of `$steps`, or the review.
	 * @param array<string, mixed> $answer  The state's answer.
	 * @param BuildLink            $link    The address of what is shown.
	 * @param string               $base    The address of the page the builder is on, with no build in it.
	 * @param list<string>         $steps   The slots that are steps, in step order.
	 * @param BuildProblem|null    $stopped What kept the shopper from the step asked for, if anything did.
	 * @param string               $moved   What the build moved to on its own, said first, such as "Hard Hat is now 8.5″." (#81).
	 * @return array<string, mixed>
	 */
	public function of( State $state, array $answer, BuildLink $link, string $base, array $steps, ?BuildProblem $stopped, string $moved = '' ): array {
		$slots = $state->kit->slots;
		$url   = static fn ( BuildLink $to ): string => $to->address( $base, $slots );
		// The picks as the address has them, and as the total counts them: a slot that starts on a part counts it.
		$counted = array();
		$lines   = array();
		foreach ( Cast::items( Cast::map( $answer['total'] ?? null )['lines'] ?? null ) as $line ) {
			$line                     = Cast::map( $line );
			$slot                     = Cast::str( $line['slot'] ?? null );
			$counted[ $slot ]         = Cast::int( $line['part'] ?? null );
			$lines[ $slot ]           = $line;
			$lines[ $slot ]['amount'] = Cast::str( Cast::map( $line['total'] ?? null )['text'] ?? null );
		}
		$about = array();
		foreach ( Cast::items( $answer['steps'] ?? null ) as $step ) {
			$step                                      = Cast::map( $step );
			$about[ Cast::str( $step['slot'] ?? '' ) ] = $step;
		}
		$label   = static fn( string $slot ): string => Cast::str( $about[ $slot ]['label'] ?? $slot );
		$review  = State::REVIEW === $state->step;
		$changes = Cast::map( $answer['changes'] ?? null );
		$panel   = array() !== $changes;
		$all     = array_merge( $steps, array( State::REVIEW ) );
		$at      = array_flip( $all )[ $state->step ];
		$name    = $review ? __( 'Review', 'creative-skateboard-builder' ) : $label( $state->step );
		/* translators: 1: the step's number. 2: how many steps there are. 3: the step's name, such as Trucks. */
		$heading = sprintf( __( 'Step %1$s of %2$s: %3$s', 'creative-skateboard-builder' ), number_format_i18n( $at + 1 ), number_format_i18n( count( $all ) ), $name );
		// The heading shows the step's question and is read with its count; the title keeps the count and the name (D-269).
		/* translators: 1: the step's number. 2: how many steps there are. Read before the step's question. */
		$count = sprintf( __( 'Step %1$s of %2$s:', 'creative-skateboard-builder' ), number_format_i18n( $at + 1 ), number_format_i18n( count( $all ) ) );

		// What keeps the build from where the shopper asked to go, or from the cart.
		$errors = array();
		// A part a ready build holds that the kit no longer offers is named by the answer as its tile named it; an ID a
		// link brought that no preset holds is named by nothing (#85, #104).
		$refused = array();
		foreach ( Cast::items( $answer['refused'] ?? null ) as $problem ) {
			$problem   = Cast::map( $problem );
			$slot      = Cast::str( $problem['slot'] ?? null );
			$refused[] = $slot;
			$errors[]  = array(
				'text' => Cast::str( $problem['message'] ?? null ),
				'url'  => $url( $link ),
			);
		}
		// The slot a refused part left empty is said once, by that part's line, not again as "nothing is chosen yet".
		if ( null !== $stopped && ! ( Problem::SlotEmpty === $stopped->code && in_array( $stopped->slot, $refused, true ) ) ) {
			array_unshift(
				$errors,
				array(
					'text' => Words::problem( $stopped->code, $label( $stopped->slot ) ),
					'url'  => $url( $link->at( $stopped->slot ) ),
				)
			);
		}
		if ( $review ) {
			foreach ( Cast::items( $answer['problems'] ?? null ) as $problem ) {
				$problem  = Cast::map( $problem );
				$slot     = Cast::str( $problem['slot'] ?? null );
				$code     = Problem::tryFrom( Cast::str( $problem['code'] ?? null ) );
				$errors[] = array(
					// A part the build holds is named: one a preset or a link brought may be one the shopper never saw.
					'text' => null === $code ? Cast::str( $problem['message'] ?? null ) : Words::named( $code, $label( $slot ), Cast::str( $lines[ $slot ]['name'] ?? null ) ),
					'url'  => $url( $link->at( in_array( $slot, $steps, true ) ? $slot : $state->step ) ),
				);
			}
		}

		$progress = array();
		// The step after the current one is a link too once the current one has a pick: one tap away (spec: The step
		// rail).
		$picked = isset( $counted[ $state->step ] );
		foreach ( $all as $number => $key ) {
			$done       = $number < $at;
			$linked     = $done || ( $picked && $number === $at + 1 );
			$named      = State::REVIEW === $key ? __( 'Review', 'creative-skateboard-builder' ) : $label( $key );
			$progress[] = array(
				'key'     => $key,
				'label'   => $named,
				'state'   => PresetsView::place( $number, $at, $named, $done ? Cast::str( $lines[ $key ]['name'] ?? null ) : '' ),
				'done'    => $done,
				'linked'  => $linked,
				'current' => $number === $at,
				'url'     => $linked ? $url( $link->at( $key ) ) : '',
				'aria'    => $number === $at ? 'step' : false,
			);
		}

		$total   = Cast::map( $answer['total'] ?? null );
		$sum     = Cast::str( Cast::map( $total['total'] ?? null )['text'] ?? null );
		$picture = Cast::map( $answer['picture'] ?? null );
		// A deck with no layer image is shown by its photo in the board's place, at the board's size, with every other
		// part's labelled photo below it, as the review shows them; the other parts' layers wait for a deck to sit on (#82).
		$first = Cast::map( Cast::items( $picture['items'] ?? null )[0] ?? null );
		$hero  = SlotKey::DECK === Cast::str( $first['slot'] ?? null ) && true !== ( $first['drawn'] ?? null ) && array() !== Cast::map( $first['image'] ?? null );
		if ( $hero ) {
			$picture['layers'] = array();
			$picture['top']    = array();
			$picture['items']  = array_map( static fn( mixed $item ): array => array( 'drawn' => false ) + Cast::map( $item ), Cast::items( $picture['items'] ?? null ) );
			// At the board's size, uncropped: the card's thumbnail may be a square crop of a long deck.
			$large = Cast::map( $first['large'] ?? null );
			if ( array() !== $large ) {
				$picture['items'][0]['image'] = $large;
			}
		}
		$status = $panel
			/* translators: %s: a number of parts. */
			? sprintf( _n( '%s part no longer fits.', '%s parts no longer fit.', count( Cast::items( $changes['changes'] ?? null ) ), 'creative-skateboard-builder' ), number_format_i18n( count( Cast::items( $changes['changes'] ?? null ) ) ) )
			: ChangesView::said( Cast::str( $picture['description'] ?? null ), $sum, isset( $total['estimate'] ) ? Cast::str( Cast::map( $total['estimate'] )['text'] ?? null ) : null );
		if ( '' !== $moved ) {
			/* translators: 1: what the build moved to, such as "Hard Hat is now 8.5″.". 2: what the status says after it. */
			$status = sprintf( __( '%1$s %2$s', 'creative-skateboard-builder' ), $moved, $status );
		}

		// After a swap, focus goes to its notice, which says what it swapped: the status says the build and its total
		// alone, so a screen reader does not hear the swap twice (D-432).
		$swaps = ChangesView::swaps( $state, $answer, $link, $url, $label );

		$board              = BoardPicture::board( $picture, $state->id, null );
		$top                = BoardPicture::top( $picture, $state->id );
		[ $action, $carry ] = FormFields::form( $base );
		$step               = $review ? ShelfView::none( $state->id ) : StepView::step( $state, $answer, $link, $url, $steps, $counted, $lines, $about, $swaps['slots'] );
		$summary            = ReviewView::summary( $state, $answer, $link, $url, $lines, $label );
		$shown              = ReviewView::review( $state, $answer, $link, $url, $steps, $counted, $lines, $label, $summary, $review ? $swaps['slots'] : array() );
		return array(
			'kit'       => $state->id,
			'url'       => $url( $link ),
			'clean'     => $base,
			'action'    => $action,
			'carry'     => $carry,
			'heading'   => $review ? __( 'Check your build', 'creative-skateboard-builder' ) : StepWords::asked( $state, $name ),
			'count'     => $count,
			/* translators: %s: the page's heading, such as "Step 2 of 7: Trucks". */
			'title'     => array() === $errors ? $heading : sprintf( __( 'Error: %s', 'creative-skateboard-builder' ), $heading ),
			'isStep'    => ! $panel && ! $review,
			'isChanges' => $panel,
			'isReview'  => ! $panel && $review,
			// The kit's layout on a desktop (D-255): the stage on the left or the right, the board 60 % or 50 % wide.
			'layout'    => array(
				'stageRight' => 'right' === $state->kit->layout->stageSide,
				'balanced'   => 'balanced' === $state->kit->layout->boardSize,
				// Motion on subtle fades the board's parts for every shopper, as reduced motion does (1.1.0, D-256).
				'subtle'     => 'subtle' === $state->kit->layout->motion,
			),
			'status'    => $status,
			'errors'    => array(
				'shown'   => array() !== $errors,
				'heading' => __( 'Fix these before going on', 'creative-skateboard-builder' ),
				'items'   => $errors,
			),
			'progress'  => $progress,
			'presets'   => PresetsView::presets( $answer, $link, $state, $label ),
			// The guided start's questions, before the first step (#134); Builder adds its builds once it is asked.
			'guide'     => PresetsView::guide( $state, $answer, $link, $base, null ),
			'step'      => $step,
			'changes'   => ChangesView::changes( $state, $changes, $link, $lines, $label ),
			'summary'   => $summary,
			// Smart swaps (#135, D-397): the same board for less at the review's top, and after a swap what it changed
			// with its Undo. Each slot's are on its review row and on its picked card.
			'board'     => $swaps['board'],
			'swapped'   => $panel ? array( 'shown' => false ) + $swaps['swapped'] : $swaps['swapped'],
			// The total in minor units and how the shop writes it, for the counting total's frames between one total and the
			// next; the last frame is the server's string (1.1.0, D-257).
			'money'     => array(
				'amount'   => Cast::int( Cast::map( Cast::map( $answer['total'] ?? null )['total'] ?? null )['amount'] ?? null ),
				'currency' => Cast::map( $answer['currency'] ?? null ),
			),
			// The 3D view (1.4.0, #139): whether the kit offers it and its trick buttons, and its canvas's classes, with
			// what another plugin adds for the deck picked, so a flagged deck's graphic blurs there too.
			'three'     => ReviewView::three( $state, $counted ),
			'bar'       => BarView::bar( $summary, $step, $shown, $review, $panel, BarView::back( $review, $step, $steps, $link, $url, $label ) ),
			'picture'   => array(
				'heading'     => __( 'Your board', 'creative-skateboard-builder' ),
				'description' => Cast::str( $picture['description'] ?? null ),
				// With nothing picked, the stage says what to do where the board will be; the caption waits for a part.
				'captioned'   => array() !== Cast::items( $picture['items'] ?? null ),
				'empty'       => __( 'Pick a deck to start', 'creative-skateboard-builder' ),
				// The deck's photo in the board's place (#82).
				'hero'        => $hero,
				'board'       => $board,
				// The board's top (#46): each step opens on the side its part is seen on, the top for the hardware and
				// the grip and the underside for the rest and the review (F27, #127). The control by the board turns it,
				// with the script, until the shopper changes step. A deck with no layer image has no outline to draw the
				// top from.
				'top'         => $top,
				'turnable'    => $top['shown'],
				'turned'      => $top['shown'] && Layout::onTop( $state->step ),
				// The control by the board (F28, #128): a button a side, the side shown pressed.
				'sides'       => array(
					'under' => _x( 'Underside', 'the side of the board shown', 'creative-skateboard-builder' ),
					'top'   => _x( 'Top', 'the side of the board shown', 'creative-skateboard-builder' ),
				),
				'sided'       => $board['shown'],
				'seen'        => array(
					'under' => __( 'Seen from underneath.', 'creative-skateboard-builder' ),
					'top'   => __( 'Seen from the top.', 'creative-skateboard-builder' ),
				),
				// The same, as a line under the stage's heading.
				'side'        => array(
					'under' => __( 'Seen from underneath', 'creative-skateboard-builder' ),
					'top'   => __( 'Seen from the top', 'creative-skateboard-builder' ),
				),
				'items'       => array_map(
					static function ( mixed $item, int $at ) use ( $state ): array {
						$item  = Cast::map( $item );
						$drawn = Cast::bool( $item['drawn'] ?? null );
						return array(
							'key'      => Cast::str( $item['slot'] ?? null ),
							'classes'  => PartClasses::flagged( array( ThemeClasses::CLASS_PICTURE_ITEM ), $state->id, Cast::str( $item['slot'] ?? null ), Cast::int( $item['part'] ?? null ) ),
							'label'    => Cast::str( $item['label'] ?? null ),
							'name'     => Cast::str( $item['name'] ?? null ),
							// A part the board draws has no labelled photo beside it (spec: The picture).
							'drawn'    => $drawn,
							// The first, the deck, is the page's largest paint (spec: The picture); the rest wait. A
							// drawn deck's photo is hidden, and a hidden eager image is still fetched, so it waits too.
							'loading'  => 0 === $at && ! $drawn ? 'eager' : 'lazy',
							'priority' => 0 === $at && ! $drawn ? 'high' : 'auto',
						) + BoardPicture::image( $item['image'] ?? null );
					},
					Cast::items( $picture['items'] ?? null ),
					array_keys( Cast::items( $picture['items'] ?? null ) )
				),
			),
			'review'    => $shown,
		);
	}

	/**
	 * What changed in a saved build since it was saved, in D-254's words: each changed pick with why and its closest
	 * fit, each new price then and now, and the totals. "Your build has changed" says them, and My builds' compare
	 * says them in each build's column (#136).
	 *
	 * @since 1.3.0
	 *
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string} $reopened What changed, as the answer says it.
	 * @return array{changes: list<array{slot: string, text: string, closest: string}>, prices: list<array{slot: string, text: string}>, totals: string}
	 */
	public static function changedWords( array $reopened ): array {
		$changes = array();
		foreach ( $reopened['changes'] as $change ) {
			$named     = '' === $change['name'] ? __( 'a part', 'creative-skateboard-builder' ) : $change['name'];
			$changes[] = array(
				'slot'    => $change['slot'],
				'text'    => match ( $change['reason'] ) {
					/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
					'gone'     => sprintf( __( '%1$s: %2$s is no longer in the shop.', 'creative-skateboard-builder' ), $change['label'], $named ),
					/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
					'sold_out' => sprintf( __( '%1$s: %2$s is sold out.', 'creative-skateboard-builder' ), $change['label'], $named ),
					/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
					default    => sprintf( __( '%1$s: %2$s no longer fits.', 'creative-skateboard-builder' ), $change['label'], $named ),
				},
				'closest' => null === $change['closest']
					? __( 'Nothing the shop has fits here, so this slot would be left for you to choose again.', 'creative-skateboard-builder' )
					/* translators: %s: a part's name. */
					: sprintf( __( 'Closest fit: %s', 'creative-skateboard-builder' ), $change['closest']['name'] ),
			);
		}
		$prices = array();
		foreach ( $reopened['prices'] as $price ) {
			$prices[] = array(
				'slot' => $price['slot'],
				/* translators: 1: a part's name, such as Independent 149 trucks. 2: its price when the build was saved. 3: its price now. */
				'text' => sprintf( __( '%1$s: %2$s when you saved, %3$s now', 'creative-skateboard-builder' ), $price['name'], $price['then'], $price['now'] ),
			);
		}
		return array(
			'changes' => $changes,
			'prices'  => $prices,
			'totals'  => null === $reopened['then']
				/* translators: %s: the build's total now. */
				? sprintf( __( 'Total now: %s', 'creative-skateboard-builder' ), $reopened['now'] )
				/* translators: 1: the build's total when it was saved. 2: its total now. */
				: sprintf( __( 'Total: %1$s when you saved, %2$s now', 'creative-skateboard-builder' ), $reopened['then'], $reopened['now'] ),
		);
	}

	/**
	 * The view of a saved build that changed since it was saved, as "Your build has changed" before the review (spec: A
	 * saved build that has changed, D-254): the change panel, each changed part named with why and its closest fit,
	 * each new price then and now, the totals, then Use these, which takes the closest parts to the review, and Choose
	 * myself, which opens the first changed step.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed>                                                                                                                                                                                                                                                                                                         $view     The view of the build with the closest parts in place, at the review.
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string, picks: array<string, int>, first: string} $reopened What changed, as the answer says it.
	 * @param State                                                                                                                                                                                                                                                                                                                        $state    The build's state.
	 * @param bool|null                                                                                                                                                                                                                                                                                                                    $assembly Assembly, as saved.
	 * @return array<string, mixed>
	 */
	public function reopened( array $view, array $reopened, State $state, ?bool $assembly ): array {
		$words = self::changedWords( $reopened );
		$items = array();
		foreach ( $words['changes'] as $change ) {
			$items[] = array(
				'key'     => $change['slot'],
				'text'    => $change['text'],
				'reasons' => array(),
				'closest' => $change['closest'],
			);
		}
		$prices            = array_map( static fn( array $price ): array => array( 'text' => $price['text'] ), $words['prices'] );
		$totals            = $words['totals'];
		$slots             = $state->kit->slots;
		$kept              = array_diff_key( $reopened['picks'], array_flip( array_column( $reopened['changes'], 'slot' ) ) );
		$use               = new BuildLink( $reopened['picks'], null, State::REVIEW, $assembly );
		$self              = new BuildLink( $kept, null, $reopened['first'], $assembly );
		$heading           = __( 'Your build has changed', 'creative-skateboard-builder' );
		$view['changes']   = array(
			'heading'    => $heading,
			'keptHead'   => '',
			'hasKept'    => false,
			'kept'       => array(),
			'goneHead'   => __( 'Changed since you saved it', 'creative-skateboard-builder' ),
			'hasItems'   => array() !== $items,
			'items'      => $items,
			'pricesHead' => __( 'New prices', 'creative-skateboard-builder' ),
			'hasPrices'  => array() !== $prices,
			'prices'     => $prices,
			'hasTotals'  => true,
			'totals'     => $totals,
			'use'        => array(
				'fields' => FormFields::flat( $use->query( $slots ) ),
				'text'   => __( 'Use these', 'creative-skateboard-builder' ),
			),
			'undo'       => array(
				'fields' => FormFields::flat( $self->query( $slots ) ),
				'text'   => __( 'Choose myself', 'creative-skateboard-builder' ),
			),
		);
		$view['isStep']    = false;
		$view['isReview']  = false;
		$view['isChanges'] = true;
		$view['status']    = $heading;
		return $view;
	}
}
