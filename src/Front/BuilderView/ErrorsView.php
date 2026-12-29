<?php
/**
 * What keeps the build from going on, each with a link to the step that puts it right (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What keeps the build from going on, each with a link to the step that puts it right.
 *
 * @since 1.7.0
 */
final class ErrorsView {

	/**
	 * The errors: a part refused, what kept the shopper from the step asked for, and at the review what keeps the
	 * build from the cart.
	 *
	 * @param State                               $state   The build's state.
	 * @param array<string, mixed>                $answer  The state's answer.
	 * @param BuildLink                           $link    The address.
	 * @param callable(BuildLink): string         $url     An address on the builder's page.
	 * @param list<string>                        $steps   The slots that are steps, in step order.
	 * @param BuildProblem|null                   $stopped What kept the shopper from the step asked for, if anything did.
	 * @param array<string, array<string, mixed>> $lines   Each slot's line of the total.
	 * @param callable(string): string            $label   A slot's label.
	 * @return list<array{text: string, url: string}>
	 */
	public static function errors( State $state, array $answer, BuildLink $link, callable $url, array $steps, ?BuildProblem $stopped, array $lines, callable $label ): array {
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
				// To the refused part's own step, where it is one, as the review's problems link (ROT-F-301): not the
				// page shown, which a stale link's optional slot, or a required one after the step asked, lands past.
				'url'  => self::to( $state, $link, $url, $steps, $slot ),
			);
		}
		// The slot a refused part left empty is said once, by that part's line, not again as "nothing is chosen yet".
		if ( null !== $stopped && ! ( Problem::SlotEmpty === $stopped->code && in_array( $stopped->slot, $refused, true ) ) ) {
			array_unshift(
				$errors,
				array(
					'text' => RefusalWords::problem( $stopped->code, $label( $stopped->slot ) ),
					'url'  => $url( $link->at( $stopped->slot ) ),
				)
			);
		}
		if ( State::REVIEW === $state->step ) {
			foreach ( Cast::items( $answer['problems'] ?? null ) as $problem ) {
				$problem  = Cast::map( $problem );
				$slot     = Cast::str( $problem['slot'] ?? null );
				$errors[] = array(
					// A part the build holds is named: one a preset or a link brought may be one the shopper never saw.
					'text' => ProblemText::of( $problem, $label( $slot ), Cast::str( $lines[ $slot ]['name'] ?? null ) ),
					'url'  => self::to( $state, $link, $url, $steps, $slot ),
				);
			}
		}
		return $errors;
	}

	/**
	 * The address that puts a slot's error right: its own step, or the step shown where the slot is not a step.
	 *
	 * @param State                       $state The build's state.
	 * @param BuildLink                   $link  The address.
	 * @param callable(BuildLink): string $url   An address on the builder's page.
	 * @param list<string>                $steps The slots that are steps, in step order.
	 * @param string                      $slot  The slot.
	 */
	private static function to( State $state, BuildLink $link, callable $url, array $steps, string $slot ): string {
		return $url( $link->at( in_array( $slot, $steps, true ) ? $slot : $state->step ) );
	}

	/**
	 * The errors as the page lists them, under their heading.
	 *
	 * @param list<array{text: string, url: string}> $errors  The errors.
	 * @param bool                                   $stopped @since 1.14.0. Whether they kept the shopper from the step
	 *                                                        asked for: only then does the summary take the page's
	 *                                                        focus, as the answer to their move, not over a panel the
	 *                                                        page opens for them (ROT-F-402, D-4132).
	 * @return array{shown: bool, focus: bool, heading: string, items: list<array{text: string, url: string}>}
	 */
	public static function shown( array $errors, bool $stopped = false ): array {
		return array(
			'shown'   => array() !== $errors,
			'focus'   => $stopped && array() !== $errors,
			'heading' => __( 'Fix these before going on', 'creative-skateboard-builder' ),
			'items'   => $errors,
		);
	}
}
