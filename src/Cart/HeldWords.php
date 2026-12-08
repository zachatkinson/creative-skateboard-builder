<?php
/**
 * What the cart says of the builds it held back.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sentences the cart says when it looks itself over: one where lines of an unfinished build were taken out, then
 * each refused build's. The classic cart's notices (`LineHooks`) and the Store API's answer (`HeldSentences`) each
 * wrote them; D-2012 keeps their looks apart, not their words (the 1.9.0 release audit's COH-B4-3, D-2343). A class of
 * its own, as both shipped in 1.8.0 (D-1612).
 *
 * @since 1.9.0
 */
final class HeldWords {

	/**
	 * The sentences, in the cart's order.
	 *
	 * @since 1.9.0
	 *
	 * @param Refusals                          $refusals Puts a refusal in words.
	 * @param int                               $dropped  How many lines of unfinished builds were taken out.
	 * @param list<array{Verdict, int, string}> $refused  Each refused build's verdict, kit product ID and name.
	 * @return list<string>
	 */
	public static function sentences( Refusals $refusals, int $dropped, array $refused ): array {
		$sentences = 0 < $dropped ? array( RefusalWords::refusal( CartRefusal::BuildIncomplete ) ) : array();
		foreach ( $refused as [ $verdict, $kit, $name ] ) {
			$sentences = array( ...$sentences, ...$refusals->held( $kit, $name, $verdict ) );
		}
		return $sentences;
	}
}
