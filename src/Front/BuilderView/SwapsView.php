<?php
/**
 * The smart swaps (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Fit\SwapKind;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\SwapWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The smart swaps.
 *
 * The same board for less at the review's top, each slot's swap on its row and card, and after a swap what it changed
 * with its Undo.
 *
 * @since 1.7.0
 */
final class SwapsView {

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
				'id'   => SwapKind::Board->value === $kind ? $board['id'] : 'cbuild-swap-' . $slot . '-' . $kind,
				'url'  => $url( $to->undoing( $link->picks ) ),
				'text' => SwapWords::swap( $kind, $name, Cast::int( $change['amount'] ?? null ), Cast::str( $change['text'] ?? null ) ),
			);
			if ( SwapKind::Board->value === $kind ) {
				$board = array( 'shown' => true ) + $control;
			} else {
				$slots[ $slot ][] = $control;
			}
		}
		return array(
			'board'   => $board,
			'slots'   => $slots,
			'swapped' => self::swapped( $state, $link, $here, $url, $label ),
		);
	}

	/**
	 * After a swap, what it changed: each slot of the kit whose pick the Undo would put back, and the Undo.
	 *
	 * @param State                       $state The build's state.
	 * @param BuildLink                   $link  The address of what is shown.
	 * @param BuildLink                   $here  The address at the step shown.
	 * @param callable(BuildLink): string $url   Makes an address.
	 * @param callable(string): string    $label A slot's label.
	 * @return array{shown: bool, text: string, undo: array{url: string, text: string}}
	 */
	private static function swapped( State $state, BuildLink $link, BuildLink $here, callable $url, callable $label ): array {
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
			'shown' => array() !== $changed,
			'text'  => array() === $changed ? '' : SwapWords::swapped( $changed ),
			'undo'  => array(
				'url'  => array() === $changed ? '' : $url( $back ),
				'text' => __( 'Undo swap', 'creative-skateboard-builder' ),
			),
		);
	}
}
