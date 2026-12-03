<?php
/**
 * Whether a build may be bought.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Validation;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotPicks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\Pricer;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\UuidPattern;
use CreativeBranding\SkateboardBuilder\Port\Uuids;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decides whether a build may be bought (spec: Cart, checkout and orders). Nothing the request says is taken on trust.
 * A pick is an ID; the part is read from WooCommerce as it is at that moment, never from what the builder was shown
 * (issue #26), and is taken only if it is one of its slot's parts that a shopper could buy. The whole build is then
 * checked by the domain's validator, and each part is counted across every line the cart already holds. A build it
 * takes is left in TakenBuilds for BuildAttach (the cohesion review's C-63, D-1223).
 *
 * @since 1.7.0
 */
final class BuildCheck {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits         $kits     The shop's kits, and a part as the shop has it now.
	 * @param Cart         $cart     The cart, whose lines are counted.
	 * @param ShopSettings $settings The shop's settings, for the build discount.
	 * @param Uuids        $uuids    Gives each build its identifier.
	 * @param TakenBuilds  $taken    Where a build taken waits for its lines.
	 * @param Money        $money    The shop's currency, for its decimals (C-64).
	 * @param ShopFit      $fit      The shop's one fit engine (S2-22, D-1630).
	 */
	public function __construct( private Kits $kits, private Cart $cart, private ShopSettings $settings, private Uuids $uuids, private TakenBuilds $taken, private Money $money, private ShopFit $fit ) {}

	/**
	 * Whether a build of a kit may go to the cart.
	 *
	 * @since 1.7.0 From BuildCart (0.5.0)
	 *
	 * @param int   $kit      The kit product's ID.
	 * @param mixed $request  What was sent with it: `picks`, slot key to part ID; `assembly`, which may be left
	 *                        out for the kit's own default; and `replace`, from Edit build, the ID of the build in
	 *                        the cart this one takes the place of once all of it is added (D-157).
	 * @param int   $quantity How many of the build.
	 */
	public function consider( int $kit, mixed $request, int $quantity ): Verdict {
		$picks = is_array( $request ) ? ( $request['picks'] ?? null ) : null;
		if ( ! is_array( $request ) || ! is_array( $picks ) ) {
			return Verdict::refused( CartRefusal::NoBuild );
		}
		// A request's body is not bounded as a form's fields are: more picks than a kit can have slots, or a key no
		// slot could have, is refused before the kit or a part is read, and nothing of it is said back.
		if ( count( $picks ) > Slots::MAX ) {
			return Verdict::refused( CartRefusal::BuildRefused );
		}
		$asked = array();
		foreach ( $picks as $slot => $id ) {
			if ( ! is_string( $slot ) || ! Fields::isKey( $slot ) ) {
				return Verdict::refused( CartRefusal::BuildRefused );
			}
			$asked[ $slot ] = self::id( $id );
		}
		$read = $this->kits->isPublic( $kit ) ? $this->kits->kit( $kit ) : null;
		if ( null === $read ) {
			return Verdict::refused( CartRefusal::KitNotFound );
		}
		// The kit decides where it says always or never, whatever the request sends (B6, D-651).
		$assembly = $read->assembled( array_key_exists( 'assembly', $request ) ? self::flag( $request['assembly'] ) : null );
		$replace  = $request['replace'] ?? null;
		$replace  = is_string( $replace ) && 1 === preg_match( UuidPattern::PATTERN, $replace ) ? $replace : '';
		$asking   = array( $kit, $asked, $assembly, $quantity, $replace );
		$verdict  = $this->taken->recall( $asking );
		if ( null === $verdict ) {
			// Edit build's add keeps the quantity the cart holds of the build it replaces, and is counted against the
			// shop's stock without that build's lines, which go once it is in (D-157).
			$held    = HeldBuild::in( $this->cart, $replace );
			$verdict = $this->judge( $kit, $read, $asked, $assembly, max( 1, $quantity, $held[1] ?? $quantity ), $held[0] ?? array() );
			$this->taken->remember( $asking, $verdict );
		}
		if ( null !== $verdict->build ) {
			$this->taken->take( $verdict->build, $replace );
		}
		return $verdict;
	}

