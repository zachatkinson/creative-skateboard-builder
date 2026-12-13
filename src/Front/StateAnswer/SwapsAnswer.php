<?php
/**
 * The smart swaps, as the answer carries them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Swap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries the smart swaps a build is offered, once `SwapsOffer` says the kit and its plugins offer them (#135, S3-8,
 * C-70).
 *
 * @since 1.7.0
 *
 * @phpstan-import-type Card from \CreativeBranding\SkateboardBuilder\Port\PartCards
 */
final class SwapsAnswer {

	/**
	 * The swaps offered, the same board for less first (#135, D-394, D-396).
	 *
	 * @since 1.7.0
	 *
	 * @param list<array{swap: Swap, change: int}> $swaps   The swaps, each with what it does to the total.
	 * @param array<int, Card>                     $cards The cards.
	 * @param Amounts                              $amounts Writes an amount as the shop does.
	 * @return list<array{kind: string, parts: list<array{slot: string, was: int, part: int, name: string}>, change: array{amount: int, text: string}}>
	 */
	public static function of( array $swaps, array $cards, Amounts $amounts ): array {
		return array_map(
			static function ( array $priced ) use ( $cards, $amounts ): array {
				$parts = array();
				foreach ( $priced['swap']->to as $slot => $swapped ) {
					$parts[] = array(
						'slot' => $slot,
						'was'  => $priced['swap']->was[ $slot ]->id,
						'part' => $swapped->part->id,
						'name' => $cards[ $swapped->part->id ]['name'] ?? '',
					);
				}
				return array(
					'kind'   => $priced['swap']->kind->value,
					'parts'  => $parts,
					// What it does to the total, below nothing where it takes off, and how much as the shop writes it.
					'change' => array(
						'amount' => $priced['change'],
						'text'   => $amounts->text( abs( $priced['change'] ) ),
					),
				);
			},
			$swaps
		);
	}
}
