<?php
/**
 * Works out a change list.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;

use function array_diff;
use function array_filter;
use function array_values;

/**
 * When a pick changes, walks the other picks in step order and asks the engine about each against the build as it now
 * stands: those before it with the change made (D-2371), and those after it. A pick that still fits is kept. One that does not gets the closest part that does: the
 * nearest on the slot's own spec (for trucks, nearest the new deck's width), then the same brand, then the nearest
 * price, among the parts in stock (spec: How rules run; ClosestPart finds it, D-254). A swap made for one slot is what
 * the next slot is held against. It decides nothing about fit itself.
 */
final readonly class ChangePlanner {

	/**
	 * Finds the closest part that fits, for a pick that no longer does.
	 *
	 * @var ClosestPart
	 */
	private ClosestPart $closest;

	/**
	 * Constructor.
	 *
	 * @since 0.2.0
	 *
	 * @param FitEngine $engine The engine.
	 */
	public function __construct( private FitEngine $engine ) {
		$this->closest = new ClosestPart( $engine );
	}

	/**
	 * The change list for one pick changed.
	 *
	 * @since 0.2.0
	 *
	 * @param Kit                       $kit        The kit.
	 * @param Picks                     $before     The build as it is.
	 * @param string                    $slot       The slot being changed.
	 * @param Part                      $part       The part it changes to.
	 * @param array<string, list<Part>> $candidates Each other slot's parts, by slot key, as the server found them.
	 */
	public function plan( Kit $kit, Picks $before, string $slot, Part $part, array $candidates ): ChangeList {
		if ( null === $kit->slots->get( $slot ) ) {
			// A slot the kit lacks has nothing before or after it: the build stands as it is.
			return new ChangeList( $before, $before, $before->slots(), array() );
		}
		$earlier  = $kit->slots->before( $slot );
		$proposed = $before->only( $earlier )->with( $slot, $part );
		$kept     = array();
		$changes  = array();
		foreach ( $earlier as $key ) {
			$was = $before->part( $key );
			if ( null === $was ) {
				continue;
			}
			// A pick before the change is held to it too, so wheels sold with their bearings take out bearings a kit
			// asks for first (D-2371). Only what the change does to it is asked: a fault between two earlier picks is
			// not this change's to raise. Its closest part is one the change leaves fitting.
			$findings = $this->against( $kit, $key, $was, $proposed, $slot );
			if ( array() === $findings ) {
				$kept[] = $key;
				continue;
			}
			$fitting   = array_values( array_filter( $candidates[ $key ] ?? array(), fn( Part $other ): bool => array() === $this->against( $kit, $key, $other, $proposed, $slot ) ) );
			$closest   = $this->closest->find( $kit, $key, $was, $proposed, $fitting );
			$changes[] = new Change( $key, $was, $findings, $closest );
			$proposed  = null === $closest ? $proposed->only( array_values( array_diff( $proposed->slots(), array( $key ) ) ) ) : $proposed->with( $key, $closest->part );
		}
		foreach ( $kit->slots->after( $slot ) as $later ) {
			$was = $before->part( $later );
			if ( null === $was ) {
				continue;
			}
			$findings = Finding::blocking( $this->engine->judge( $kit, $later, $was, $proposed ) );
			if ( array() === $findings ) {
				$kept[]   = $later;
				$proposed = $proposed->with( $later, $was );
				continue;
			}
			$closest   = $this->closest->find( $kit, $later, $was, $proposed, $candidates[ $later ] ?? array() );
			$changes[] = new Change( $later, $was, $findings, $closest );
			if ( null !== $closest ) {
				$proposed = $proposed->with( $later, $closest->part );
			}
		}
		return new ChangeList( $before, $proposed, $kept, $changes );
	}

	/**
	 * The blocking findings on an earlier slot's part that the change makes: those that read the slot changed.
	 *
	 * @param Kit    $kit     The kit.
	 * @param string $slot    The earlier slot's key.
	 * @param Part   $part    Its part.
	 * @param Picks  $build   The build with the change made.
	 * @param string $changed The slot changed.
	 * @return list<Finding>
	 */
	private function against( Kit $kit, string $slot, Part $part, Picks $build, string $changed ): array {
		return array_values( array_filter( Finding::blocking( $this->engine->judge( $kit, $slot, $part, $build ) ), static fn( Finding $finding ): bool => $finding->reads( $changed ) ) );
	}
}
