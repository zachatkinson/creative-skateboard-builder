<?php
/**
 * The fit engine the services share.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one fit engine the services check builds with, built once by the container and given to each (the 1.6.0 audit's
 * S2-22). A class with no constructor arguments, so 1.6.0's container, which autowires every class-typed constructor
 * parameter, builds it too: it cannot build a `FitEngine`, whose `RuleSet` takes an array (D-1630).
 *
 * @since 1.7.0
 */
final readonly class ShopFit {

	/**
	 * The engine, with R1 to R6.
	 *
	 * @since 1.7.0
	 *
	 * @var FitEngine
	 */
	public FitEngine $engine;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 */
	public function __construct() {
		$this->engine = FitEngine::standard();
	}
}