	/**
	 * Judge again a build whose lines are in the cart, as the shop is now: its kit, each part and the stock, with
	 * the cart's lines counted as they stand. Nothing is taken and nothing changes.
	 *
	 * @since 1.7.0 From BuildCart (0.5.0)
	 *
	 * @param Build $build The build.
	 * @return Verdict|null Why it can no longer be bought, or null when it can.
	 */
	public function recheck( Build $build ): ?Verdict {
		$kit = $this->kits->isPublic( $build->kit ) ? $this->kits->kit( $build->kit ) : null;
		if ( null === $kit ) {
			return Verdict::refused( CartRefusal::KitNotFound );
		}
		$problems = $this->examine( $kit, $build->picks, 0 )[0];
		return array() === $problems ? null : Verdict::refused( CartRefusal::BuildRefused, $problems );
	}

	/**
	 * Check a build whose kit reads.
	 *
	 * @param int                $id       The kit product's ID.
	 * @param Kit                $kit      The kit.
	 * @param array<string, int> $asked The picks: slot key to part ID, 0 where what was sent is no ID.
	 * @param bool               $assembly Whether the shop assembles it.
	 * @param int                $quantity How many of the build, one or more.
	 * @param list<string>       $leaving  The cart's lines that go once it is in: the build it replaces.
	 */
	private function judge( int $id, Kit $kit, array $asked, bool $assembly, int $quantity, array $leaving ): Verdict {
		[ $problems, $ids, $quantities, $options ] = $this->examine( $kit, $asked, $quantity, $leaving );
		if ( array() !== $problems ) {
			return Verdict::refused( CartRefusal::BuildRefused, $problems );
		}
		try {
			( new Pricer() )->quote( $kit, $options, $assembly, $this->settings->terms()->discount, ShopDecimals::of( $this->money ) );
		} catch ( InvalidMoney ) {
			return Verdict::refused( CartRefusal::NoPrice );
		}
		return Verdict::taken( new Build( $this->uuids->next(), $id, $ids, $quantities, $assembly ) );
	}

	/**
	 * What is wrong with a set of picks, as the shop is now, and what the build takes.
	 *
	 * @param Kit                $kit   The kit.
	 * @param array<string, int> $asked The picks: slot key to part ID, 0 where what was sent is no ID. Each key
	 *                                  is a string: a request's are checked as slot keys before this, and a
	 *                                  stored build's are read as strings (D-139).
	 * @param int                $more  How many of the build are to be added to what the cart holds: none for a
	 *                                      build whose lines are in the cart already.
	 * @param list<string>       $leaving The cart's lines not counted: those that go once the build is in.
	 * @return array{list<BuildProblem>, array<string, int>, array<string, int>, array<string, Option>}
	 *         The problems; each slot's part; how many of it one build takes; the build's options.
	 */
	private function examine( Kit $kit, array $asked, int $more, array $leaving = array() ): array {
		[ $problems, $validation ] = $this->validated( $kit, $asked );
		[ $ids, $quantities ]      = self::taken( $validation->build );
		$needed                    = $this->needed( $ids, $quantities, $more, $leaving );
		foreach ( $ids as $slot => $part ) {
			$option = $validation->build[ $slot ];
			// One the validator has already found sold out or short for a single build is not said twice.
			if ( $option->part->inStock && $option->available() && ! $option->part->covers( $needed[ $part ] ) ) {
				$problems[] = new BuildProblem( Problem::PartShort, $slot, $part );
			}
		}
		return array( $problems, $ids, $quantities, $validation->build );
	}

