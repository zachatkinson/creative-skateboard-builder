<?php
/**
 * A build's problem, as the answer carries it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries a problem that keeps a build, or a ready build, from the cart, with its sentence (S3-8).
 *
 * @since 1.7.0
 *
 * @phpstan-import-type Card from \CreativeBranding\SkateboardBuilder\Port\PartCards
 */
final class ProblemAnswer {
	/**
	 * A problem with its sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param BuildProblem          $problem The problem.
	 * @param array<string, string> $labels  The slots' labels.
	 * @return array{code: string, slot: string, part: int|null, message: string, messages: list<array<string, string>>}
	 */
	public static function of( BuildProblem $problem, array $labels ): array {
		return array(
			'code'     => $problem->code->value,
			'slot'     => $problem->slot,
			'part'     => $problem->part,
			'message'  => RefusalWords::problem( $problem->code, $labels[ $problem->slot ] ?? $problem->slot ),
			'messages' => FindingMessages::of( $problem->findings ),
		);
	}

	/**
	 * A pick a link brought that is refused: a part a ready build holds that the kit no longer offers is named as its
	 * tile named it (F6, #85), though the ready build is not shown (#104); an ID that no ready build holds is named by
	 * nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param BuildProblem          $kept   The refusal.
	 * @param array<string, string> $labels The slots' labels.
	 * @param array<int, string>    $held   The names of the parts that keep a ready build from the cart, by ID.
	 * @return array<string, mixed>
	 */
	public static function refused( BuildProblem $kept, array $labels, array $held ): array {
		return array_replace( self::of( $kept, $labels ), array( 'message' => RefusalWords::named( $kept->code, $labels[ $kept->slot ] ?? $kept->slot, null === $kept->part ? '' : $held[ $kept->part ] ?? '' ) ) );
	}

	/**
	 * The names of the parts that keep a ready build from the cart, shown or not, for a link that brings one.
	 *
	 * @since 1.7.0
	 *
	 * @param State            $state The build.
	 * @param array<int, Card> $cards The cards.
	 * @return array<int, string>
	 */
	public static function held( State $state, array $cards ): array {
		$held = array();
		foreach ( $state->presets as $preset ) {
			foreach ( $preset->problems() as $kept ) {
				if ( null !== $kept->part ) {
					$held[ $kept->part ] = $cards[ $kept->part ]['name'] ?? '';
				}
			}
		}
		return $held;
	}
}
