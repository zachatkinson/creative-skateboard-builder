<?php
/**
 * What a chart's form asks for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\ScreenNotice;
use CreativeBranding\SkateboardBuilder\Admin\PostedAction;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\TableDraft;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Acts on the charts' forms once who sent one may and the nonce is theirs: adds a chart, saves one or deletes one, and
 * answers with where to go next or what was refused (the cohesion review's C-48, D-1228).
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, in `SpecTablesScreen`.
 */
final class ChartActions {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecTableEditor $editor Checks and saves the charts.
	 */
	public function __construct( private SpecTableEditor $editor ) {}

	/**
	 * What the form that was sent came to.
	 *
	 * @since 1.7.0
	 */
	public function handle(): ChartAnswer {
		$action = PostedAction::of( SpecTablesScreen::NONCE );
		if ( null === $action ) {
			return new ChartAnswer();
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in PostedAction::of().
		$id   = isset( $_POST['cbuild_table'] ) && is_string( $_POST['cbuild_table'] ) ? absint( wp_unslash( $_POST['cbuild_table'] ) ) : 0;
		$name = isset( $_POST['cbuild_name'] ) && is_string( $_POST['cbuild_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cbuild_name'] ) ) : '';
		if ( 'delete' === $action ) {
			return $this->deleted( $id );
		}
		if ( 'add' === $action ) {
			$draft = $this->editor->add( $name );
			$rows  = array();
		} elseif ( 'save' === $action ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised in TypedRows::sent().
			$rows  = TypedRows::sent( isset( $_POST['cbuild_rows'] ) ? wp_unslash( $_POST['cbuild_rows'] ) : array() );
			$draft = $this->editor->save( $id, $name, $rows, wc_get_price_decimal_separator() );
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		} else {
			return new ChartAnswer();
		}
		return self::answer( 'add' === $action, $id, $name, $rows, $draft );
	}

	/**
	 * A chart deleted: back to the list, which says whether it was there to delete.
	 *
	 * @param int $id The chart.
	 */
	private function deleted( int $id ): ChartAnswer {
		return new ChartAnswer( SpecTablesScreen::url( ScreenNotice::at( $this->editor->delete( $id ) ? ScreenNotice::CHART_DELETED : ScreenNotice::CHART_MISSING ) ) );
	}

	/**
	 * A chart added or saved: on to it, saying so; or, refused, the form again as it was sent, with why.
	 *
	 * @param bool                                                                                     $added Whether it was added, not saved.
	 * @param int                                                                                      $id    The chart saved.
	 * @param string                                                                                   $name  The name sent.
	 * @param list<array{size: string, source: string, read_on: string, specs: array<string, string>}> $rows  The rows sent.
	 * @param TableDraft                                                                               $draft What the editor made of it.
	 */
	private static function answer( bool $added, int $id, string $name, array $rows, TableDraft $draft ): ChartAnswer {
		if ( ! $draft->saved() ) {
			return new ChartAnswer( null, new Refusal( $name, $rows, $draft ) );
		}
		return new ChartAnswer(
			SpecTablesScreen::url(
				ChartAddress::of( $added ? $draft->id : $id ) + ScreenNotice::at( $added ? ScreenNotice::CHART_ADDED : ScreenNotice::CHART_SAVED )
			)
		);
	}
}
