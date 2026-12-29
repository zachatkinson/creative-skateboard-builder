<?php
/**
 * The makers' charts, at WooCommerce > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartActions;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartAddress;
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
use CreativeBranding\SkateboardBuilder\Support\Queried;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;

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
 * The screen answers WordPress's requests for the tab by drawing the page; `SpecTables\ChartActions` acts on what
 * was sent (the cohesion review's C-48, D-1228). What the list shows is `SpecTables\ChartList`'s, the forms `SpecTables\ChartForms`', a refusal `SpecTables\Refusal`'s and the
 * rows as typed `SpecTables\TypedRows`'.
 *
 * @since 0.3.0
 */
final class SpecTablesScreen {

	/**
	 * The forms' nonce action.
	 */
	public const string NONCE = 'cbuild_spec_tables';

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 */
	private const string STYLE = 'cbuild-spec-tables';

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
	 * The page's address, with these arguments: from 1.14.0 at `tab=tables`, the page's own being the Overview's (D-4073).
	 *
	 * @since 0.3.0
	 * @since 1.14.0 At `tab=tables`.
	 *
	 * @param array<string, int|string> $args Query arguments.
	 */
	public static function url( array $args = array() ): string {
		return BuilderPage::url( BuilderTabs::TABLES, $args );
	}

	/**
	 * Style the rows, and load the admin kit's script for the screen (D-641).
	 *
	 * @since 0.3.0
	 */
	public function styles(): void {
		InlineStyles::add( self::STYLE, array(), InlineStyles::SPEC_TABLES );
		KitAssets::enqueue( 'spec-tables', CBUILD_PATH, CBUILD_URL );
	}

	/**
	 * Act on a form that was sent, as `SpecTables\ChartActions` does it.
	 *
	 * @since 0.3.0
	 *
	 * @return string|null Where to go next, or null to draw the page: nothing was sent, or what was sent was refused.
	 */
	public function handle(): ?string {
		$answer        = ( new ChartActions( $this->editor ) )->handle();
		$this->refused = $answer->refused;
		return $answer->next;
	}

	/**
	 * Draw the page: the list, one chart, or the question before a chart is deleted.
	 *
	 * @since 0.3.0
	 */
	public function render(): void {
		if ( ! StaffCapability::held() ) {
			return;
		}
		$tables = $this->tables->all();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These choose what is shown and change nothing.
		$id     = Queried::number( ChartAddress::TABLE );
		$asking = isset( $_GET[ ChartAddress::DELETE ] );
		$notice = ChartWords::notice( ScreenNotice::read() );
		// phpcs:enable
		// A refusal is named once, in the kit's summary at the top of its form (docs/ADMIN-KIT.md).
		$failed = null !== $this->refused;
		if ( $failed ) {
			$notice = '';
		}
		if ( 0 !== $id && ! isset( $tables[ $id ] ) ) {
			$id     = 0;
			$failed = true;
			$notice = ChartWords::notice( ScreenNotice::CHART_MISSING );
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
		$name                = $this->refused->name ?? '';
		$problem             = $this->refused?->first() ?? '';
		$adding              = ChartForms::adding( $this->refused );
		$tabs                = BuilderHooks::tabs( BuilderTabs::TABLES );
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
		$action              = self::url( ChartAddress::of( $id ) );
		$delete              = self::url( ChartAddress::deleting( $id ) );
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
		$form    = $this->chartForm( $chart );
		include CBUILD_PATH . 'templates/admin/spec-table.php';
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
		return $this->chartForm( $tables[ $id ] );
	}

	/**
	 * A chart's form, as saved or as typed when a save was refused: built once for the page and for `form()` (the
	 * 1.11.0 audit's ALL-A-17, D-3321).
	 *
	 * @param array{name: string, table: SpecTable} $chart The chart.
	 */
	private function chartForm( array $chart ): Form {
		return ChartForms::chart( $this->refused->name ?? $chart['name'], $this->refused->rows ?? TypedRows::of( $chart['table']->rows ), $this->refused );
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
