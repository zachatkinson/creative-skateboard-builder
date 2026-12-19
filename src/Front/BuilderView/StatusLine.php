<?php
/**
 * What the builder's status region says of the build (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the builder's status region says of the build.
 *
 * Its picture's description, its total and its estimate, or how many parts a change left behind.
 *
 * @since 1.7.0
 */
final class StatusLine {

	/**
	 * What the status region says after a pick: the build, its total, and the estimate while there is one (D-213).
	 *
	 * @param string      $description The build in a sentence.
	 * @param string      $total       The total, as the shop writes money.
	 * @param string|null $estimate    The estimate, or null.
	 */
	private static function said( string $description, string $total, ?string $estimate ): string {
		if ( null === $estimate ) {
			/* translators: 1: the build in a sentence. 2: the build's total, such as $184.00. */
			return sprintf( __( '%1$s Total: %2$s.', 'creative-skateboard-builder' ), $description, $total );
		}
		/* translators: 1: the build in a sentence. 2: the build's total, such as $70.00. 3: the estimate for a complete board, such as $184.00. */
		return sprintf( __( '%1$s Total: %2$s. A complete board from about %3$s.', 'creative-skateboard-builder' ), $description, $total, $estimate );
	}

	/**
	 * What the status region says: how many parts no longer fit where the changes panel shows, the build otherwise,
	 * after what the build moved to on its own.
	 *
	 * @param array<string, mixed> $answer  The state's answer.
	 * @param array<string, mixed> $changes What changed, where the changes panel shows.
	 * @param string               $moved   What the build moved to on its own, or empty.
	 */
	public static function status( array $answer, array $changes, string $moved ): string {
		$total   = Cast::map( $answer['total'] ?? null );
		$sum     = Cast::str( Cast::map( $total['total'] ?? null )['text'] ?? null );
		$picture = Cast::map( $answer['picture'] ?? null );
		$status  = array() !== $changes
			? sprintf( /* translators: %s: a number of parts. */ _n( '%s part no longer fits.', '%s parts no longer fit.', count( Cast::items( $changes['changes'] ?? null ) ), 'creative-skateboard-builder' ), PlainNumber::of( count( Cast::items( $changes['changes'] ?? null ) ) ) )
			: self::said( Cast::str( $picture['description'] ?? null ), $sum, isset( $total['estimate'] ) ? Cast::str( Cast::map( $total['estimate'] )['text'] ?? null ) : null );
		if ( '' !== $moved ) {
			$status = ListWords::sentences( $moved, $status );
		}

		return $status;
	}
}
