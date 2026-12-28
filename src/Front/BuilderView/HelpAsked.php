<?php
/**
 * What "Help me pick a width" was asked, and the kit's width it may name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the request asked of "Help me pick a width" (#381, D-3885), and the kit's most common adult width, which "I don't
 * know the size" names (D-3887), handed from the step to the width question together.
 *
 * @since 1.13.0
 */
final readonly class HelpAsked {

	/**
	 * The kit's most common adult width.
	 *
	 * @var Measure
	 */
	public Measure $common;

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 * @since 1.14.0 Takes `$close`.
	 *
	 * @param string       $fit    What was asked, a `WidthHelp` value, or empty.
	 * @param Measure|null $common The kit's most common adult width, or null for the default.
	 * @param string       $open   The address of the guide open, where its closed summary's link goes, or empty
	 *                             (D-4000).
	 * @param string       $close  From 1.14.0, the address of the step with the guide closed, where the sizing chart's
	 *                             Close goes, or empty (#420).
	 */
	public function __construct( public string $fit = '', ?Measure $common = null, public string $open = '', public string $close = '' ) {
		$this->common = $common ?? Measure::inches( CommonWidth::DEFAULT );
	}

	/**
	 * What was asked, with the kit's own width.
	 *
	 * @since 1.13.0
	 * @since 1.14.0 Takes `$close`.
	 *
	 * @param string      $fit      What was asked, a `WidthHelp` value, or empty.
	 * @param KitSettings $settings The kit's settings. A request begun on 1.12.0 holds that release's `KitSettings`,
	 *                              with no `commonWidth`, which has the default (D-3807).
	 * @param string      $open     The address of the guide open, or empty (D-4000).
	 * @param string      $close    From 1.14.0, the address of the step with the guide closed, or empty (#420).
	 */
	public static function of( string $fit, KitSettings $settings, string $open = '', string $close = '' ): self {
		return new self( $fit, array_key_exists( 'commonWidth', get_object_vars( $settings ) ) ? Measure::inches( $settings->commonWidth ) : null, $open, $close );
	}
}
