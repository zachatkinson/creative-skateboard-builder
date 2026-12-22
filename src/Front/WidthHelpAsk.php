<?php
/**
 * What "Help me pick a width" was asked, read once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A value `WidthHelp::read()` kept, as its chart and row (the 1.13.0 whole read's F5-1): `common`, or `shoe` or
 * `height` with the row's place. The one reader of the format `WidthHelp::value()` writes, so the view parses nothing.
 *
 * @since 1.13.0
 */
final readonly class WidthHelpAsk {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param string $chart `WidthHelp::COMMON`, `::SHOE` or `::HEIGHT`.
	 * @param int    $at    The row's place; 0 for `common`.
	 */
	public function __construct( public string $chart, public int $at ) {}

	/**
	 * What a value `WidthHelp::read()` kept asks.
	 *
	 * @since 1.13.0
	 *
	 * @param string $fit The value.
	 */
	public static function of( string $fit ): self {
		[ $chart, $at ] = explode( '-', $fit . '-' );
		return new self( $chart, (int) $at );
	}
}
