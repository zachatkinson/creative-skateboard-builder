<?php
/**
 * A build's notes after an email's order table, with the days its own graphic adds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An email said "Assembly time: Two business days" of a build whose deck waits 21 days for its print (the 1.10.0
 * walkthrough's D-2). The days the shopper's own graphic adds are said after the build's assembly time, as the review
 * says them, and first where the build has none (D-2817). A class of its own, since `EmailNotes` shipped before it
 * (D-1351).
 *
 * @since 1.10.0
 */
final class NotesWithGraphic {

	/**
	 * A build's notes with the days its own graphic adds; the notes as they are for a build with no graphic to print.
	 *
	 * @since 1.10.0
	 * @api Nothing of this release calls it: the days moved to the deck's line in 1.11.0 (D-3253), and 1.13.0's
	 *      `EmailNotes::after()` drops the parameter that was always empty (W4-12, D-3918). 1.12.0's `EmailNotes`
	 *      calls it, and a request that began on 1.12.0 still runs it (D-208).
	 *
	 * @param array<array-key, string> $notes   The build's notes, by key: `lead_time`, `returns_notice`.
	 * @param string                   $graphic The sentence that says the days, or empty.
	 * @return array<array-key, string>
	 */
	public static function of( array $notes, string $graphic ): array {
		if ( '' === $graphic ) {
			return $notes;
		}
		return array_intersect_key( $notes, array( 'lead_time' => '' ) ) + array( 'graphic_lead' => $graphic ) + $notes;
	}
}
