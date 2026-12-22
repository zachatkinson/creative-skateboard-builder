<?php
/**
 * The bar at the foot of the builder (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The bar at the foot of the builder.
 *
 * It holds the total, the parts it opens, Back, and the step's Next or the review's Add to cart.
 *
 * @since 1.7.0
 */
final class BarView {

	/**
	 * The footer's Back: the step's own Back on a step, and the last step at the review. It shows "Back" and is read
	 * with the step it goes to, as the step's own link is (spec: The layout, Footer).
	 *
	 * @param bool                        $review Whether the view is the review.
	 * @param array<string, mixed>        $step   The step's view.
	 * @param list<string>                $steps  The slots that are steps.
	 * @param BuildLink                   $link   The address of what is shown.
	 * @param callable(BuildLink): string $url    Makes an address.
	 * @param callable(string): string    $label  A slot's label.
	 * @return array{shown: bool, url: string, text: string, label: string, ahead: array{url: string, label: string}}
	 */
	public static function back( bool $review, array $step, array $steps, BuildLink $link, callable $url, callable $label ): array {
		$own  = Cast::map( $step['back'] ?? null );
		$last = $review && array() !== $steps ? $steps[ count( $steps ) - 1 ] : null;
		$slot = Cast::str( $step['slot'] ?? null );
		// On a step with no Back of its own, the first, the Back the next step shows, which goes back here: the store
		// shows it at Next's press, so it doesn't come in with the answer a second late and move Next (#152, D-512).
		$ahead = null === $last && '' !== $slot && ! Cast::bool( $own['shown'] ?? null );
		$shown = null === $last ? $own : StepView::backTo( $last, $link, $url, $label( $last ) );
		$next  = StepView::backTo( $ahead ? $slot : null, $link, $url, $ahead ? $label( $slot ) : '' );
		return array(
			'shown' => Cast::bool( $shown['shown'] ?? null ),
			'url'   => Cast::str( $shown['url'] ?? null ),
			'text'  => __( 'Back', 'creative-skateboard-builder' ),
			'label' => Cast::str( $shown['text'] ?? null ),
			'ahead' => array(
				'url'   => $next['url'],
				'label' => $next['text'],
			),
		);
	}

	/**
	 * The phone bar (spec: The total, W7): the total, which opens the parts list, and the button that moves the build
	 * on, the step's Next or the review's Add to cart. The button belongs to its form by the form's ID, so it sends that
	 * form with JavaScript or without. The change panel asks for Use these or Undo in its own forms, so the bar has no
	 * button there.
	 *
	 * @param array<string, mixed>                                                                                   $summary The summary.
	 * @param array<string, mixed>                                                                                   $step    The step.
	 * @param array<string, mixed>                                                                                   $shown   The review.
	 * @param bool                                                                                                   $review  Whether the review is shown.
	 * @param bool                                                                                                   $panel   Whether the change panel is shown.
	 * @param array{shown: bool, url: string, text: string, label: string, ahead: array{url: string, label: string}} $back The footer's Back.
	 * @return array{shown: bool, total: string, amount: string, parts: string, hide: string, hasEstimate: bool, estimate: string, started: bool, back: array{shown: bool, url: string, text: string, label: string, ahead: array{url: string, label: string}}, next: array{shown: bool, onStep: bool, onReview: bool, text: string, ahead: array{text: string, value: string}, form: string, name: string, value: string, disabled: bool, ready: bool, missing: string}}
	 */
	public static function bar( array $summary, array $step, array $shown, bool $review, bool $panel, array $back ): array {
		$next = Cast::map( $step['next'] ?? null );
		// The bar has no picture of the board, nor a link to it: the stage stays in view (S6-3, D-1139, D-1141).
		return array(
			'shown'       => true,
			'total'       => SummaryView::total( $summary ),
			// The amount alone is shown and the sentence read: beside the board's picture "Total:" broke the line at
			// 412 pixels, and the bar grew under the thumb (D-207).
			'amount'      => Cast::str( $summary['total'] ?? null ),
			// The disclosure says what it does, open or shut (Cowork minor 18); the stylesheet shows the one that applies.
			// On a phone the summary is in the shut parts sheet, so the bar gives the estimate itself, on a line of its
			// own under the amount, while one is given (Cowork's 0.8.0 review, F2; D-230). The status region says it
			// already, so the line is not read again.
			'hasEstimate' => Cast::bool( $summary['hasEstimate'] ?? null ),
			// Whether the build has a part: only then can an answer bring an estimate, so only then does the bar keep the
			// estimate's line while there is none. A blank build keeps no line, and the first pick keeps it at its press
			// (F20 and F24; D-356, D-374).
			'started'     => ! Cast::bool( $summary['empty'] ?? null ),
			/* translators: %s: an amount of money, such as $184.00. Short: it sits under the total in the phone's bar. */
			'estimate'    => sprintf( __( 'Complete from about %s', 'creative-skateboard-builder' ), Cast::str( $summary['estimateAmount'] ?? null ) ),
			'parts'       => __( 'Show the parts', 'creative-skateboard-builder' ),
			'hide'        => __( 'Hide the parts', 'creative-skateboard-builder' ),
			'back'        => array( 'shown' => $back['shown'] && ! $panel ) + $back,
			'next'        => array(
				'shown'    => ! $panel,
				// Which of the bar's two buttons: a button's form is its own, set once, so each form has one.
				'onStep'   => ! $panel && ! $review,
				'onReview' => ! $panel && $review,
				'text'     => $review ? Cast::str( $shown['add'] ?? null ) : Cast::str( $next['text'] ?? null ),
				// What the next step's Next says, shown at this one's press (#228, D-2615).
				'ahead'    => self::ahead( $review || $panel ? array() : Cast::map( $next['ahead'] ?? null ) ),
				'form'     => $review ? FormFields::REVIEW_FORM : FormFields::STEP_FORM,
				'name'     => $review ? '' : Cast::str( $step['stepName'] ?? null ),
				'value'    => $review ? '' : Cast::str( $next['value'] ?? null ),
				'disabled' => $review && ! Cast::bool( $shown['ready'] ?? null ),
				// The step's Next until the step has a pick: dimmed by the store, which says what is missing when it is
				// pressed (#100). Add to cart says itself whether it is ready, and the panel has no Next.
				'ready'    => $review || $panel || Cast::bool( $next['ready'] ?? null ),
				'missing'  => $review || $panel ? '' : Cast::str( $next['missing'] ?? null ),
			),
		);
	}

	/**
	 * The next step's Next, its words and its step, as the store shows them at a press (#228, D-2615, D-2780); empty
	 * where Next goes to the review, and at the review and on the change panel.
	 *
	 * @param array<string, mixed> $ahead The step's own.
	 * @return array{text: string, value: string}
	 */
	private static function ahead( array $ahead ): array {
		return array(
			'text'  => Cast::str( $ahead['text'] ?? null ),
			'value' => Cast::str( $ahead['value'] ?? null ),
		);
	}
}
