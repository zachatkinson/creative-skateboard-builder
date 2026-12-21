<?php
/**
 * The builds' lead time and returns notice after an email's order table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Words\AssemblyWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * After an email's order table: each assembled build's lead time and returns notice, as the shopper read them at the
 * review, each said once (the second pass's ADMIN-1, D-1583). The days a build's own graphic adds are said on the
 * deck's line from 1.11.0, not here (D-3253).
 *
 * @since 1.7.0 From 0.8.0 to 1.6.0, in `Order\EmailHooks`.
 */
final class EmailNotes {

	/**
	 * Print the notes. The shop's own emails keep the lead time, the promise its workshop keeps, and leave out the
	 * returns notice, which is said to the shopper (the options audit's E2, D-596).
	 *
	 * @since 1.7.0
	 *
	 * @since 1.10.0 `$graphics`: the days a build's own graphic adds (D-2817). No caller passes it from 1.11.0
	 *               (D-3253); it stays, as 1.12.0's code calls this method across an update with the same arguments
	 *               (D-208, D-1614, D-3918).
	 *
	 * @param mixed                 $order    The order.
	 * @param mixed                 $admin    Whether the email goes to the shop.
	 * @param mixed                 $plain    Whether the email is plain text.
	 * @param array<string, string> $graphics The sentence that says the days a build's own graphic adds, by the
	 *                                        build's ID; empty from 1.11.0, as the deck's line says them.
	 */
	public static function after( mixed $order, mixed $admin, mixed $plain, array $graphics = array() ): void {
		if ( $order instanceof WC_Order ) {
			$notes = array_map( static fn( $build ): array => NotesWithGraphic::of( $build->notes, $graphics[ $build->id ] ?? '' ), OrderLines::read( $order )->builds );
			$text  = EmailNotesText::of( self::sentences( $notes, true === $admin ), true === $plain );
			echo true === $plain ? wp_kses( $text, array() ) : $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escaped by EmailNotesText; plain text through wp_kses() with no tag allowed.
		}
	}

	/**
	 * What the builds' notes say, each once: the assembly time after its label, as the review says it (WALK-2, D-1804),
	 * and the returns notice as the shop wrote it.
	 *
	 * @since 1.7.0
	 *
	 * @param array<array-key, array<array-key, string>> $notes Each build's notes, by key: `lead_time`, `returns_notice`.
	 * @param bool                                       $shop  Whether the email goes to the shop, which is not told the
	 *                                                          returns notice.
	 * @return list<string>
	 */
	public static function sentences( array $notes, bool $shop ): array {
		$said = array();
		foreach ( $notes as $build ) {
			foreach ( $build as $key => $note ) {
				if ( 'returns_notice' === $key && $shop ) {
					continue;
				}
				$text = 'lead_time' === $key ? AssemblyWords::said( $note ) : $note;
				if ( '' !== $text ) {
					$said[ $text ] = $text;
				}
			}
		}
		return array_values( $said );
	}
}
