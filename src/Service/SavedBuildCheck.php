<?php
/**
 * A saved build against the shop as it is now.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\Money;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works out what changed in a saved build since it was saved: a part gone, sold out or no longer fitting, or a price
 * (spec: A saved build that has changed, D-254). The build is priced today as the builder prices it, a build the
 * shop's currency cannot price being none (C-109, D-1133).
 *
 * @since 1.7.0
 */
final readonly class SavedBuildCheck {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param BuildState $builds Checks and prices a build as the builder does.
	 * @param Money|null $money  The currency prices are shown in, for the prices a build kept; none from an earlier
	 *                           release's container.
	 */
	public function __construct( private BuildState $builds, private ?Money $money = null ) {}

	/**
	 * What changed in a build since it was saved, or null where nothing did or its kit does not read.
	 *
	 * @since 1.7.0 From 1.3.0 to 1.6.0, `SavedBuilds::changed()`, which calls it.
	 *
	 * @param SavedBuild $build The build, the customer's own.
	 */
	public function changed( SavedBuild $build ): ?Reopened {
		$check = $this->builds->check( $build->kit, $build->picks );
		if ( null === $check ) {
			return null;
		}
		$state = $this->priced( $build->kit, $check->picks, $build->assembly );
		if ( null === $state ) {
			return null;
		}
		$currency = null === $this->money ? '' : $this->money->currency();
		$changed  = array_map( static fn( $change ): string => $change->slot, $check->changes );
		$prices   = array();
		foreach ( $state->quote->lines as $line ) {
			$then = in_array( $line->slot, $changed, true ) ? null : $build->prices?->of( $line->slot, $currency );
			if ( null !== $then && $then !== $line->total ) {
				$prices[] = array(
					'slot' => $line->slot,
					'part' => $line->part,
					'then' => $then,
					'now'  => $line->total,
				);
			}
		}
		if ( ! $check->changed() && array() === $prices ) {
			return null;
		}
		return new Reopened( $build, $check, $state, $prices, $build->prices?->total( $currency ) );
	}

	/**
	 * The build's state at its review, priced today, or null where its kit does not read or the shop's currency
	 * settings cannot price it (the state logs that).
	 *
	 * @since 1.7.0
	 *
	 * @param int          $kit      The kit.
	 * @param array<mixed> $picks    The picks.
	 * @param bool         $assembly Assembly.
	 */
	public function priced( int $kit, array $picks, bool $assembly ): ?State {
		try {
			return $this->builds->of( $kit, $picks, null, State::REVIEW, $assembly );
		} catch ( InvalidMoney ) {
			return null;
		}
	}
}
