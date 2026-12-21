<?php
/**
 * The Catalogue check's one notice of a run.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the run found as one notice (the admin styling research's Should 1, D-1063): its kind, and its lines, the
 * result, when it ran, and where the catalogue changed since, that the run is stale. The rule that maps a result to its
 * kind and words was the template's, beside `CheckResultWords`' half of it (the 1.13.0 whole read's F7-5); a class of
 * its own, as the screen shipped before it (D-1351).
 *
 * @since 1.13.0
 */
final class RunNotice {

	/**
	 * The notice.
	 *
	 * @since 1.13.0
	 *
	 * @param string $ran    What the run found, a `RunResult` value.
	 * @param int    $count  How many things it found to fix.
	 * @param int    $others How many notes it found that keep no part out.
	 * @param string $when   When it ran, as a sentence, or ''.
	 * @param bool   $stale  Whether the catalogue changed since.
	 * @return array{kind: string, lines: list<string>} The notice's kind, `success` or `warning`, and its lines.
	 */
	public static function of( string $ran, int $count, int $others, string $when, bool $stale ): array {
		[ $kind, $result ] = match ( $ran ) {
			RunResult::NOTHING => array( 'success', CheckResultWords::nothing() ),
			RunResult::NOTES   => array( 'success', __( 'Nothing the check found keeps a part out of the builder.', 'creative-skateboard-builder' ) ),
			default            => array( 'warning', self::found( $count, $others ) ),
		};
		$lines = array( $result, $when );
		if ( $stale ) {
			$lines[] = __( 'The catalogue has changed since this run, so some of what it found may be fixed, or new. Run the check again to see it as it is now.', 'creative-skateboard-builder' );
		}
		return array(
			'kind'  => $kind,
			'lines' => array_values( array_filter( $lines, static fn( string $line ): bool => '' !== $line ) ),
		);
	}

	/**
	 * What it found to fix, and the notes beside them.
	 *
	 * @param int $count  How many things it found to fix.
	 * @param int $others How many notes it found that keep no part out.
	 */
	private static function found( int $count, int $others ): string {
		$found = CheckResultWords::found( $count );
		if ( $others < 1 ) {
			return $found;
		}
		/* translators: %s: a number of findings. */
		return ListWords::sentences( $found, sprintf( _n( 'It also found %s note that keeps no part out, such as a part with no layer image.', 'It also found %s notes that keep no part out, such as parts with no layer image.', $others, 'creative-skateboard-builder' ), number_format_i18n( $others ) ) );
	}
}
