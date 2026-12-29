<?php
/**
 * The lines of the server's answer's total, by slot.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The answer's `total.lines`, each by its slot's key, read once for the view's picks and amounts (`BuilderView`) and
 * deck-alone mode's deck line (`AloneDeckLine`), which each walked them (the 1.14.0 whole read's FRT-106). Where two
 * lines name a slot, the last is kept, as both did.
 *
 * @since 1.14.0
 */
final class AnswerLines {

	/**
	 * The lines, by slot.
	 *
	 * @since 1.14.0
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @return array<string, array<string, mixed>>
	 */
	public static function of( array $answer ): array {
		$lines = array();
		foreach ( Cast::items( Cast::map( $answer['total'] ?? null )['lines'] ?? null ) as $line ) {
			$line                                        = Cast::map( $line );
			$lines[ Cast::str( $line['slot'] ?? null ) ] = $line;
		}
		return $lines;
	}
}
