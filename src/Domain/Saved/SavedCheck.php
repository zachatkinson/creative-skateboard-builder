<?php
/**
 * A saved build checked against the shop as it is now.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Saved;

use CreativeBranding\SkateboardBuilder\Domain\Fit\ClosestPart;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Recommender;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;

/**
 * What reopening a saved build finds (spec: A saved build that has changed, D-254). The picks are walked in step
 * order: one the kit no longer offers, one sold out or held in fewer than a build takes of it (R7, counted as
 * `Option::available()` counts them), and one that no longer fits the build before it each change, to the closest
 * part that fits (`ClosestPart`, against the build as it stands so far), which the slots after it are then held
 * against. Prices are compared by the service, which knows the currency.
 *
 * @since 1.0.0
 */
final readonly class SavedCheck {

	/**
	 * Constructor.
	 *
	 * @param list<SavedChange>  $changes The picks that changed, in step order.
	 * @param array<string, int> $picks  The build with each change's closest part in its place, in step order. A slot
	 *                                   whose part changed to nothing is left out.
	 */
	private function __construct( public array $changes, public array $picks ) {}

	/**
	 * The check of a saved build's picks.
	 *
	 * @since 1.0.0
	 *
	 * @param Kit                       $kit        The kit.
	 * @param FitEngine                 $engine     The engine.
	 * @param array<string, int>        $picks      The picks saved.
	 * @param array<string, list<Part>> $candidates Each slot's parts now, as the server found them.
	 * @param array<string, Part>       $was        Each pick the kit no longer offers, as it reads now, by slot; one
	 *                                              that no longer reads is left out, and the slot's recommendation
	 *                                              takes its place.
	 */
	public static function of( Kit $kit, FitEngine $engine, array $picks, array $candidates, array $was ): self {
		$closest     = new ClosestPart( $engine );
		$recommender = new Recommender( $engine );
		$held        = Picks::none();
		$changes     = array();
		foreach ( $kit->slots->all() as $slot ) {
			$id = $picks[ $slot->key ] ?? null;
			if ( null === $id ) {
				continue;
			}
			$offered = $candidates[ $slot->key ] ?? array();
			$part    = self::found( $offered, $id );
			$reason  = SavedReason::Gone;
			if ( null !== $part ) {
				$reason = self::fault( $kit, $engine, $slot->key, $part, $held, $offered );
				if ( null === $reason ) {
					$held = $held->with( $slot->key, $part );
					continue;
				}
			}
			$pool = self::pool( $kit, $engine, $slot->key, $id, $offered );
			$from = $part ?? ( $was[ $slot->key ] ?? null );
			// A part that no longer reads has nothing to be near: the slot's recommendation stands in.
			$near = null === $from
				? $recommender->among( $kit, $slot->key, $held, $engine->options( $kit, $slot->key, $held, $pool ) )
				: $closest->find( $kit, $slot->key, $from, $held, $pool );
			if ( null !== $near ) {
				$held = $held->with( $slot->key, $near->part );
			}
			$changes[] = new SavedChange( $slot->key, $id, $reason, $near?->part->id );
		}
		return new self( $changes, self::kept( $kit, $held ) );
	}

	/**
	 * The slot's part the pick names, or null where the kit no longer offers it.
	 *
	 * @param list<Part> $offered The slot's parts.
	 * @param int        $id      The pick.
	 */
	private static function found( array $offered, int $id ): ?Part {
		$part = null;
		foreach ( $offered as $candidate ) {
			if ( $candidate->id === $id ) {
				$part = $candidate;
			}
		}
		return $part;
	}

	/**
	 * Why a part the kit still offers changes: sold out, or held in fewer than a build takes of it (R7), or no longer
	 * fitting the build before it; null where it stays.
	 *
	 * @param Kit        $kit     The kit.
	 * @param FitEngine  $engine  The engine.
	 * @param string     $slot    The slot's key.
	 * @param Part       $part    The part picked.
	 * @param Picks      $held    The build before it.
	 * @param list<Part> $offered The slot's parts.
	 */
	private static function fault( Kit $kit, FitEngine $engine, string $slot, Part $part, Picks $held, array $offered ): ?SavedReason {
		// R7's stock rule, as the validator reads it (the 1.13.0 release audit's DOM-4).
		if ( ! ( new Option( $part, array(), $engine->quantity( $kit, $slot, $part ) ) )->available() ) {
			return SavedReason::SoldOut;
		}
		if ( null === $engine->options( $kit, $slot, $held, $offered )->offer( $part->id ) ) {
			return SavedReason::NoLongerFits;
		}
		return null;
	}

	/**
	 * The parts a changed pick may change to: not the part itself, nor one the shop holds too few of either, as many
	 * as a build takes of it (R7), as the validator counts them. A part whose count is unknown, a slot of more than one
	 * with no set size, is left out here: R7 refuses it in any build (D-1638).
	 *
	 * @param Kit        $kit     The kit.
	 * @param FitEngine  $engine  The engine.
	 * @param string     $slot    The slot's key.
	 * @param int        $id      The pick.
	 * @param list<Part> $offered The slot's parts.
	 * @return list<Part>
	 */
	private static function pool( Kit $kit, FitEngine $engine, string $slot, int $id, array $offered ): array {
		$pool = array();
		foreach ( $offered as $candidate ) {
			$quantity = $engine->quantity( $kit, $slot, $candidate );
			if ( $candidate->id !== $id && null !== $quantity && $candidate->covers( $quantity ) ) {
				$pool[] = $candidate;
			}
		}
		return $pool;
	}

	/**
	 * The build as held, a part ID by slot, in step order.
	 *
	 * @param Kit   $kit  The kit.
	 * @param Picks $held The build with each change in its place.
	 * @return array<string, int>
	 */
	private static function kept( Kit $kit, Picks $held ): array {
		$kept = array();
		foreach ( $kit->slots->keys() as $key ) {
			$part = $held->part( $key );
			if ( null !== $part ) {
				$kept[ $key ] = $part->id;
			}
		}
		return $kept;
	}

	/**
	 * Whether any pick changed.
	 *
	 * @since 1.0.0
	 */
	public function changed(): bool {
		return array() !== $this->changes;
	}
}
