<?php
/**
 * The build's total, as the answer carries it.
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
 * Carries a build's total, each line's amounts with the shop's way of writing them (spec: The total; S3-8).
 *
 * @since 1.7.0
 *
 * @phpstan-import-type Card from \CreativeBranding\SkateboardBuilder\Port\PartCards
 */
final class TotalAnswer {
	/**
	 * The total, line by line.
	 *
	 * @since 1.7.0
	 *
	 * @param State            $state   The build's state.
	 * @param array<int, Card> $cards The cards.
	 * @param Amounts          $amounts Writes an amount as the shop does.
	 * @return array<string, mixed>
	 */
	public static function of( State $state, array $cards, Amounts $amounts ): array {
		$lines = array();
		foreach ( $state->quote->lines as $line ) {
			$lines[] = array(
				'slot'     => $line->slot,
				'part'     => $line->part,
				'name'     => $cards[ $line->part ]['name'] ?? '',
				'quantity' => $line->quantity,
				'price'    => $amounts->of( $line->price ),
				'charged'  => $amounts->of( $line->charged ),
				'total'    => $amounts->of( $line->total ),
			);
		}
		return array(
			'lines'    => $lines,
			'parts'    => $amounts->of( $state->quote->parts ),
			'saved'    => $amounts->of( $state->quote->saved ),
			'assembly' => $state->quote->assembly,
			'fee'      => $amounts->of( $state->quote->fee ),
			'total'    => $amounts->of( $state->quote->total ),
			// The board with each recommendation in it, while one fills a slot (D-213).
			'estimate' => null === $state->estimate ? null : $amounts->of( $state->estimate->total ),
		);
	}
}