	/**
	 * The picks checked as the shop is now: a slot the kit has not, or a part not in its slot, is a problem; the rest
	 * go to the validator.
	 *
	 * @param Kit                $kit   The kit.
	 * @param array<string, int> $asked The picks: slot key to part ID, 0 where what was sent is no ID.
	 * @return array{list<BuildProblem>, Validation}
	 */
	private function validated( Kit $kit, array $asked ): array {
		$picks    = Picks::none();
		$found    = array();
		$problems = array();
		$parts    = $this->kits->picked( SlotPicks::asked( $kit->slots, array_filter( $asked, static fn( int $part ): bool => 0 !== $part ) ) );
		foreach ( $asked as $key => $part ) {
			$read = $parts[ $key ] ?? null;
			if ( null === $read ) {
				$problems[] = new BuildProblem( null === $kit->slots->get( $key ) ? Problem::SlotUnknown : Problem::PartNotInSlot, $key, 0 === $part ? null : $part );
				continue;
			}
			$picks         = $picks->with( $key, $read );
			$found[ $key ] = array( $part );
		}
		$validation = ( new BuildValidator( $this->fit->engine ) )->validate( $kit, $picks, $found );
		return array( array( ...$problems, ...$validation->problems ), $validation );
	}

	/**
	 * Each slot's part and how many of it one build takes, for each option the build counts.
	 *
	 * @param array<string, Option> $build The build's options.
	 * @return array{array<string, int>, array<string, int>}
	 */
	private static function taken( array $build ): array {
		$ids        = array();
		$quantities = array();
		foreach ( $build as $slot => $option ) {
			if ( null !== $option->quantity ) {
				$ids[ $slot ]        = $option->part->id;
				$quantities[ $slot ] = $option->quantity;
			}
		}
		return array( $ids, $quantities );
	}

	/**
	 * Each part counted across the cart: what this build takes of it, in every slot and for every copy of the build to
	 * be added, beside what the cart's lines already hold.
	 *
	 * @param array<string, int> $ids        Each slot's part.
	 * @param array<string, int> $quantities How many of it one build takes.
	 * @param int                $more       How many of the build are to be added.
	 * @param list<string>       $leaving    The cart's lines not counted.
	 * @return array<int, int> How many of each part, by its ID.
	 */
	private function needed( array $ids, array $quantities, int $more, array $leaving ): array {
		$needed = array();
		foreach ( array_diff_key( $this->cart->lines(), array_flip( $leaving ) ) as $line ) {
			$needed[ $line->part ] = ( $needed[ $line->part ] ?? 0 ) + $line->quantity;
		}
		foreach ( $ids as $slot => $part ) {
			$needed[ $part ] = ( $needed[ $part ] ?? 0 ) + $quantities[ $slot ] * $more;
		}
		return $needed;
	}

	/**
	 * A part's ID as a request gives it: a whole number of one or more, or the same as digits, as a form sends
	 * it. Anything else is 0, which is no part. `\z`, not `$`, so digits with a trailing newline are not an ID, as
	 * `Support\PositiveId::of()` reads one; a service may not call it (deptrac).
	 *
	 * @param mixed $sent What was sent.
	 */
	private static function id( mixed $sent ): int {
		$text = is_int( $sent ) ? (string) $sent : $sent;
		return is_string( $text ) && 1 === preg_match( '/\A[1-9][0-9]{0,17}\z/', $text ) ? (int) $text : 0;
	}

	/**
	 * Whether a request asks for assembly: true, 1, or the words a form or a query sends for yes, in any case and
	 * with spaces around, as `Support\Cast::bool()` reads them. The services may not depend on `Support` (deptrac),
	 * so `BuildCartTest` holds the two to one answer (the 1.6.0 audit's S2-23, D-1212).
	 *
	 * @param mixed $sent What was sent.
	 */
	private static function flag( mixed $sent ): bool {
		if ( is_bool( $sent ) || is_int( $sent ) ) {
			return true === $sent || 1 === $sent;
		}
		return is_string( $sent ) && in_array( strtolower( trim( $sent ) ), array( '1', 'yes', 'true', 'on' ), true );
	}
}
