<?php
/**
 * The smart swaps, as the answer carries them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Swap;
use CreativeBranding\SkateboardBuilder\Service\BuildSwaps;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries the smart swaps a build is offered, where the kit and its plugins offer them (#135, S3-8).
 *
 * @since 1.7.0
 */
final class SwapsAnswer {

	/**
	 * Whether the kit offers smart swaps on the step shown: a slot to swap, the kit's Build tab's switch, then a
	 * plugin's answer (#135, D-397).
	 *
	 * @since 1.7.0
	 *
	 * @param State $state The build's state.
	 */
	public static function wanted( State $state ): bool {
		return array() !== BuildSwaps::slots( $state ) && self::offered( $state );
	}

	/**
	 * Whether the kit's switch, then a plugin, offers swaps.
	 *
	 * @param State $state The build's state.
	 */
	private static function offered( State $state ): bool {
		/**
		 * Filters whether the builder offers smart swaps for a kit. The swaps offered are still the fit engine's: a
		 * plugin turns them on or off, and never adds one.
		 *
		 * @since 1.3.0
		 *
		 * @param bool $offers Whether the kit's "Offer smart swaps" is on: true for a kit saved before 1.3.0.
		 * @param int  $kit    The kit product's ID.
		 */
		return true === apply_filters( 'cbuild_swaps', $state->kit->settings->swaps, $state->id );
	}

	/**
	 * The swaps offered, the same board for less first (#135, D-394, D-396).
	 *
	 * @since 1.7.0
	 *
	 * @param list<array{swap: Swap, change: int}>                                                                                                                                                                                                                                                                                                           $swaps   The swaps, each with what it does to the total.
	 * @param array<int, array{name: string, url: string, price: string, stock: string, stock_class: string, image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, rating?: array{average: float, count: int}|null}> $cards The cards.
	 * @param Amounts                                                                                                                                                                                                                                                                                                                                        $amounts Writes an amount as the shop does.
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
