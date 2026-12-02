<?php
/**
 * What changed since a build was saved or a pick was made, and the swaps the builder offers for it (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What changed since a build was saved or a pick was made, and the swaps the builder offers for it (S14-1, D-1142).
 *
 * @since 1.7.0
 */
final class ChangesView {

	/**
	 * The change panel (spec: A change that breaks later picks): what is kept, what no longer fits and the closest
	 * part that does, with where "Use these" and "Undo" go.
	 *
	 * @param State                               $state   The build's state.
	 * @param array<string, mixed>                $changes The answer's change list, or none.
	 * @param BuildLink                           $link    The address of what is shown.
	 * @param array<string, array<string, mixed>> $lines   The total's lines, by slot.
	 * @param callable(string): string            $label   A slot's label.
	 * @return array<string, mixed>
	 */
	public static function changes( State $state, array $changes, BuildLink $link, array $lines, callable $label ): array {
		$kept  = array();
		$items = array();
		foreach ( Cast::strings( $changes['kept'] ?? null ) as $slot ) {
			/* translators: 1: a slot's label, such as Bearings. 2: a part's name. */
			$kept[] = array( 'text' => sprintf( __( '%1$s: %2$s', 'creative-skateboard-builder' ), $label( $slot ), Cast::str( $lines[ $slot ]['name'] ?? null ) ) );
		}
		foreach ( Cast::items( $changes['changes'] ?? null ) as $change ) {
			$change  = Cast::map( $change );
			$closest = Cast::map( $change['closest'] ?? null );
			$reasons = array();
			foreach ( Cast::items( $change['messages'] ?? null ) as $message ) {
				$reasons[] = array( 'text' => Cast::str( Cast::map( $message )['text'] ?? null ) );
			}
			$items[] = array(
				'key'     => Cast::str( $change['slot'] ?? null ),
				/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
				'text'    => sprintf( __( '%1$s: %2$s no longer fits.', 'creative-skateboard-builder' ), Cast::str( $change['label'] ?? null ), Cast::str( $change['name'] ?? null ) ),
				'reasons' => $reasons,
				'closest' => array() === $closest
					? __( 'Nothing the shop has fits here, so this slot would be left for you to choose again.', 'creative-skateboard-builder' )
					/* translators: %s: a part's name. */
					: sprintf( __( 'Closest fit: %s', 'creative-skateboard-builder' ), Cast::str( Cast::map( $closest['card'] ?? null )['name'] ?? null ) ),
			);
		}
		// Use these: the proposed build, on the step asked for. Undo: the picks as they were, on the step that changed.
		$proposed = array();
		foreach ( Cast::items( $changes['proposed'] ?? null ) as $pick ) {
			$pick = Cast::map( $pick );
			$proposed[ Cast::str( $pick['slot'] ?? '' ) ] = Cast::int( $pick['part'] ?? null );
		}
		$was     = $link->was ?? array();
		$changed = $state->step;
		foreach ( $state->kit->slots->keys() as $key ) {
			if ( ( $link->picks[ $key ] ?? null ) !== ( $was[ $key ] ?? null ) ) {
				$changed = $key;
				break;
			}
		}
		$use  = new BuildLink( $proposed, null, $link->step, $link->assembly, $link->preset, replace: $link->replace, none: $link->none );
		$undo = new BuildLink( $was, null, $changed, $link->assembly, $link->preset, replace: $link->replace, none: $link->none );
		$none = array() === $changes;
		return array(
			'heading'    => __( 'This change affects parts you chose', 'creative-skateboard-builder' ),
			'keptHead'   => __( 'Kept', 'creative-skateboard-builder' ),
			'hasKept'    => array() !== $kept,
			'kept'       => $kept,
			'goneHead'   => __( 'No longer fits', 'creative-skateboard-builder' ),
			'hasItems'   => true,
			'items'      => $items,
			// A saved build reopened says its new prices and totals here (D-254); a change made now has none.
			'pricesHead' => __( 'New prices', 'creative-skateboard-builder' ),
			'hasPrices'  => false,
			'prices'     => array(),
			'hasTotals'  => false,
			'totals'     => '',
			// Buttons in GET forms, not links (spec: Without JavaScript; SEO and sharing): a crawler never enters a state.
			'use'        => array(
				'fields' => $none ? array() : FormFields::flat( $use->query( $state->kit->slots ) ),
				'text'   => __( 'Use these', 'creative-skateboard-builder' ),
			),
			'undo'       => array(
				'fields' => $none ? array() : FormFields::flat( $undo->query( $state->kit->slots ) ),
				'text'   => __( 'Undo', 'creative-skateboard-builder' ),
			),
		);
	}
}
