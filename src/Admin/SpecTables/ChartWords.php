<?php
/**
 * What the Spec tables pages say of a chart's notices and problems.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\ScreenNotice;
use CreativeBranding\SkateboardBuilder\Admin\Form\Labelled;
use CreativeBranding\SkateboardBuilder\Admin\SpecProblem;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Service\ChartNotSaved;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words the chart editor's codes: what happened after a save, add or delete, and what is wrong with a chart, a size,
 * a source, a day or a figure, each limit said from the constant that holds it (the 1.6.0 audit's S3-26).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `SpecTablesScreen::notice()`, `problem()` and `figure()`.
 */
final class ChartWords {

	/**
	 * What a notice says, or '' for a code it has not.
	 *
	 * @since 1.7.0
	 *
	 * @param string $code The notice asked for.
	 */
	public static function notice( string $code ): string {
		$notices = array(
			ScreenNotice::CHART_ADDED   => __( 'The chart was added. Give it a row for each size.', 'creative-skateboard-builder' ),
			ScreenNotice::CHART_SAVED   => __( 'The chart was saved. Every part is being read again, in the background.', 'creative-skateboard-builder' ),
			ScreenNotice::CHART_DELETED => __( 'The chart was deleted.', 'creative-skateboard-builder' ),
			ScreenNotice::CHART_MISSING => __( 'That chart is no longer there.', 'creative-skateboard-builder' ),
		);
		return $notices[ $code ] ?? '';
	}

	/**
	 * What is wrong with a chart, a size, a source or a day, as a sentence; the code itself for one it has not.
	 *
	 * @since 1.7.0
	 *
	 * @param string $code The problem's code.
	 */
	public static function problem( string $code ): string {
		$problems = array(
			SpecTableEditor::NAME_MISSING   => __( 'Type the maker\'s name.', 'creative-skateboard-builder' ),
			/* translators: %s: the most characters a maker's name holds, 190. */
			SpecTableEditor::NAME_LONG      => sprintf( _n( 'The maker\'s name is too long. Use %s character or fewer.', 'The maker\'s name is too long. Use %s characters or fewer.', SpecTableEditor::MAX_NAME, 'creative-skateboard-builder' ), number_format_i18n( SpecTableEditor::MAX_NAME ) ),
			SpecTableEditor::NAME_TAKEN     => __( 'Another chart has this name. Give this one a name of its own.', 'creative-skateboard-builder' ),
			SpecTableEditor::TABLE_MISSING  => __( 'That chart is no longer there. Choose another from the list.', 'creative-skateboard-builder' ),
			SpecTableEditor::SIZE_MISSING   => __( 'Type the size this row is for, or clear the row.', 'creative-skateboard-builder' ),
			/* translators: %s: the most characters a size holds, 40. */
			SpecTableEditor::SIZE_LONG      => sprintf( _n( 'The size is too long. Use %s character or fewer.', 'The size is too long. Use %s characters or fewer.', TableRow::MAX_SIZE, 'creative-skateboard-builder' ), number_format_i18n( TableRow::MAX_SIZE ) ),
			SpecTableEditor::SIZE_DUPLICATE => __( 'This size is on a row above. Clear one of the two.', 'creative-skateboard-builder' ),
			/* translators: %s: the most characters a source holds, 200. */
			SpecTableEditor::SOURCE_LONG    => sprintf( _n( 'The source is too long. Use %s character or fewer.', 'The source is too long. Use %s characters or fewer.', TableRow::MAX_SOURCE, 'creative-skateboard-builder' ), number_format_i18n( TableRow::MAX_SOURCE ) ),
			SpecTableEditor::DATE_INVALID   => __( 'The day it was read is not a date. Choose one, or clear it.', 'creative-skateboard-builder' ),
			/* translators: %s: the most sizes a maker's chart holds, 100. */
			SpecTableEditor::TOO_MANY       => sprintf( _n( 'A chart holds %s size at most. Clear some rows.', 'A chart holds %s sizes at most. Clear some rows.', SpecTableEditor::MAX_ROWS, 'creative-skateboard-builder' ), number_format_i18n( SpecTableEditor::MAX_ROWS ) ),
			// WordPress refused the save, as a plugin's filter can (the 1.9.0 audit's ALL-E1, D-2378).
			ChartNotSaved::CODE             => __( 'WordPress did not save the chart, and the rows are still here. Save them again, and if it happens again, look in WooCommerce > Status > Logs for why.', 'creative-skateboard-builder' ),
		);
		return $problems[ $code ] ?? $code;
	}

	/**
	 * What is wrong with a figure, as a sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The figure's name.
	 * @param string $typed What was typed.
	 * @param string $code  The domain's code.
	 */
	public static function figure( string $label, string $typed, string $code ): string {
		if ( SpecTableEditor::RANGE === $code ) {
			return __( 'The narrowest deck is wider than the widest deck. Check the two figures on this row.', 'creative-skateboard-builder' );
		}
		return Labelled::with( $label, SpecProblem::sentence( $code, $typed ) ); // COH-B2-5, D-2348.
	}
}
