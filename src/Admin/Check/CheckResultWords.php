<?php
/**
 * The Catalogue check's result, as the screen, the CLI and Site Health say it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Catalogue check found, in the words its screen, `wp cbuild check` and Site Health share: each wrote them (the
 * 1.11.0 release audit's sweep for D-11, D-3565). A class of its own, as the previous release ships every reader
 * (docs/STANDARDS.md: Members across an update).
 *
 * @since 1.11.0
 */
final class CheckResultWords {

	/**
	 * The check found nothing.
	 *
	 * @since 1.11.0
	 */
	public static function nothing(): string {
		return __( 'The check found nothing to fix.', 'creative-skateboard-builder' );
	}

	/**
	 * How many things the check found to fix.
	 *
	 * @since 1.11.0
	 *
	 * @param int $count How many.
	 */
	public static function found( int $count ): string {
		/* translators: %s: a number of findings. */
		return sprintf( _n( 'The check found %s thing to fix.', 'The check found %s things to fix.', $count, 'creative-skateboard-builder' ), number_format_i18n( $count ) );
	}

	/**
	 * How many parts the picture draws have no layer image, and what the builder does meanwhile.
	 *
	 * @since 1.11.0
	 *
	 * @param int $count How many.
	 */
	public static function unlaid( int $count ): string {
		/* translators: %s: a number of parts. */
		return sprintf( _n( '%s part the picture draws has no layer image. It is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.', '%s parts the picture draws have no layer image. Each is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.', $count, 'creative-skateboard-builder' ), number_format_i18n( $count ) );
	}
}
