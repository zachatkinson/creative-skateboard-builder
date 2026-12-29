<?php
/**
 * A text in lower or upper case.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A case change in UTF-8, with mbstring where PHP has it: WordPress gives no fallback for one, so without it only ASCII
 * letters change, as `Adapter\WpTextFolding` folds (#72). `ChartNames` lowered with no encoding named and
 * `Words\NameWords` with one (the 1.14.0 whole read's SRV-52); `WpTextFolding` keeps its own, as an adapter reaches no
 * service, and its test holds the two equal (D-4200). A class of its own, as those are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class CaseChange {

	/**
	 * The text in lower case.
	 *
	 * @since 1.14.0
	 *
	 * @param string $text The text.
	 */
	public static function lower( string $text ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * The text in upper case.
	 *
	 * @since 1.14.0
	 *
	 * @param string $text The text.
	 */
	public static function upper( string $text ): string {
		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $text, 'UTF-8' ) : strtoupper( $text );
	}
}
