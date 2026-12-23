<?php
/**
 * What the engine warns of in a build in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildWarnings;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The warnings of a build whose lines are in the cart, by slot, read as the cart's check reads the build
 * (`PicksValidation`), so the kit's line says what the step and the review say (#410, D-4095). None where the kit no
 * longer reads, which the cart's check refuses.
 *
 * @since 1.14.0
 */
final readonly class CartWarnings {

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
	 * The build's warnings.
	 *
	 * @since 1.14.0
	 *
	 * @param Build $build The build.
	 * @return array<string, non-empty-list<Finding>>
	 */
	public function of( Build $build ): array {
		$kit = $this->kits->isPublic( $build->kit ) ? $this->kits->kit( $build->kit ) : null;
		return null === $kit ? array() : BuildWarnings::of( ( new PicksValidation( $this->kits, $this->fit ) )->of( $kit, $build->picks )[1] );
	}
}
