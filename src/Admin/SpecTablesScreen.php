<?php
/**
 * The makers' charts, at WooCommerce > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartForms;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartList;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartWords;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\Refusal;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\SizesField;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\TypedRows;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Port\ChartNames;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A list of the charts, one chart's rows to edit, and a page that asks before a chart is deleted (spec: Admin,
 * WooCommerce > Builder, Spec tables). Every form is a plain post with a nonce, checked with the capability before
 * anything is read. A chart saves whole or not at all; one that is refused comes back as it was typed, with each
 * problem in the row it is about. Nothing here needs a script.
 *
 * From 1.5.0 the admin kit stands in front of both forms (docs/ADMIN-KIT.md, D-641): the list of charts is a table
 * whose Delete asks once, with how many parts name the chart; a chart is a card for its name and a table
 * of its sizes, each added and edited in a modal, the deck range one field. The forms with no script are the page, as
 * they were.
 *
 * The screen answers WordPress's requests for the tab: it acts on what was sent and draws the page. What the list
 * shows is `SpecTables\ChartList`'s, the forms `SpecTables\ChartForms`', a refusal `SpecTables\Refusal`'s and the
 * rows as typed `SpecTables\TypedRows`'.
 *
 * @since 0.3.0
 */
final class SpecTablesScreen {

	/**
	 * The forms' nonce action.
	 */
	public const NONCE = 'cbuild_spec_tables';

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-spec-tables';

	/**
	 * The screen's only styles: a row's fields sit side by side where there is room and wrap where there is not.
	 */
	private const STYLES = '.cbuild-field{display:inline-block;margin:0 16px 12px 0;vertical-align:top}.cbuild-chart-row{margin:0 0 16px;padding:0}.cbuild-chart-row legend{font-weight:600;padding:0 0 8px}';

	/**
	 * A save or an add that was refused, kept to draw again as it was typed.
	 *
	 * @var Refusal|null
	 */
	private ?Refusal $refused = null;

	/**
	 * How many parts name each chart, which lose its figures when it is deleted (D-654); none in a copy an earlier
	 * release's container built (D-710).
	 *
	 * @var ChartNames|null
	 */
	private ?ChartNames $names = null;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param SpecTables      $tables The charts.
	 * @param SpecTableEditor $editor Checks and saves them.
	 */
	public function __construct( private SpecTables $tables, private SpecTableEditor $editor ) {}

	/**
	 * The same screen, counting the parts that name each chart (D-654). Only 1.5.0's container calls it: a copy built
	 * by an earlier release's, in the request that replaces the files, keeps that release's constructor, counts nothing
	 * and asks before a delete without a count (D-208, D-710).
	 *
	 * @since 1.5.0
	 *
	 * @param ChartNames $names How many parts name each chart.
	 */
	public function withNames( ChartNames $names ): self {
		$screen        = clone $this;
		$screen->names = $names;
		return $screen;
	}



