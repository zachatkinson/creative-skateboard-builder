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
