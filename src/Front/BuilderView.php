<?php
/**
 * What the builder's template shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BarView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangesView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ErrorsView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GuideView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PictureView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PresetsView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\RailView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ReviewView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShelfView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StatusLine;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepWords;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\SummaryView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\SwapsView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ThreeSwitches;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the builder page's view together from its pieces (S14-1, D-1142).
 *
 * The view is the document the builder's one template is bound to (spec: The builder; Rules, Markup): every
 * sentence written out, every address made, and every yes or no the template shows or hides by. The server renders
 * the template from it, and the script, given the same document by the state route, renders the same template again.
 * So the template holds no rule, and the script holds no word and builds no address. Each piece in
 * src/Front/BuilderView/ words one part of it; none decides fit, price or which step a build is on.
 *
 * The document is the builder's own: the template and the script are its only readers, and its fields may change in
 * any release. What other code may rely on is the rest of the state route's answer.
 *
 * @since 0.6.0
 */
final class BuilderView {

	/**
	 * The guide's questions and the builds it recommends, as `GuideView::guide()` gives them.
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
		return GuideView::guide( $state, $answer, $link, $base, $recommended );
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
		$slots               = $state->kit->slots;
		$url                 = static fn ( BuildLink $to ): string => $to->address( $base, $slots );
		[ $counted, $lines ] = self::lines( $answer );
		$about               = self::about( $answer );
		$label               = static fn( string $slot ): string => Cast::str( $about[ $slot ]['label'] ?? $slot );
		$review              = State::REVIEW === $state->step;
		$changes             = Cast::map( $answer['changes'] ?? null );
		$panel               = array() !== $changes;
		$rail                = RailView::rail( $state, $steps, $counted, $lines, $link, $url, $label );
		$errors              = ErrorsView::errors( $state, $answer, $link, $url, $steps, $stopped, $lines, $label );
		$picture             = PictureView::picture( $state, $answer );
		$status              = StatusLine::status( $answer, $changes, $moved );
		// After a swap, focus goes to its notice, which says what it swapped: the status says the build and its total
		// alone, so a screen reader does not hear the swap twice (D-432).
		$swaps              = SwapsView::swaps( $state, $answer, $link, $url, $label );
		[ $action, $carry ] = FormFields::form( $base );
		$step               = $review ? StepView::none( $state->id ) : StepView::step( $state, $answer, $link, $url, $steps, $counted, $lines, $about, $swaps['slots'] );
		$summary            = SummaryView::summary( $state, $answer, $link, $url, $lines, $label );
		$shown              = ReviewView::review( $state, $answer, $link, $url, $steps, $counted, $lines, $label, $summary, $review ? $swaps['slots'] : array() );
		return array(
			'kit'    => $state->id,
			'url'    => $url( $link ),
			'clean'  => $base,
			'action' => $action,
			'carry'  => $carry,
		) + self::titled( $state, $rail, $review, array() !== $errors ) + self::shows( $panel, $review ) + array(
			'layout'   => self::layout( $state ),
			'status'   => $status,
			'errors'   => ErrorsView::shown( $errors ),
			'progress' => $rail['progress'],
			'presets'  => PresetsView::presets( $answer, $link, $state, $label ),
			// The guided start's questions, before the first step (#134); Builder adds its builds once it is asked.
			'guide'    => GuideView::guide( $state, $answer, $link, $base, null ),
			'step'     => $step,
			'changes'  => ChangesView::changes( $state, $changes, $link, $lines, $label ),
			'summary'  => $summary,
			// Smart swaps (#135, D-397): the same board for less at the review's top, and after a swap what it changed
			// with its Undo. Each slot's are on its review row and on its picked card.
			'board'    => $swaps['board'],
			'swapped'  => $panel ? array( 'shown' => false ) + $swaps['swapped'] : $swaps['swapped'],
			'money'    => self::money( $answer ),
			// The 3D view (1.4.0, #139): whether the kit offers it and its trick buttons, and its canvas's classes, with
			// what another plugin adds for the deck picked, so a flagged deck's graphic blurs there too.
			'three'    => ThreeSwitches::three( $state, $counted ),
			'bar'      => BarView::bar( $summary, $step, $shown, $review, $panel, BarView::back( $review, $step, $steps, $link, $url, $label ) ),
			'picture'  => $picture,
			'review'   => $shown,
		);
	}

	/**
	 * The page's heading, the step's count, and the document's title, which says Error first where something keeps
	 * the build from going on.
	 *
	 * @param State                                               $state  The build's state.
	 * @param array{name: string, heading: string, count: string} $rail The step rail's words.
	 * @param bool                                                $review Whether the review is shown.
	 * @param bool                                                $wrong  Whether there are errors.
	 * @return array{heading: string, count: string, title: string}
	 */
	private static function titled( State $state, array $rail, bool $review, bool $wrong ): array {
		return array(
			'heading' => $review ? __( 'Check your build', 'creative-skateboard-builder' ) : StepWords::asked( $state, $rail['name'] ),
			'count'   => $rail['count'],
			/* translators: %s: the page's heading, such as "Step 2 of 7: Trucks". */
			'title'   => $wrong ? sprintf( __( 'Error: %s', 'creative-skateboard-builder' ), $rail['heading'] ) : $rail['heading'],
		);
	}

