<?php
/**
 * What is left of the deck step's "Who's this board for?", for the previous release's code.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #380 (D-3803) asked "Who's this board for?" at the top of the deck step, and the bar said the answer with Change.
 * From 1.14.0 the deck step starts on the width alone and the question is gone (#420, D-4124): every answer led to the
 * same width page. This release's code calls none of these. 1.13.0's `StepView` and `BuilderView` call each, in the
 * request that replaces the files (D-208), and are answered with no question and no line. The class goes in 1.15.0 if
 * 1.14.0's code no longer reaches it.
 *
 * @since 1.13.0
 */
final class ForQuestion {

	/**
	 * Whether the step asks: never, from 1.14.0.
	 *
	 * @since 1.13.0
	 *
	 * @param string    $slot   The step's slot.
	 * @param BuildLink $link   The address.
	 * @param bool      $decked Whether the build counts a deck.
	 */
	public static function asks( string $slot, BuildLink $link, bool $decked ): bool {
		unset( $slot, $link, $decked );
		return false;
	}

	/**
	 * The question, as 1.13.0's step view holds it: not shown, with nothing to say.
	 *
	 * @since 1.13.0
	 *
	 * @param bool $asks Whether the step asks. Read by nothing.
	 * @return array{shown: bool, legend: string, name: string, options: list<array{value: string, text: string}>}
	 */
	public static function question( bool $asks ): array {
		unset( $asks );
		return array(
			'shown'   => false,
			'legend'  => '',
			'name'    => '',
			'options' => array(),
		);
	}

	/**
	 * The answer the step's form carries: none.
	 *
	 * @since 1.13.0
	 *
	 * @param BuildLink $link The address.
	 * @return list<array{name: string, value: string}>
	 */
	public static function carried( BuildLink $link ): array {
		unset( $link );
		return array();
	}

	/**
	 * The bar's line: not shown.
	 *
	 * @since 1.13.0
	 *
	 * @param BuildLink                   $link The address.
	 * @param callable(BuildLink): string $url  Makes an address.
	 * @return array{shown: bool, text: string, change: string, label: string, url: string}
	 */
	public static function said( BuildLink $link, callable $url ): array {
		unset( $link, $url );
		return array(
			'shown'  => false,
			'text'   => '',
			'change' => '',
			'label'  => '',
			'url'    => '',
		);
	}
}
