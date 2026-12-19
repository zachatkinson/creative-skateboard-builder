<?php
/**
 * The shelf's chips, a group a facet, with the brand row's N more and the phone's Filters button (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shelf's chips, a group a facet, with the brand row's N more and the phone's Filters button.
 *
 * @since 1.7.0
 */
final class ChipsView {

	/**
	 * The chips, a group a facet, each chip a checkbox of the step's GET form with how many it lists.
	 *
	 * @param array<string, mixed> $shelf The answer's shelf.
	 * @param string               $slot  The step's slot.
	 * @return list<array<string, mixed>>
	 */
	public static function chips( array $shelf, string $slot ): array {
		$groups = array();
		foreach ( Cast::items( $shelf['chips'] ?? null ) as $group ) {
			$group  = Cast::map( $group );
			$name   = Cast::str( $group['name'] ?? null );
			$inputs = array();
			foreach ( Cast::items( $group['chips'] ?? null ) as $at => $chip ) {
				$chip     = Cast::map( $chip );
				$count    = Cast::int( $chip['count'] ?? null );
				$inputs[] = array(
					// Said with what the number counts, the parts it leaves: decks, wheels and so on (#84, UX-9, D-2058).
					/* translators: 1: a chip, such as a brand. 2: how many parts it leaves, such as 12. */
					'said'    => sprintf( _n( '%1$s, %2$s part', '%1$s, %2$s parts', $count, 'creative-skateboard-builder' ), Cast::str( $chip['label'] ?? null ), PlainNumber::of( $count ) ),
					'id'      => 'cbuild-chip-' . $slot . '-' . $name . '-' . $at,
					'name'    => LinkKeys::field( LinkKeys::CHIPS ) . '[' . $name . '][]',
					'value'   => Cast::str( $chip['value'] ?? null ),
					'text'    => Cast::str( $chip['label'] ?? null ),
					'count'   => PlainNumber::of( $count ),
					'checked' => Cast::bool( $chip['selected'] ?? null ),
				);
			}
			$groups[] = array(
				'key'    => $name,
				'legend' => Cast::str( $group['label'] ?? null ),
				'inputs' => $inputs,
				'more'   => self::rest( $slot, $name, count( $inputs ) ),
			);
		}
		return $groups;
	}

	/**
	 * The brand chips' "N more" (#98): on a desktop they sit in one row, and the button opens the rest in place. How
	 * many fit is the browser's to measure, so the button's words come for every count it may leave out, each through
	 * `_n()`, and the store picks the one it needs. Other groups wrap as they did.
	 *
	 * @param string $slot  The step's slot.
	 * @param string $name  The group's facet.
	 * @param int    $count How many chips the group has.
	 * @return array{shown: bool, id: string, texts: list<string>, fewer: string}
	 */
	private static function rest( string $slot, string $name, int $count ): array {
		$shown = Shelf::BRAND === $name;
		$texts = array();
		for ( $left = 1; $shown && $left <= $count; $left++ ) {
			/* translators: %s: how many more brands there are to filter by, such as 7. The button shows their chips. */
			$texts[] = sprintf( _n( '%s more brand', '%s more brands', $left, 'creative-skateboard-builder' ), PlainNumber::of( $left ) );
		}
		return array(
			'shown' => $shown,
			'id'    => 'cbuild-chips-' . $slot . '-' . $name,
			'texts' => $texts,
			'fewer' => __( 'Show fewer', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The Filters button's words: "Filters", and how many chips are chosen where any are.
	 *
	 * @param list<array<string, mixed>> $groups The chip groups, as the view gives them.
	 */
	public static function toggle( array $groups ): string {
		$chosen = 0;
		foreach ( $groups as $group ) {
			foreach ( Cast::items( $group['inputs'] ?? null ) as $chip ) {
				$chosen += true === ( Cast::map( $chip )['checked'] ?? null ) ? 1 : 0;
			}
		}
		if ( 0 === $chosen ) {
			return __( 'Filters', 'creative-skateboard-builder' );
		}
		/* translators: %s: how many filter choices are chosen, such as 2. */
		return sprintf( _n( 'Filters, %s chosen', 'Filters, %s chosen', $chosen, 'creative-skateboard-builder' ), PlainNumber::of( $chosen ) );
	}
}
