<?php
/**
 * Why the cart refuses a build, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartNames;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;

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
	 * @since 1.7.0 The parts' names, so a problem with a part names it (the 1.7.0 release audit's COH-5).
	 *
	 * @param Closure(): Kits             $kits  The shop's kits, for a slot's label.
	 * @param (Closure(): PartNames)|null $names The parts' names; none, as 1.6.0's container builds it, names no part.
	 */
	public function __construct( private Closure $kits, private ?Closure $names = null ) {}

	/**
	 * Why a build is refused, as sentences.
	 *
	 * @since 0.5.0
	 *
	 * @since 1.7.0 A problem with a part names the part, as the shop names it (the 1.6.0 audit's S11-7).
	 *
	 * @param int     $kit     The kit product's ID.
	 * @param Verdict $verdict What was said of the build.
	 * @return non-empty-list<string>
	 */
	public function sentences( int $kit, Verdict $verdict ): array {
		$parts     = $this->named( $verdict );
		$sentences = array();
		$slots     = array() === $verdict->problems ? null : ( $this->kits )()->kit( $kit )?->slots;
		foreach ( $verdict->problems as $problem ) {
			$slot        = $slots?->get( $problem->slot );
			$sentences[] = RefusalWords::named( $problem->code, null === $slot ? $problem->slot : OwnerWords::label( $slot->label, $slot->key, $kit ), null === $problem->part ? '' : $parts[ $problem->part ] ?? '' );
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
	 * @param int     $kit     The kit product's ID.
	 * @param string  $name    The kit's name, as the cart's line shows it.
	 * @param Verdict $verdict What was said of the build.
	 * @return non-empty-list<string>
	 */
	public function held( int $kit, string $name, Verdict $verdict ): array {
		// Each sentence its own string, the lead written once (the 1.14.0 whole read's SRV-82).
		/* translators: %s: a kit's name, such as Build a complete. */
		$lead = sprintf( __( '%s cannot be bought as it is now.', 'creative-skateboard-builder' ), $name );
		if ( array() === $verdict->problems ) {
			if ( CartRefusal::KitNotFound === $verdict->refusal ) {
				/* translators: %s: a kit's name, such as Build a complete. */
				$lead = sprintf( __( '%s is no longer sold.', 'creative-skateboard-builder' ), $name );
			}
			return array( ListWords::sentences( $lead, __( 'Remove it from your cart to check out.', 'creative-skateboard-builder' ) ) );
		}
		/* translators: "Edit build" is the cart line's link of that name; word it as the link is. */
		$way = __( 'Use Edit build to change it, or remove it to check out.', 'creative-skateboard-builder' );
		return array( ListWords::sentences( $lead, $way ), ...$this->sentences( $kit, $verdict ) );
	}

	/**
	 * The names of the parts the verdict's problems are about, read together; none where no problem names a part.
	 *
	 * @param Verdict $verdict What was said of the build.
	 * @return array<int, string>
	 */
	private function named( Verdict $verdict ): array {
		$ids = array();
		foreach ( $verdict->problems as $problem ) {
			if ( null !== $problem->part ) {
				$ids[ $problem->part ] = $problem->part;
			}
		}
		return null === $this->names || array() === $ids ? array() : ( $this->names )()->names( ...$ids );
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
