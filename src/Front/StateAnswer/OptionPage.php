<?php
/**
 * Which of a step's options the answer lists.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Picks which of a step's options the answer lists: those the address's filters match, those the shop can supply
 * first, a page of them, and the one the step counts (S3-8).
 *
 * @since 1.7.0
 */
final class OptionPage {

	/**
	 * How many options, and hidden parts, the route's answer lists for a step: 24 of each, as `schema/state.json` and
	 * HOOKS.md have said since 0.4.0, so a plugin that reads them is not handed more. The builder's own cards are the
	 * shelf's, 30 a page (D-244); the two differ on purpose (the options audit's M1, D-604).
	 *
	 * @since 1.7.0 From 0.4.0 to 1.6.0, `StateAnswer::SHOWN`.
	 */
	public const int SHOWN = 24;

	/**
	 * How many a page of a step's list is: SHOWN, or as many as the address has asked for since (C-73, D-1347).
	 *
	 * @since 1.7.0
	 *
	 * @param BuildLink $link The build's address.
	 */
	public static function size( BuildLink $link ): int {
		return max( self::SHOWN, $link->shown );
	}

	/**
	 * How many the next page shows, or null where the list ends on this one or the address may ask for no more.
	 *
	 * @since 1.7.0
	 *
	 * @param int $matching How many the list holds.
	 * @param int $page     How many this page is.
	 */
	public static function more( int $matching, int $page ): ?int {
		return $matching > $page && $page < BuildLink::MOST ? min( BuildLink::MOST, $page + self::SHOWN ) : null;
	}
	/**
	 * The options a step offers that match the address's brand and size, where it names them.
	 *
	 * @since 1.7.0
	 *
	 * @param string       $slot The step's slot.
	 * @param list<Option> $all  Every option the step offers.
	 * @param BuildLink    $link The address.
	 * @return list<Option>
	 */
	public static function matching( string $slot, array $all, BuildLink $link ): array {
		$matching = array();
		foreach ( $all as $shown ) {
			$size = SizeWords::size( $slot, $shown->part )['value'] ?? null;
			if ( in_array( $link->brand, array( '', $shown->part->brand ), true ) && in_array( $link->size, array( '', $size ), true ) ) {
				$matching[] = $shown;
			}
		}
		return $matching;
	}

	/**
	 * The options a list shows: those the shop can supply before those it cannot, the first page of them, and the
	 * one the step counts where the page does not hold it: it stands later, or a filter leaves it out.
	 *
	 * @since 1.7.0
	 *
	 * @param list<Option> $options The list, in the engine's order.
	 * @param Option|null  $counted The option the step counts, when it is one of the list's kind.
	 * @param int          $page    How many a page is.
	 * @return list<Option>
	 */
	public static function shown( array $options, ?Option $counted, int $page ): array {
		$here = array();
		$gone = array();
		foreach ( $options as $option ) {
			if ( $option->available() ) {
				$here[] = $option;
			} else {
				$gone[] = $option;
			}
		}
		$all   = array_merge( $here, $gone );
		$shown = array_slice( $all, 0, $page );
		if ( null !== $counted && ! in_array( $counted->part->id, array_map( static fn( Option $option ): int => $option->part->id, $shown ), true ) ) {
			$shown[] = $counted;
		}
		return $shown;
	}
}
