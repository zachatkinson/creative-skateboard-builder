<?php
/**
 * What a dry run of an import would change.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Import;

use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How many parts a dry run of a specs import would change, in the words the Import screen and `wp cbuild specs import
 * --dry-run` share: each wrote them (the 1.11.0 release audit's sweep for D-11, D-3565). A class of its own, as the
 * previous release ships both readers (docs/STANDARDS.md: Members across an update).
 *
 * @since 1.11.0
 */
final class DryRunWords {

	/**
	 * How many parts would change.
	 *
	 * @since 1.11.0
	 *
	 * @param int $count How many.
	 */
	public static function changed( int $count ): string {
		/* translators: %s: a number of parts. */
		return sprintf( _n( '%s part would change.', '%s parts would change.', $count, 'creative-skateboard-builder' ), PlainNumber::of( $count ) );
	}
}