	/**
	 * Which of the step, the change panel and the review the page shows.
	 *
	 * @param bool $panel  Whether the change panel shows.
	 * @param bool $review Whether the state is at the review.
	 * @return array{isStep: bool, isChanges: bool, isReview: bool}
	 */
	private static function shows( bool $panel, bool $review ): array {
		return array(
			'isStep'    => ! $panel && ! $review,
			'isChanges' => $panel,
			'isReview'  => ! $panel && $review,
		);
	}

	/**
	 * The picks as the address has them, and as the total counts them: a slot that starts on a part counts it; and
	 * each slot's line of the total, with its amount as the shop writes it.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @return array{0: array<string, int>, 1: array<string, array<string, mixed>>}
	 */
	private static function lines( array $answer ): array {
		$counted = array();
		$lines   = array();
		foreach ( Cast::items( Cast::map( $answer['total'] ?? null )['lines'] ?? null ) as $line ) {
			$line                     = Cast::map( $line );
			$slot                     = Cast::str( $line['slot'] ?? null );
			$counted[ $slot ]         = Cast::int( $line['part'] ?? null );
			$lines[ $slot ]           = $line;
			$lines[ $slot ]['amount'] = Cast::str( Cast::map( $line['total'] ?? null )['text'] ?? null );
		}
		return array( $counted, $lines );
	}

	/**
	 * Each step of the answer by its slot.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @return array<string, array<string, mixed>>
	 */
	private static function about( array $answer ): array {
		$about = array();
		foreach ( Cast::items( $answer['steps'] ?? null ) as $step ) {
			$step                                      = Cast::map( $step );
			$about[ Cast::str( $step['slot'] ?? '' ) ] = $step;
		}
		return $about;
	}

	/**
	 * The kit's layout on a desktop (D-255): the stage on the left or the right, the board 60 % or 50 % wide.
	 *
	 * @param State $state The build's state.
	 * @return array{stageRight: bool, balanced: bool, subtle: bool}
	 */
	private static function layout( State $state ): array {
		return array(
			'stageRight' => 'right' === $state->kit->layout->stageSide,
			'balanced'   => 'balanced' === $state->kit->layout->boardSize,
			// Motion on subtle fades the board's parts for every shopper, as reduced motion does (1.1.0, D-256).
			'subtle'     => 'subtle' === $state->kit->layout->motion,
		);
	}

	/**
	 * The total in minor units and how the shop writes it, for the counting total's frames between one total and the
	 * next; the last frame is the server's string (1.1.0, D-257).
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @return array{amount: int, currency: array<string, mixed>}
	 */
	private static function money( array $answer ): array {
		return array(
			'amount'   => Cast::int( Cast::map( Cast::map( $answer['total'] ?? null )['total'] ?? null )['amount'] ?? null ),
			'currency' => Cast::map( $answer['currency'] ?? null ),
		);
	}

	/**
	 * What changed in a saved build, in words, as `ChangesView::changedWords()` says it.
	 *
	 * @since 1.3.0
	 * @api The previous release's container keeps this public method (PreviousContainerTest, D-208; D-1142).
	 *
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string} $reopened What changed, as the answer says it.
	 * @return array{changes: list<array{slot: string, text: string, closest: string}>, prices: list<array{slot: string, text: string}>, totals: string}
	 */
	public static function changedWords( array $reopened ): array {
		return ChangesView::changedWords( $reopened );
	}

	/**
	 * The view of a saved build that changed since it was saved, as `ChangesView::reopened()` gives it.
	 *
	 * @since 1.0.0
	 * @api The previous release's container keeps this public method (PreviousContainerTest, D-208; D-1142).
	 *
	 * @param array<string, mixed>                                                                                                                                                                                                                                                                                                         $view     The view of the build with the closest parts in place, at the review.
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string, picks: array<string, int>, first: string} $reopened What changed, as the answer says it.
	 * @param State                                                                                                                                                                                                                                                                                                                        $state    The build's state.
	 * @param bool|null                                                                                                                                                                                                                                                                                                                    $assembly Assembly, as saved.
	 * @return array<string, mixed>
	 */
	public function reopened( array $view, array $reopened, State $state, ?bool $assembly ): array {
		return ChangesView::reopened( $view, $reopened, $state, $assembly );
	}
}