	/**
	 * The page's address, with these arguments.
	 *
	 * @since 0.3.0
	 *
	 * @param array<string, int|string> $args Query arguments.
	 */
	public static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => BuilderHooks::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Style the rows, and load the admin kit's script for the screen (D-641).
	 *
	 * @since 0.3.0
	 */
	public function styles(): void {
		// A handle of the plugin's own with no file, not one another enqueues: WordPress prints what is added to it
		// and asks for nothing (D-450).
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, self::STYLES );
		wp_enqueue_style( self::STYLE );
		Assets::enqueue( 'spec-tables', CBUILD_PATH, CBUILD_URL );
	}

	/**
	 * Act on a form that was sent.
	 *
	 * @since 0.3.0
	 *
	 * @return string|null Where to go next, or null to draw the page: nothing was sent, or what was sent was refused.
	 */
	public function handle(): ?string {
		if ( ! isset( $_POST['cbuild_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return null;
		}
		check_admin_referer( self::NONCE );
		$action = is_string( $_POST['cbuild_action'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_action'] ) ) : '';
		$id     = isset( $_POST['cbuild_table'] ) && is_string( $_POST['cbuild_table'] ) ? absint( wp_unslash( $_POST['cbuild_table'] ) ) : 0;
		$name   = isset( $_POST['cbuild_name'] ) && is_string( $_POST['cbuild_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cbuild_name'] ) ) : '';
		if ( 'delete' === $action ) {
			return self::url( array( 'notice' => $this->editor->delete( $id ) ? 'deleted' : 'missing' ) );
		}
		if ( 'add' === $action ) {
			$draft = $this->editor->add( $name );
			$rows  = array();
		} elseif ( 'save' === $action ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised in TypedRows::sent().
			$rows  = TypedRows::sent( isset( $_POST['cbuild_rows'] ) ? wp_unslash( $_POST['cbuild_rows'] ) : array() );
			$draft = $this->editor->save( $id, $name, $rows, wc_get_price_decimal_separator() );
		} else {
			return null;
		}
		if ( $draft->saved() ) {
			return self::url(
				array(
					'table'  => 'add' === $action ? $draft->id : $id,
					'notice' => 'add' === $action ? 'added' : 'saved',
				)
			);
		}
		$this->refused = new Refusal( $name, $rows, $draft );
		return null;
	}

	/**
	 * Draw the page: the list, one chart, or the question before a chart is deleted.
	 *
	 * @since 0.3.0
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tables = $this->tables->all();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These choose what is shown and change nothing.
		$id     = isset( $_GET['table'] ) && is_string( $_GET['table'] ) ? absint( wp_unslash( $_GET['table'] ) ) : 0;
		$asking = isset( $_GET['delete'] );
		$notice = ChartWords::notice( isset( $_GET['notice'] ) && is_string( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '' );
		// phpcs:enable
		// A refusal is named once, in the kit's summary at the top of its form (docs/ADMIN-KIT.md).
		$failed = null !== $this->refused;
		if ( $failed ) {
			$notice = '';
		}
		if ( 0 !== $id && ! isset( $tables[ $id ] ) ) {
			$id     = 0;
			$failed = true;
			$notice = ChartWords::notice( 'missing' );
		}
		if ( 0 === $id ) {
			$this->listing( $tables, array( $notice, $failed ) );
		} elseif ( $asking ) {
			$this->asking( $id, $tables[ $id ] );
		} else {
			$this->editing( $id, $tables[ $id ], array( $notice, $failed ) );
		}
	}

	/**
	 * Draw the list of charts, with the form that adds one.
	 *
	 * @param array<int, array{name: string, table: SpecTable}> $tables The charts, by ID.
	 * @param array{0: string, 1: bool}                         $said   What happened, '' when nothing did, and whether
	 *                                                                  it was something refused.
	 */
	private function listing( array $tables, array $said ): void {
		[ $notice, $failed ] = $said;
		$nonce               = self::NONCE;
		$back                = self::url();
		$listed              = $this->listed( $tables );
		$charts              = $listed->charts();
		$list                = $listed->described();
		$name                = $this->refused->name ?? '';
		$problem             = $this->refused?->first() ?? '';
		$adding              = ChartForms::adding( $this->refused );
		$tabs                = BuilderHooks::tabs( '' );
		include CBUILD_PATH . 'templates/admin/spec-tables.php';
	}

	/**
	 * Draw the page that asks before a chart is deleted, saying what its parts lose.
	 *
	 * @param int                                   $id    The chart's ID.
	 * @param array{name: string, table: SpecTable} $chart The chart.
	 */
	private function asking( int $id, array $chart ): void {
		$name  = $this->refused->name ?? $chart['name'];
		$nonce = self::NONCE;
		$back  = self::url();
		$lose  = null === $this->names ? '' : ChartList::losing( $this->names->partsByChart( $id )[ $id ] ?? 0 );
		include CBUILD_PATH . 'templates/admin/spec-table-delete.php';
	}

	/**
	 * Draw a chart's own page: its name and rows, as saved or as they were typed when a save was refused.
	 *
	 * @param int                                   $id     The chart's ID.
	 * @param array{name: string, table: SpecTable} $chart The chart.
	 * @param array{0: string, 1: bool}             $said  What happened, '' when nothing did, and whether it was
	 *                                                     something refused.
	 */
	private function editing( int $id, array $chart, array $said ): void {
		[ $notice, $failed ] = $said;
		$nonce               = self::NONCE;
		$back                = self::url();
		$name                = $this->refused->name ?? $chart['name'];
		$action              = self::url( array( 'table' => $id ) );
		$delete              = self::url(
			array(
				'table'  => $id,
				'delete' => 1,
			)
		);
		$rows                = $this->refused->rows ?? TypedRows::of( $chart['table']->rows );
		$problems            = $this->refused?->problems() ?? array();
		$wrong               = array();
		foreach ( $this->refused->draft->problems ?? array() as $found ) {
			$wrong[ $found['row'] ][ $found['field'] ] = true;
		}
		$columns = SizesField::drawn();
		$limits  = array(
			'name'   => SpecTableEditor::MAX_NAME,
			'size'   => TableRow::MAX_SIZE,
			'source' => TableRow::MAX_SOURCE,
		);
		$form    = ChartForms::chart( $name, $rows, $this->refused );
		include CBUILD_PATH . 'templates/admin/spec-table.php';
	}

	/**
	 * The charts as the list shows them, by name (D-641).
	 *
	 * @since 1.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `SpecTables\ChartList` is their home.
	 *
	 * @return list<array{id: int, name: string, sizes: int, parts: int, read_on: string, read: string, url: string, delete: string, question: string, lose: string}>
	 */
	public function charts(): array {
		return $this->listed( $this->tables->all() )->charts();
	}

	/**
	 * The form that adds a chart, with what was refused on its field (D-641).
	 *
	 * @since 1.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `SpecTables\ChartForms` is its home.
	 */
	public function adding(): Form {
		return ChartForms::adding( $this->refused );
	}

	/**
	 * A chart's form, with what was refused (D-641); null for a chart that is gone.
	 *
	 * @since 1.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `SpecTables\ChartForms` is its home.
	 *
	 * @param int $id The chart's ID.
	 */
	public function form( int $id ): ?Form {
		$tables = $this->tables->all();
		if ( ! isset( $tables[ $id ] ) ) {
			return null;
		}
		return ChartForms::chart( $this->refused->name ?? $tables[ $id ]['name'], $this->refused->rows ?? TypedRows::of( $tables[ $id ]['table']->rows ), $this->refused );
	}

	/**
	 * The list of these charts, each counted where the container gave the count.
	 *
	 * @param array<int, array{name: string, table: SpecTable}> $tables The charts, by ID.
	 */
	private function listed( array $tables ): ChartList {
		return new ChartList( $tables, $this->names?->partsByChart( ...array_keys( $tables ) ), self::url() );
	}
}
