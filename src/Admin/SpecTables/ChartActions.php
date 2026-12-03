<?php
/**
 * What a chart's form asks for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;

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
		if ( ! isset( $_POST['cbuild_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return new ChartAnswer();
		}
		check_admin_referer( SpecTablesScreen::NONCE );
		$action = is_string( $_POST['cbuild_action'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_action'] ) ) : '';
		$id     = isset( $_POST['cbuild_table'] ) && is_string( $_POST['cbuild_table'] ) ? absint( wp_unslash( $_POST['cbuild_table'] ) ) : 0;
		$name   = isset( $_POST['cbuild_name'] ) && is_string( $_POST['cbuild_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cbuild_name'] ) ) : '';
		if ( 'delete' === $action ) {
			return new ChartAnswer( SpecTablesScreen::url( array( 'notice' => $this->editor->delete( $id ) ? 'deleted' : 'missing' ) ) );
		}
		if ( 'add' === $action ) {
			$draft = $this->editor->add( $name );
			$rows  = array();
		} elseif ( 'save' === $action ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised in TypedRows::sent().
			$rows  = TypedRows::sent( isset( $_POST['cbuild_rows'] ) ? wp_unslash( $_POST['cbuild_rows'] ) : array() );
			$draft = $this->editor->save( $id, $name, $rows, wc_get_price_decimal_separator() );
		} else {
			return new ChartAnswer();
		}
		if ( $draft->saved() ) {
			return new ChartAnswer(
				SpecTablesScreen::url(
					array(
						'table'  => 'add' === $action ? $draft->id : $id,
						'notice' => 'add' === $action ? 'added' : 'saved',
					)
				)
			);
		}
		return new ChartAnswer( null, new Refusal( $name, $rows, $draft ) );
	}
}
