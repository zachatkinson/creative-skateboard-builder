<?php
/**
 * A build's picks checked as the shop is now.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Validation;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotPicks;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The picks of a build read from the shop and given to the one engine's validator: what the cart's check judges a build
 * by (`BuildCheck`), and what the cart's line says the engine's warnings from (`CartWarnings`, #410, D-4095). A class
 * of its own, so the two read a build the same way.
 *
 * @since 1.14.0
 */
final readonly class PicksValidation {

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param Kits    $kits The shop's kits and parts.
	 * @param ShopFit $fit  The shop's one fit engine.
	 */
	public function __construct( private Kits $kits, private ShopFit $fit ) {}

	/**
	 * The picks checked as the shop is now: a slot the kit has not, or a part not in its slot, is a problem; the rest
	 * go to the validator.
	 *
	 * @since 1.14.0 From `BuildCheck::validated()` (1.7.0).
	 *
	 * @param Kit                $kit   The kit.
	 * @param array<string, int> $asked The picks: slot key to part ID, 0 where what was sent is no ID.
	 * @return array{list<BuildProblem>, Validation}
	 */
	public function of( Kit $kit, array $asked ): array {
		$picks    = Picks::none();
		$found    = array();
		$problems = array();
		$parts    = $this->kits->picked( SlotPicks::asked( $kit->slots, array_filter( $asked, static fn( int $part ): bool => 0 !== $part ) ) );
		foreach ( $asked as $key => $part ) {
			$read = $parts[ $key ] ?? null;
			if ( null === $read ) {
				$problems[] = UnfoundPick::problem( null !== $kit->slots->get( $key ), $key, 0 === $part ? null : $part );
				continue;
			}
			$picks         = $picks->with( $key, $read );
			$found[ $key ] = array( $part );
		}
		$validation = ( new BuildValidator( $this->fit->engine ) )->validate( $kit, $picks, $found );
		return array( array( ...$problems, ...$validation->problems ), $validation );
	}
}
