<?php
/**
 * The build's steps, as the answer carries them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Words\FindingWords;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries each of a build's steps: what it is, what it holds, and how many parts it offers and hides and why (S3-8).
 *
 * @since 1.7.0
 */
final class StepsAnswer {
	/**
	 * Each step, with how many parts it offers and hides and why.
	 *
	 * @since 1.7.0
	 *
	 * @param State                 $state  The build's state.
	 * @param array<string, string> $labels The slots' labels.
	 * @return list<array<string, mixed>>
	 */
	public static function of( State $state, array $labels ): array {
		$steps = array();
		foreach ( $state->steps as $step ) {
			$groups = array();
			foreach ( $step->options->hiddenGroups() as $group ) {
				$groups[] = array(
					'rule'    => $group->rule->value,
					'code'    => $group->code->value,
					'count'   => $group->count,
					'message' => FindingWords::hidden( $group->code, $group->count ),
				);
			}
			$steps[] = array(
				'slot'        => $step->slot->key,
				'label'       => $labels[ $step->slot->key ],
				'help'        => OwnerWords::text( $step->slot->help, 'slot_help', $state->id, $step->slot->key ),
				'required'    => $step->slot->required,
				'units'       => $step->slot->units,
				'picked'      => $step->picked?->part->id,
				'recommended' => $step->recommended?->part->id,
				'offered'     => count( $step->options->offered ),
				'hidden'      => count( $step->options->hidden ),
				'groups'      => $groups,
				// The picks before the step its options were checked against; null where no rule reads the slot.
				'against'     => $step->options->against,
			);
		}
		return $steps;
	}
}
