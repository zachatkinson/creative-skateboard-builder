<?php
/**
 * A saved build that changed since it was saved, as the panel before its review that offers the closest parts (spec: A
 * saved build that has changed, D-254; S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A saved build that changed since it was saved, as the panel before its review that offers the closest parts (spec: A
 * saved build that has changed, D-254).
 *
 * @since 1.7.0
 */
final class ReopenedView {

	/**
	 * What changed in a saved build since it was saved, in D-254's words: each changed pick with why and its closest
	 * fit, each new price then and now, and the totals. "Your build has changed" says them, and My builds' compare
	 * says them in each build's column (#136).
	 *
	 * @since 1.3.0
	 *
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string} $reopened What changed, as the answer says it.
	 * @return array{changes: list<array{slot: string, text: string, closest: string}>, prices: list<array{slot: string, text: string}>, totals: string}
	 */
	public static function changedWords( array $reopened ): array {
		$changes = array();
		foreach ( $reopened['changes'] as $change ) {
			$named     = '' === $change['name'] ? __( 'a part', 'creative-skateboard-builder' ) : $change['name'];
			$changes[] = array(
				'slot'    => $change['slot'],
				'text'    => match ( $change['reason'] ) {
					/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
					'gone'     => sprintf( __( '%1$s: %2$s is no longer in the shop.', 'creative-skateboard-builder' ), $change['label'], $named ),
					/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
					'sold_out' => sprintf( __( '%1$s: %2$s is sold out.', 'creative-skateboard-builder' ), $change['label'], $named ),
					/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
					default    => sprintf( __( '%1$s: %2$s no longer fits.', 'creative-skateboard-builder' ), $change['label'], $named ),
				},
				'closest' => null === $change['closest']
					? __( 'Nothing the shop has fits here, so this slot would be left for you to choose again.', 'creative-skateboard-builder' )
					/* translators: %s: a part's name. */
					: sprintf( __( 'Closest fit: %s', 'creative-skateboard-builder' ), $change['closest']['name'] ),
			);
		}
		$prices = array();
		foreach ( $reopened['prices'] as $price ) {
			$prices[] = array(
				'slot' => $price['slot'],
				/* translators: 1: a part's name, such as Independent 149 trucks. 2: its price when the build was saved. 3: its price now. */
				'text' => sprintf( __( '%1$s: %2$s when you saved, %3$s now', 'creative-skateboard-builder' ), $price['name'], $price['then'], $price['now'] ),
			);
		}
		return array(
			'changes' => $changes,
			'prices'  => $prices,
			'totals'  => null === $reopened['then']
				/* translators: %s: the build's total now. */
				? sprintf( __( 'Total now: %s', 'creative-skateboard-builder' ), $reopened['now'] )
				/* translators: 1: the build's total when it was saved. 2: its total now. */
				: sprintf( __( 'Total: %1$s when you saved, %2$s now', 'creative-skateboard-builder' ), $reopened['then'], $reopened['now'] ),
		);
	}

	/**
	 * The view of a saved build that changed since it was saved, as "Your build has changed" before the review (spec: A
	 * saved build that has changed, D-254): the change panel, each changed part named with why and its closest fit,
	 * each new price then and now, the totals, then Use these, which takes the closest parts to the review, and Choose
	 * myself, which opens the first changed step.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed>                                                                                                                                                                                                                                                                                                         $view     The view of the build with the closest parts in place, at the review.
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string, picks: array<string, int>, first: string} $reopened What changed, as the answer says it.
	 * @param State                                                                                                                                                                                                                                                                                                                        $state    The build's state.
	 * @param bool|null                                                                                                                                                                                                                                                                                                                    $assembly Assembly, as saved.
	 * @return array<string, mixed>
	 */
	public static function reopened( array $view, array $reopened, State $state, ?bool $assembly ): array {
		$words = self::changedWords( $reopened );
		$items = array();
		foreach ( $words['changes'] as $change ) {
			$items[] = array(
				'key'     => $change['slot'],
				'text'    => $change['text'],
				'reasons' => array(),
				'closest' => $change['closest'],
			);
		}
		$prices            = array_map( static fn( array $price ): array => array( 'text' => $price['text'] ), $words['prices'] );
		$totals            = $words['totals'];
		$slots             = $state->kit->slots;
		$kept              = array_diff_key( $reopened['picks'], array_flip( array_column( $reopened['changes'], 'slot' ) ) );
		$use               = new BuildLink( $reopened['picks'], null, State::REVIEW, $assembly );
		$self              = new BuildLink( $kept, null, $reopened['first'], $assembly );
		$heading           = __( 'Your build has changed', 'creative-skateboard-builder' );
		$view['changes']   = array(
			'heading'    => $heading,
			'keptHead'   => '',
			'hasKept'    => false,
			'kept'       => array(),
			'goneHead'   => __( 'Changed since you saved it', 'creative-skateboard-builder' ),
			'hasItems'   => array() !== $items,
			'items'      => $items,
			'pricesHead' => __( 'New prices', 'creative-skateboard-builder' ),
			'hasPrices'  => array() !== $prices,
			'prices'     => $prices,
			'hasTotals'  => true,
			'totals'     => $totals,
			'use'        => array(
				'fields' => FormFields::flat( $use->query( $slots ) ),
				'text'   => __( 'Use these', 'creative-skateboard-builder' ),
			),
			'undo'       => array(
				'fields' => FormFields::flat( $self->query( $slots ) ),
				'text'   => __( 'Choose myself', 'creative-skateboard-builder' ),
			),
		);
		$view['isStep']    = false;
		$view['isReview']  = false;
		$view['isChanges'] = true;
		$view['status']    = $heading;
		return $view;
	}
}
