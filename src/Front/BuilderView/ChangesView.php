<?php
/**
 * What changed since a build was saved or a pick was made, and the swaps the builder offers for it (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\Words;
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

	/**
	 * What the status region says after a pick: the build, its total, and the estimate while there is one (D-213).
	 *
	 * @param string      $description The build in a sentence.
	 * @param string      $total       The total, as the shop writes money.
	 * @param string|null $estimate    The estimate, or null.
	 */
	public static function said( string $description, string $total, ?string $estimate ): string {
		if ( null === $estimate ) {
			/* translators: 1: the build in a sentence. 2: the build's total, such as $184.00. */
			return sprintf( __( '%1$s Total: %2$s.', 'creative-skateboard-builder' ), $description, $total );
		}
		/* translators: 1: the build in a sentence. 2: the build's total, such as $70.00. 3: the estimate for a complete board, such as $184.00. */
		return sprintf( __( '%1$s Total: %2$s. A complete board from about %3$s.', 'creative-skateboard-builder' ), $description, $total, $estimate );
	}

	/**
	 * Smart swaps (#135, D-397). Each is a link, so it works without the script: the build with the swap's parts in
	 * place, at the same step, carrying the picks before it, which its Undo puts back. The same board for less is one
	 * button at the review's top; each slot's are on its review row and its picked card. After a swap, a notice says
	 * what it swapped, with an Undo link to the picks before, until the next move.
	 *
	 * @param State                       $state  The build's state.
	 * @param array<string, mixed>        $answer The state's answer.
	 * @param BuildLink                   $link   The address of what is shown.
	 * @param callable(BuildLink): string $url    Makes an address.
	 * @param callable(string): string    $label  A slot's label.
	 * @return array{board: array{shown: bool, id: string, url: string, text: string}, slots: array<string, list<array{id: string, url: string, text: string}>>, swapped: array{shown: bool, text: string, undo: array{url: string, text: string}}}
	 */
	public static function swaps( State $state, array $answer, BuildLink $link, callable $url, callable $label ): array {
		$here  = $link->at( $state->step );
		$board = array(
			'shown' => false,
			'id'    => 'cbuild-swap-board',
			'url'   => '',
			'text'  => '',
		);
		$slots = array();
		foreach ( Cast::items( $answer['swaps'] ?? null ) as $swap ) {
			$swap   = Cast::map( $swap );
			$kind   = Cast::str( $swap['kind'] ?? null );
			$change = Cast::map( $swap['change'] ?? null );
			$to     = $here;
			$slot   = '';
			$name   = '';
			foreach ( Cast::items( $swap['parts'] ?? null ) as $part ) {
				$part = Cast::map( $part );
				$slot = Cast::str( $part['slot'] ?? null );
				$name = Cast::str( $part['name'] ?? null );
				$to   = $to->pick( $slot, Cast::int( $part['part'] ?? null ) );
			}
			$control = array(
				'id'   => 'board' === $kind ? $board['id'] : 'cbuild-swap-' . $slot . '-' . $kind,
				'url'  => $url( $to->undoing( $link->picks ) ),
				'text' => Words::swap( $kind, $name, Cast::int( $change['amount'] ?? null ), Cast::str( $change['text'] ?? null ) ),
			);
			if ( 'board' === $kind ) {
				$board = array( 'shown' => true ) + $control;
			} else {
				$slots[ $slot ][] = $control;
			}
		}
		// What the swap before changed: each slot of the kit whose pick the Undo would put back.
		$back    = $here;
		$changed = array();
		foreach ( $state->kit->slots->keys() as $slot ) {
			$was = $link->undo[ $slot ] ?? null;
			if ( null !== $was && ( $link->picks[ $slot ] ?? null ) !== $was ) {
				$changed[] = $label( $slot );
				$back      = $back->pick( $slot, $was );
			}
		}
		return array(
			'board'   => $board,
			'slots'   => $slots,
			'swapped' => array(
				'shown' => array() !== $changed,
				'text'  => array() === $changed ? '' : Words::swapped( $changed ),
				'undo'  => array(
					'url'  => array() === $changed ? '' : $url( $back ),
					'text' => __( 'Undo swap', 'creative-skateboard-builder' ),
				),
			),
		);
	}
}
