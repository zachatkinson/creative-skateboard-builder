<?php
/**
 * What the Store API's cart says of the builds the shop would no longer sell as they are.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\CartLine;
use CreativeBranding\SkateboardBuilder\Port\PartNames;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildLines;
use CreativeBranding\SkateboardBuilder\Service\Tidied;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;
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
 * It also decides which of the Store API's per-line checks says it (D-2012): the first refused build's kit line, or,
 * where none is refused, every kit line when a build came apart. The cart is looked over once for all its lines: the
 * look is kept while the cart's lines are as it left them, and forgotten as each REST request starts, so a cart of N
 * builds costs N re-checks a response, not N for each of its kit lines.
 *
 * @since 1.8.0
 */
final class HeldSentences {

	/**
	 * The last look over the cart, by what the cart's lines were once it was done.
	 *
	 * @var array{string, Tidied}|null
	 */
	private ?array $kept = null;

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Refusals              $refusals Puts a refusal in words.
	 * @param Closure(): BuildLines $lines    Builds the cart's service, when a kit's line is checked.
	 * @param Closure(): Cart       $cart     Builds the cart, whose lines the look is kept by.
	 * @param Closure(): PartNames  $names    Builds the names, when a refused build is said.
	 */
	public function __construct( private Refusals $refusals, private Closure $lines, private Closure $cart, private Closure $names ) {}

	/**
	 * What the Store API's check of a kit's line says, or null where it says nothing: on the first refused build's
	 * line, every refused build, after a build that came apart; on another kit's line, only a build that came apart.
	 *
	 * @since 1.8.0
	 *
	 * @param string $key The kit's line's cart key.
	 */
	public function refusal( string $key ): ?HeldRefusal {
		$cart   = ( $this->cart )();
		$tidied = $this->looked( $cart );
		$first  = array_key_first( $tidied->refused ) === $key;
		if ( 0 === $tidied->dropped && ! $first ) {
			return null;
		}
		[ $message, $problems ] = $this->said( $tidied->dropped, $first ? $this->held( $tidied->refused, $cart->lines() ) : array() );
		return new HeldRefusal( $first ? CartRefusal::BuildRefused : CartRefusal::BuildIncomplete, $message, $problems );
	}

	/**
	 * Forget the last look over the cart: a new request may find the shop changed.
	 *
	 * @since 1.8.0
	 */
	public function forget(): void {
		$this->kept = null;
	}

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

	/**
	 * The cart looked over: the kept look while the cart's lines are as it left them, else a new one, kept.
	 *
	 * @param Cart $cart The cart.
	 */
	private function looked( Cart $cart ): Tidied {
		$kept = $this->kept;
		if ( null !== $kept && self::print( $cart->lines() ) === $kept[0] ) {
			return $kept[1];
		}
		$tidied     = ( $this->lines )()->tidy();
		$this->kept = array( self::print( $cart->lines() ), $tidied );
		return $tidied;
	}

	/**
	 * What the cart's lines are, as one string: each line's key, product, quantity, build, parts, kit and slot.
	 *
	 * @param array<string, CartLine> $lines The cart's lines.
	 */
	private static function print( array $lines ): string {
		$each = array();
		foreach ( $lines as $line ) {
			$each[] = implode( "\t", array( $line->key, $line->part, $line->quantity, Build::read( $line->build )->id ?? '', implode( ',', $line->children ), $line->kit, $line->slot ) );
		}
		return implode( "\n", $each );
	}

	/**
	 * Each refused build's verdict, with its kit product ID and its kit's line's name.
	 *
	 * @param array<string, Verdict>  $refused Each refused build's verdict, by its kit's line's cart key.
	 * @param array<string, CartLine> $lines   The cart's lines.
	 * @return list<array{Verdict, int, string}>
	 */
	private function held( array $refused, array $lines ): array {
		$products = array();
		foreach ( array_keys( $refused ) as $key ) {
			$products[] = $lines[ $key ]->part ?? 0;
		}
		$names = ( $this->names )()->names( ...$products );
		$held  = array();
		foreach ( $refused as $key => $verdict ) {
			$line   = $lines[ $key ] ?? null;
			$held[] = array( $verdict, Build::read( $line?->build )->kit ?? 0, $names[ $line->part ?? 0 ] ?? '' );
		}
		return $held;
	}
}
