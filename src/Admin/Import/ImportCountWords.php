<?php
/**
 * The parts an import leaves as they are, and those it changed.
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
 * How many parts a specs import would leave as they are, and, once done, how many it changed and how many were
 * already as the file has them, in the words the Import screen and `wp cbuild specs import` share: each wrote them in
 * its own (the 1.14.0 audit's FRT-501, the gap D-3565 named beside `DryRunWords`). A class of its own, as the previous
 * release ships both readers (D-1351).
 *
 * @since 1.14.0
 */
final class ImportCountWords {

	/**
	 * How many parts a dry run would leave as they are.
	 *
	 * @since 1.14.0
	 *
	 * @param int $count How many.
	 */
	public static function same( int $count ): string {
		/* translators: %s: how many parts the file would leave as they are. */
		return sprintf( _n( '%s part would stay as it is.', '%s parts would stay as they are.', $count, 'creative-skateboard-builder' ), PlainNumber::of( $count ) );
	}

	/**
	 * How many parts the import changed.
	 *
	 * @since 1.14.0
	 *
	 * @param int $count How many.
	 */
	public static function changedDone( int $count ): string {
		/* translators: %s: a number of parts. */
		return sprintf( _n( '%s part was changed.', '%s parts were changed.', $count, 'creative-skateboard-builder' ), PlainNumber::of( $count ) );
	}

	/**
	 * How many parts were already as the file has them.
	 *
	 * @since 1.14.0
	 *
	 * @param int $count How many.
	 */
	public static function sameDone( int $count ): string {
		/* translators: %s: how many parts were already as the file has them. */
		return sprintf( _n( '%s part was already as the file has it.', '%s parts were already as the file has them.', $count, 'creative-skateboard-builder' ), PlainNumber::of( $count ) );
	}
}
