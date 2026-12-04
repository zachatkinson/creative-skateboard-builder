<?php
/**
 * What the Store API's cart says of the builds the shop would no longer sell as they are.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Front\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Front\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The classic cart's notices of a cart check, read together as one message for the Cart block, which shows one notice
 * a code (Cowork's 1.7.0 review, F2, #240, D-2007): a build that came apart first, then each refused build's sentences
 * in the cart's order.
 *
 * @since 1.8.0
 */
final class HeldSentences {

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Refusals $refusals Puts a refusal in words.
	 */
	public function __construct( private Refusals $refusals ) {}

	/**
	 * The message and the problems.
	 *
	 * @since 1.8.0
	 *
	 * @param int                               $dropped How many builds that came apart were taken out.
	 * @param list<array{Verdict, int, string}> $refused Each refused build's verdict, kit product ID and name, in the
	 *                                                   cart's order.
	 * @return array{string, list<array{code: string, slot: string, part: int|null}>}
	 */
	public function said( int $dropped, array $refused ): array {
		$sentences = 0 < $dropped ? array( RefusalWords::refusal( CartRefusal::BuildIncomplete ) ) : array();
		$problems  = array();
		foreach ( $refused as [ $verdict, $kit, $name ] ) {
			$sentences = array( ...$sentences, ...$this->refusals->held( $kit, $name, $verdict ) );
			$problems  = array( ...$problems, ...Refusals::problems( $verdict ) );
		}
		return array( ListWords::sentencesOf( $sentences ), $problems );
	}
}
