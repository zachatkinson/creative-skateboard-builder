<?php
/**
 * Why the cart refuses a build, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\OwnerWords;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Front\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns the cart's service's verdict into what a shopper reads and what the Store API sends: a sentence for each
 * thing wrong with the build, naming its slot as the builder does, or the one reason.
 *
 * @since 0.5.0
 */
final class Refusals {

	/**
	 * Constructor.
	 *
	 * @since 0.5.0
	 *
	 * @param Closure(): Kits $kits The shop's kits, for a slot's label.
	 */
	public function __construct( private Closure $kits ) {}

	/**
	 * Why a build is refused, as sentences.
	 *
	 * @since 0.5.0
	 *
	 * @since 1.7.0 A part named where its name is given.
	 *
	 * @param int                $kit     The kit product's ID.
	 * @param Verdict            $verdict What was said of the build.
	 * @param array<int, string> $parts   Parts' names by product ID, for a problem about one; none names no part.
	 * @return non-empty-list<string>
	 */
	public function sentences( int $kit, Verdict $verdict, array $parts = array() ): array {
		$sentences = array();
		$slots     = array() === $verdict->problems ? null : ( $this->kits )()->kit( $kit )?->slots;
		foreach ( $verdict->problems as $problem ) {
			$slot        = $slots?->get( $problem->slot );
			$sentences[] = Words::named( $problem->code, null === $slot ? $problem->slot : OwnerWords::label( $slot->label, $slot->key, $kit ), null === $problem->part ? '' : $parts[ $problem->part ] ?? '' );
		}
		return array() === $sentences ? array( RefusalWords::refusal( $verdict->refusal ?? CartRefusal::NoBuild ) ) : $sentences;
	}

	/**
	 * Why a build that is in the cart stops the order, as sentences: the first names the build and says what to
	 * do, and the rest say what is wrong with it. Nothing is said of adding: the build is in the cart and stays
	 * there until the shopper removes it.
	 *
	 * @since 0.5.0
	 *
	 * @since 1.7.0 Each part a problem is about is named, and Edit build is the way on (the 1.6.0 audit's S11-7).
	 *
	 * @param int                $kit     The kit product's ID.
	 * @param string             $name    The kit's name, as the cart's line shows it.
	 * @param Verdict            $verdict What was said of the build.
	 * @param array<int, string> $parts   The names of the build's parts in the cart, by product ID.
	 * @return non-empty-list<string>
	 */
	public function held( int $kit, string $name, Verdict $verdict, array $parts = array() ): array {
		if ( array() === $verdict->problems ) {
			return array(
				CartRefusal::KitNotFound === $verdict->refusal
					? sprintf( /* translators: %s: a kit's name, such as Build a complete. */ __( '%s is no longer sold. Remove it from your cart to check out.', 'creative-skateboard-builder' ), $name )
					: sprintf( /* translators: %s: a kit's name, such as Build a complete. */ __( '%s cannot be bought as it is now. Remove it from your cart to check out.', 'creative-skateboard-builder' ), $name ),
			);
		}
		/* translators: %s: a kit's name, such as Build a complete. */
		$lead = sprintf( __( '%s cannot be bought as it is now. Use Edit build to change it, or remove it to check out.', 'creative-skateboard-builder' ), $name );
		return array( $lead, ...$this->sentences( $kit, $verdict, $parts ) );
	}

	/**
	 * A refusal's problems as the Store API sends them: each one's code, slot and part.
	 *
	 * @since 0.5.0
	 *
	 * @param Verdict $verdict What was said of the build.
	 * @return list<array{code: string, slot: string, part: int|null}>
	 */
	public static function problems( Verdict $verdict ): array {
		$problems = array();
		foreach ( $verdict->problems as $problem ) {
			$problems[] = array(
				'code' => $problem->code->value,
				'slot' => $problem->slot,
				'part' => $problem->part,
			);
		}
		return $problems;
	}
}
