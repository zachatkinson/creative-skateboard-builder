<?php
/**
 * The panel that says which picks a change, or the time since a build was saved, has left behind (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The panel that says which picks a change, or the time since a build was saved, has left behind.
 *
 * One panel serves both (spec: A change that breaks later picks; A saved build that has changed, D-254): each pick
 * left behind with why and its closest fit, then a button to take the closest parts and one to go back.
 *
 * @since 1.7.0
 */
final class ChangesView {

	/**
	 * The change panel after a pick (spec: A change that breaks later picks): what is kept, what no longer fits and
	 * the closest part that does, with where "Use these" and "Undo" go.
	 *
	 * @param State                               $state   The build's state.
	 * @param array<string, mixed>                $changes The answer's change list, or none.
	 * @param BuildLink                           $link    The address of what is shown.
	 * @param array<string, array<string, mixed>> $lines   The total's lines, by slot.
	 * @param callable(string): string            $label   A slot's label.
	 * @return array<string, mixed>
	 */
	public static function changes( State $state, array $changes, BuildLink $link, array $lines, callable $label ): array {
		$kept = array();
		foreach ( Cast::strings( $changes['kept'] ?? null ) as $slot ) {
			/* translators: 1: a slot's label, such as Bearings. 2: a part's name. */
			$kept[] = array( 'text' => sprintf( __( '%1$s: %2$s', 'creative-skateboard-builder' ), $label( $slot ), Cast::str( $lines[ $slot ]['name'] ?? null ) ) );
		}
		$items = array();
		foreach ( Cast::items( $changes['changes'] ?? null ) as $change ) {
			$change  = Cast::map( $change );
			$closest = Cast::map( $change['closest'] ?? null );
			$reasons = array();
			foreach ( Cast::items( $change['messages'] ?? null ) as $message ) {
				$reasons[] = array( 'text' => Cast::str( Cast::map( $message )['text'] ?? null ) );
			}
			$items[] = array(
				'key'     => Cast::str( $change['slot'] ?? null ),
				'text'    => self::reason( 'fit', Cast::str( $change['label'] ?? null ), Cast::str( $change['name'] ?? null ) ),
				'reasons' => $reasons,
				'closest' => self::closest( array() === $closest ? null : Cast::str( Cast::map( $closest['card'] ?? null )['name'] ?? null ) ),
			);
		}
		[ $use, $undo ] = array() === $changes ? array( array(), array() ) : self::moves( $state, $changes, $link );
		return self::panel( false, $kept, $items, array(), '', $use, $undo );
	}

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
			$changes[] = array(
				'slot'    => $change['slot'],
				'text'    => self::reason( $change['reason'], $change['label'], $change['name'] ),
				'closest' => self::closest( $change['closest']['name'] ?? null ),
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
		$slots             = $state->kit->slots;
		$kept              = array_diff_key( $reopened['picks'], array_flip( array_column( $reopened['changes'], 'slot' ) ) );
		$use               = new BuildLink( $reopened['picks'], null, State::REVIEW, $assembly );
		$self              = new BuildLink( $kept, null, $reopened['first'], $assembly );
		$view['changes']   = self::panel( true, array(), $items, $prices, $words['totals'], FormFields::flat( $use->query( $slots ) ), FormFields::flat( $self->query( $slots ) ) );
		$view['isStep']    = false;
		$view['isReview']  = false;
		$view['isChanges'] = true;
		$view['status']    = $view['changes']['heading'];
		return $view;
	}

	/**
	 * Where "Use these" and "Undo" go: the proposed build, on the step asked for, and the picks as they were, on the
	 * step that changed.
	 *
	 * @param State                $state   The build's state.
	 * @param array<string, mixed> $changes The answer's change list.
	 * @param BuildLink            $link    The address of what is shown.
	 * @return array{0: list<array{name: string, value: string}>, 1: list<array{name: string, value: string}>}
	 */
	private static function moves( State $state, array $changes, BuildLink $link ): array {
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
		return array( FormFields::flat( $use->query( $state->kit->slots ) ), FormFields::flat( $undo->query( $state->kit->slots ) ) );
	}

