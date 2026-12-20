<?php
/**
 * What the shop said of a build's parts, held while a page reads many builds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\PartFact;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A page of builds that share their parts reads each part once (D-3745): while work is held, the IDs asked are read
 * from the shop once each, and an ID asked again is answered from what was said. Outside held work every call reads
 * the shop, as a build's parts are read as they are now (issue #26). The shop's answer is a closure, so the rule is
 * unit tested apart from WooCommerce (as `AskedParts`, TEST-1, D-2141).
 *
 * @since 1.12.0
 */
final class HeldFacts {

	/**
	 * What was said by ID while work is held; null outside it.
	 *
	 * @var array<int, PartFact>|null
	 */
	private ?array $said = null;

	/**
	 * Start holding what is said.
	 *
	 * @since 1.12.0
	 */
	public function hold(): void {
		$this->said = array();
	}

	/**
	 * Let go of what was said, and stop holding.
	 *
	 * @since 1.12.0
	 */
	public function release(): void {
		$this->said = null;
	}

	/**
	 * Let go of what was said, and go on holding where work is held.
	 *
	 * @since 1.12.0
	 */
	public function drop(): void {
		if ( null !== $this->said ) {
			$this->said = array();
		}
	}

	/**
	 * What the shop says of these IDs: asked once each while work is held, every time outside it.
	 *
	 * @since 1.12.0
	 *
	 * @param list<int>                                $ids  Products' and variations' IDs.
	 * @param Closure(list<int>): array<int, PartFact> $says What the shop says now of these IDs, by ID.
	 * @return array<int, PartFact> By ID.
	 */
	public function of( array $ids, Closure $says ): array {
		if ( null === $this->said ) {
			return $says( $ids );
		}
		$missing = array_values( array_diff( $ids, array_keys( $this->said ) ) );
		if ( array() !== $missing ) {
			$this->said += $says( $missing );
		}
		return array_intersect_key( $this->said, array_flip( $ids ) );
	}
}
