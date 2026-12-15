<?php
/**
 * A size too long for a chart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The problem with a size longer than a chart's row holds, which the Spec tables screen and a specs sheet's import both
 * say: each wrote it (the 1.11.0 release audit's sweep for D-11, D-3565). A class of its own, as the previous release
 * ships both readers (docs/STANDARDS.md: Members across an update).
 *
 * @since 1.11.0
 */
final class SizeWords {

	/**
	 * The size is too long.
	 *
	 * @since 1.11.0
	 */
	public static function tooLong(): string {
		/* translators: %s: the most characters a size holds, 40. */
		return sprintf( _n( 'The size is too long. Use %s character or fewer.', 'The size is too long. Use %s characters or fewer.', TableRow::MAX_SIZE, 'creative-skateboard-builder' ), number_format_i18n( TableRow::MAX_SIZE ) );
	}
}