	/**
	 * Why a pick was left behind, in a sentence with its slot and its part. The change list after a pick and a saved
	 * build that changed both say it here, so their words cannot drift apart (S3-11, D-1143).
	 *
	 * @param string $reason `gone`, `sold_out`, or anything else for no longer fitting.
	 * @param string $label  The slot's label, such as Wheels.
	 * @param string $name   The part's name, or empty.
	 */
	private static function reason( string $reason, string $label, string $name ): string {
		if ( '' === $name ) {
			return self::unnamed( $reason, $label );
		}
		return match ( $reason ) {
			/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
			'gone'     => sprintf( __( '%1$s: %2$s is no longer in the shop.', 'creative-skateboard-builder' ), $label, $name ),
			/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
			'sold_out' => sprintf( __( '%1$s: %2$s is sold out.', 'creative-skateboard-builder' ), $label, $name ),
			/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
			default    => sprintf( __( '%1$s: %2$s no longer fits.', 'creative-skateboard-builder' ), $label, $name ),
		};
	}

	/**
	 * Why a pick with no name was left behind: a sentence of its own for each reason, as `RefusalWords::problem()` says a
	 * part chosen, not "a part" in the named sentence's slot (S11-10, D-1143).
	 *
	 * @param string $reason `gone`, `sold_out`, or anything else for no longer fitting.
	 * @param string $label  The slot's label, such as Wheels.
	 */
	private static function unnamed( string $reason, string $label ): string {
		return match ( $reason ) {
			/* translators: %s: a slot's label, such as Wheels. */
			'gone'     => sprintf( __( '%s: the part chosen is no longer in the shop.', 'creative-skateboard-builder' ), $label ),
			/* translators: %s: a slot's label, such as Wheels. */
			'sold_out' => sprintf( __( '%s: the part chosen is sold out.', 'creative-skateboard-builder' ), $label ),
			/* translators: %s: a slot's label, such as Trucks. */
			default    => sprintf( __( '%s: the part chosen no longer fits.', 'creative-skateboard-builder' ), $label ),
		};
	}

	/**
	 * What a pick left behind is offered instead.
	 *
	 * @param string|null $name The closest part that fits, or null where nothing the shop has fits.
	 */
	private static function closest( ?string $name ): string {
		return null === $name
			? __( 'Nothing the shop has fits here, so this slot would be left for you to choose again.', 'creative-skateboard-builder' )
			/* translators: %s: a part's name. */
			: sprintf( __( 'Closest fit: %s', 'creative-skateboard-builder' ), $name );
	}

	/**
	 * The panel. After a pick it has a Kept list and goes back by Undo; a saved build that changed has new prices and
	 * totals instead, and goes back by Choose myself.
	 *
	 * @param bool                                     $saved  Whether the build changed since it was saved, not by a pick.
	 * @param list<array{text: string}>                $kept   The picks kept.
	 * @param list<array<string, mixed>>               $items  Each pick left behind.
	 * @param list<array{text: string}>                $prices Each new price.
	 * @param string                                   $totals The totals then and now.
	 * @param list<array{name: string, value: string}> $take    Use these's fields.
	 * @param list<array{name: string, value: string}> $undo   The way back's fields.
	 * @return array<string, mixed>
	 */
	private static function panel( bool $saved, array $kept, array $items, array $prices, string $totals, array $take, array $undo ): array {
		return array(
			'heading'    => $saved ? __( 'Your build has changed', 'creative-skateboard-builder' ) : __( 'This change affects parts you chose', 'creative-skateboard-builder' ),
			'keptHead'   => $saved ? '' : __( 'Kept', 'creative-skateboard-builder' ),
			'hasKept'    => array() !== $kept,
			'kept'       => $kept,
			'goneHead'   => $saved ? __( 'Changed since you saved it', 'creative-skateboard-builder' ) : __( 'No longer fits', 'creative-skateboard-builder' ),
			'hasItems'   => ! $saved || array() !== $items,
			'items'      => $items,
			// A saved build reopened says its new prices and totals here (D-254); a change made now has none.
			'pricesHead' => __( 'New prices', 'creative-skateboard-builder' ),
			'hasPrices'  => array() !== $prices,
			'prices'     => $prices,
			'hasTotals'  => $saved,
			'totals'     => $totals,
			// Buttons in GET forms, not links (spec: Without JavaScript; SEO and sharing): a crawler never enters a state.
			'use'        => array(
				'fields' => $take,
				'text'   => __( 'Use these', 'creative-skateboard-builder' ),
			),
			'undo'       => array(
				'fields' => $undo,
				'text'   => $saved ? __( 'Choose myself', 'creative-skateboard-builder' ) : __( 'Undo', 'creative-skateboard-builder' ),
			),
		);
	}
}
