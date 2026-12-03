<?php
/**
 * The lines other plugins put under the total.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks other plugins for the lines under a build's total, through `cbuild_summary_notes`, as plain text (S3-8).
 *
 * @since 1.7.0
 */
final class SummaryNotes {
	/**
	 * The lines other plugins put under the total (spec: The total), as plain text.
	 *
	 * @since 1.7.0
	 *
	 * @param State $state    The build's state.
	 * @param int   $decimals How many decimals the minor unit is.
	 * @return list<string>
	 */
	public static function of( State $state, int $decimals ): array {
		$parts = array();
		foreach ( $state->quote->lines as $line ) {
			$parts[ $line->slot ] = $line->part;
		}
		/**
		 * Filter the lines shown under a build's total in the builder: the points a build earns, or a word to a
		 * signed-in dealer. Each is a sentence in the language of the request, shown as plain text, and the builder
		 * shows the first six. The answer is not cached, and it is given on every pick, so it has to be quick.
		 *
		 * @since 0.6.0
		 *
		 * @param list<string>                                                                          $notes   The lines so far: none.
		 * @param array{kit: int, parts: array<string, int>, assembly: bool, total: int, decimals: int} $context The kit product's ID; the parts the total counts, slot key to part ID; whether the shop assembles the build; and the build's total in whole minor units, with how many decimals that is.
		 */
		$said  = apply_filters(
			'cbuild_summary_notes',
			array(),
			array(
				'kit'      => $state->id,
				'parts'    => $parts,
				'assembly' => $state->quote->assembly,
				'total'    => $state->quote->total,
				'decimals' => $decimals,
			)
		);
		$notes = array();
		foreach ( is_array( $said ) ? $said : array() as $note ) {
			// WordPress trims what it strips.
			$note = is_string( $note ) ? wp_strip_all_tags( $note ) : '';
			if ( '' !== $note ) {
				$notes[] = $note;
			}
		}
		return array_slice( $notes, 0, StateAnswer::NOTES );
	}
}
