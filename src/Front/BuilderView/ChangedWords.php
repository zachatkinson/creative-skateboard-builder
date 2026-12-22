<?php
/**
 * What changed in a build, in words (C-6, D-1282).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedReason;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What changed in a build, in words.
 *
 * Each pick left behind with why and its closest fit, each new price then and now, and the totals: the change panel
 * after a pick, "Your build has changed" and My builds' compare all say them here (S3-11, #136).
 *
 * @since 1.7.0
 */
final class ChangedWords {

	/**
	 * What changed in a saved build since it was saved, in D-254's words: each changed pick with why and its closest
	 * fit, each new price then and now, and the totals. "Your build has changed" says them, and My builds' compare
	 * says them in each build's column (#136).
	 *
	 * @since 1.7.0 From 1.3.0, `BuilderView::changedWords()`.
	 *
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string} $reopened What changed, as the answer says it.
	 * @return array{changes: list<array{slot: string, text: string, closest: string}>, prices: list<array{slot: string, text: string}>, totals: string}
	 */
	public static function of( array $reopened ): array {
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
				? sprintf( /* translators: %s: the build's total now. */ __( 'Total now: %s', 'creative-skateboard-builder' ), $reopened['now'] )
				: sprintf( /* translators: 1: the build's total when it was saved. 2: its total now. */ __( 'Total: %1$s when you saved, %2$s now', 'creative-skateboard-builder' ), $reopened['then'], $reopened['now'] ),
		);
	}

	/**
	 * Why a pick was left behind, in a sentence with its slot and its part. The change list after a pick and a saved
	 * build that changed both say it here, so their words cannot drift apart (S3-11, D-1143).
	 *
	 * @param string $reason `gone`, `sold_out`, or anything else for no longer fitting.
	 * @param string $label  The slot's label, such as Wheels.
	 * @param string $name   The part's name, or empty.
	 */
	public static function reason( string $reason, string $label, string $name ): string {
		if ( '' === $name ) {
			return self::unnamed( $reason, $label );
		}
		return match ( $reason ) {
			/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
			SavedReason::Gone->value    => sprintf( __( '%1$s: %2$s is no longer in the shop.', 'creative-skateboard-builder' ), $label, $name ),
			/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
			SavedReason::SoldOut->value => sprintf( __( '%1$s: %2$s is sold out.', 'creative-skateboard-builder' ), $label, $name ),
			/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
			default                     => sprintf( __( '%1$s: %2$s no longer fits.', 'creative-skateboard-builder' ), $label, $name ),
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
			SavedReason::Gone->value    => sprintf( __( '%s: the part chosen is no longer in the shop.', 'creative-skateboard-builder' ), $label ),
			/* translators: %s: a slot's label, such as Wheels. */
			SavedReason::SoldOut->value => sprintf( __( '%s: the part chosen is sold out.', 'creative-skateboard-builder' ), $label ),
			/* translators: %s: a slot's label, such as Trucks. */
			default                     => sprintf( __( '%s: the part chosen no longer fits.', 'creative-skateboard-builder' ), $label ),
		};
	}

	/**
	 * What a pick left behind is offered instead.
	 *
	 * @param string|null $name The closest part that fits, or null where nothing the shop has fits.
	 */
	public static function closest( ?string $name ): string {
		return null === $name
			? __( 'Nothing the shop has fits here, so this slot would be left for you to choose again.', 'creative-skateboard-builder' )
			: sprintf( /* translators: %s: a part's name. */ __( 'Closest fit: %s', 'creative-skateboard-builder' ), $name );
	}
}
