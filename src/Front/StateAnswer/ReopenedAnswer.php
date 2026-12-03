<?php
/**
 * A saved build as it reopens.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Service\Reopened;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries a saved build as it reopens, for "Your build has changed" (D-254, S3-8).
 *
 * @since 1.7.0
 */
final class ReopenedAnswer {
	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartCards $cards What a card shows of a part.
	 * @param Money     $money Writes an amount as the shop does.
	 * @param Kits      $kits  The shop's kits, for the currency's decimals.
	 */
	public function __construct( private PartCards $cards, private Money $money, private Kits $kits ) {}

	/**
	 * A saved build as it reopens, for "Your build has changed" (D-254): each pick that changed with its reason and
	 * the closest part in its place, each part kept whose price changed, then and now, and the totals.
	 *
	 * @since 1.7.0 From 1.0.0 to 1.6.0, `StateAnswer::reopened()`.
	 *
	 * @param Reopened $reopened What changed.
	 * @return array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string, picks: array<string, int>, first: string}
	 */
	public function of( Reopened $reopened ): array {
		$state = $reopened->state;
		$ids   = array_column( $reopened->prices, 'part' );
		foreach ( $reopened->check->changes as $change ) {
			$ids[] = $change->was;
			if ( null !== $change->closest ) {
				$ids[] = $change->closest;
			}
		}
		$cards    = $this->cards->cards( array_values( array_unique( $ids ) ) );
		$decimals = $this->kits->decimals();
		$label    = static fn( string $slot ): string => OwnerWords::label( $state->kit->slots->get( $slot )->label ?? $slot, $slot, $state->id );
		$changes  = array();
		foreach ( $reopened->check->changes as $change ) {
			$changes[] = array(
				'slot'    => $change->slot,
				'label'   => $label( $change->slot ),
				'was'     => $change->was,
				'name'    => $cards[ $change->was ]['name'] ?? '',
				'reason'  => $change->reason->value,
				'closest' => null === $change->closest ? null : array(
					'id'   => $change->closest,
					'name' => $cards[ $change->closest ]['name'] ?? '',
				),
			);
		}
		$prices = array();
		foreach ( $reopened->prices as $price ) {
			$prices[] = array(
				'slot'  => $price['slot'],
				'label' => $label( $price['slot'] ),
				'part'  => $price['part'],
				'name'  => $cards[ $price['part'] ]['name'] ?? '',
				'then'  => $this->money->text( $price['then'], $decimals ),
				'now'   => $this->money->text( $price['now'], $decimals ),
			);
		}
		return array(
			'changes' => $changes,
			'prices'  => $prices,
			'then'    => null === $reopened->then ? null : $this->money->text( $reopened->then, $decimals ),
			'now'     => $this->money->text( $state->quote->total, $decimals ),
			'picks'   => $reopened->check->picks,
			'first'   => $reopened->check->changes[0]->slot ?? ( $reopened->prices[0]['slot'] ?? State::REVIEW ),
		);
	}
}
