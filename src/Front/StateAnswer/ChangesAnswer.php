<?php
/**
 * The changes a build is proposed, as the answer carries them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries the changes proposed to a build: the picks it would hold, and each pick that changed with its reasons and
 * its closest part (S3-8).
 *
 * @since 1.7.0
 */
final class ChangesAnswer {
	/**
	 * The changes, or null where none is proposed.
	 *
	 * @since 1.7.0
	 *
	 * @param State                                                                                                                                                                                                                                                                                                                                          $state   The build's state.
	 * @param array<string, string>                                                                                                                                                                                                                                                                                                                          $labels  The slots' labels.
	 * @param array<int, array{name: string, url: string, price: string, stock: string, stock_class: string, image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, rating?: array{average: float, count: int}|null}> $cards The cards.
	 * @param OptionAnswer                                                                                                                                                                                                                                                                                                                                   $options Carries a change's closest part.
	 * @return array{kept: list<string>, proposed: list<array{slot: string, part: int}>, changes: list<array<string, mixed>>}|null
	 */
	public static function of( State $state, array $labels, array $cards, OptionAnswer $options ): ?array {
		if ( null === $state->changes ) {
			return null;
		}
		$changes = array(
			'kept'     => $state->changes->kept,
			'proposed' => array(),
			'changes'  => array(),
		);
		foreach ( $state->steps as $step ) {
			$part = $state->changes->proposed->part( $step->slot->key );
			if ( null !== $part ) {
				$changes['proposed'][] = array(
					'slot' => $step->slot->key,
					'part' => $part->id,
				);
			}
		}
		foreach ( $state->changes->changes as $change ) {
			$changes['changes'][] = array(
				'slot'     => $change->slot,
				'label'    => $labels[ $change->slot ] ?? $change->slot,
				'was'      => $change->was->id,
				'name'     => $cards[ $change->was->id ]['name'] ?? '',
				'messages' => FindingMessages::of( $change->findings ),
				'closest'  => null === $change->closest ? null : $options->of( $change->closest, $change->slot, null ),
			);
		}
		return $changes;
	}
}
