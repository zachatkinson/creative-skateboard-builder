<?php
/**
 * The makers' charts, at WooCommerce > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKind;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Port\ChartNames;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\TableDraft;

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
 * @since 0.3.0
 */
final class SpecTablesScreen {

	/**
	 * The forms' nonce action.
	 */
	public const NONCE = 'cbuild_spec_tables';

	/**
	 * Blank rows after a chart's own, for new sizes.
	 */
	private const BLANK_ROWS = 3;

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-spec-tables';

	/**
	 * The screen's only styles: a row's fields sit side by side where there is room and wrap where there is not.
	 */
	private const STYLES = '.cbuild-field{display:inline-block;margin:0 16px 12px 0;vertical-align:top}.cbuild-chart-row{margin:0 0 16px;padding:0}.cbuild-chart-row legend{font-weight:600;padding:0 0 8px}';

	/**
	 * A save that was refused, kept to draw again as it was typed.
	 *
	 * @var array{name: string, rows: list<array{size: string, source: string, read_on: string, specs: array<string, string>}>, draft: TableDraft}|null
	 */
	private ?array $refused = null;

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
	 * The figures a row shows, in the order the spec names them.
	 *
	 * @return list<SpecKey>
	 */
	private static function columns(): array {
		return array( SpecKey::AxleWidth, SpecKey::DeckMin, SpecKey::DeckMax, SpecKey::TruckHeight, SpecKey::MaxWheel, SpecKey::Baseplate );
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
			if ( $draft->saved() ) {
				return self::url(
					array(
						'table'  => $draft->id,
						'notice' => 'added',
					)
				);
			}
			$this->refused = array(
				'name'  => $name,
				'rows'  => array(),
				'draft' => $draft,
			);
			return null;
		}
		if ( 'save' !== $action ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised in row().
		$sent = isset( $_POST['cbuild_rows'] ) && is_array( $_POST['cbuild_rows'] ) ? wp_unslash( $_POST['cbuild_rows'] ) : array();
		$rows = array();
		foreach ( $sent as $row ) {
			$rows[] = self::row( $row );
		}
		$draft = $this->editor->save( $id, $name, $rows, wc_get_price_decimal_separator() );
		if ( $draft->saved() ) {
			return self::url(
				array(
					'table'  => $id,
					'notice' => 'saved',
				)
			);
		}
		$this->refused = compact( 'name', 'rows', 'draft' );
		return null;
	}

	/**
	 * A row as it was sent, each field text.
	 *
	 * @param mixed $row What was sent for the row.
	 * @return array{size: string, source: string, read_on: string, specs: array<string, string>}
	 */
	private static function row( mixed $row ): array {
		$row   = is_array( $row ) ? $row : array();
		$text  = static fn( mixed $value ): string => is_string( $value ) ? sanitize_text_field( $value ) : '';
		$specs = array();
		foreach ( is_array( $row['specs'] ?? null ) ? $row['specs'] : array() as $key => $value ) {
			if ( is_string( $key ) && null !== SpecKey::tryFrom( $key ) ) {
				$specs[ $key ] = $text( $value );
			}
		}
		return array(
			'size'    => $text( $row['size'] ?? null ),
			'source'  => $text( $row['source'] ?? null ),
			'read_on' => $text( $row['read_on'] ?? null ),
			'specs'   => $specs,
		);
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
		$notice = self::notice( isset( $_GET['notice'] ) && is_string( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '' );
		// phpcs:enable
		// A refusal is named once, in the kit's summary at the top of its form (docs/ADMIN-KIT.md).
		$failed = null !== $this->refused;
		if ( $failed ) {
			$notice = '';
		}
		$nonce = self::NONCE;
		$back  = self::url();

		if ( 0 !== $id && ! isset( $tables[ $id ] ) ) {
			$id     = 0;
			$failed = true;
			$notice = self::notice( 'missing' );
		}
		if ( 0 === $id ) {
			$charts  = $this->charts();
			$list    = self::listed( $charts );
			$name    = $this->refused['name'] ?? '';
			$problem = null === $this->refused ? '' : self::problem( $this->refused['draft']->problems[0]['code'] );
			$adding  = $this->adding();
			$tabs    = BuilderHooks::tabs( '' );
			include CBUILD_PATH . 'templates/admin/spec-tables.php';
			return;
		}

		$name = $this->refused['name'] ?? $tables[ $id ]['name'];
		if ( $asking ) {
			$lose = null === $this->names ? '' : self::losing( $this->names->partsByChart( $id )[ $id ] ?? 0 );
			include CBUILD_PATH . 'templates/admin/spec-table-delete.php';
			return;
		}
		$action   = self::url( array( 'table' => $id ) );
		$delete   = self::url(
			array(
				'table'  => $id,
				'delete' => 1,
			)
		);
		$rows     = $this->rows( $tables[ $id ]['table']->rows );
		$problems = $this->problems();
		$wrong    = array();
		foreach ( $this->refused['draft']->problems ?? array() as $found ) {
			$wrong[ $found['row'] ][ $found['field'] ] = true;
		}
		$columns = array();
		foreach ( self::columns() as $key ) {
			$choices = array();
			foreach ( $key->choices() as $choice ) {
				$choices[ $choice ] = Labels::choice( $choice );
			}
			$columns[ $key->value ] = array(
				'label'   => Labels::field( $key ),
				'choices' => $choices,
			);
		}
		$limits = array(
			'name'   => SpecTableEditor::MAX_NAME,
			'size'   => TableRow::MAX_SIZE,
			'source' => TableRow::MAX_SOURCE,
		);
		$form   = $this->chartForm( $name, $rows );
		include CBUILD_PATH . 'templates/admin/spec-table.php';
	}

	/**
	 * The charts as the list shows them, by name: each one's sizes, how many parts name it, the last day
	 * a size was read, and what Delete asks (D-641): in a copy an earlier release's container built, no part counted and
	 * no count said (D-710).
	 *
	 * @since 1.5.0
	 *
	 * @return list<array{id: int, name: string, sizes: int, parts: int, read_on: string, url: string, delete: string, question: string, lose: string}>
	 */
	public function charts(): array {
		$all    = $this->tables->all();
		$parts  = $this->names?->partsByChart( ...array_keys( $all ) );
		$charts = array();
		foreach ( $all as $id => $chart ) {
			$days = array_filter( array_map( static fn( TableRow $row ): string => $row->readOn, $chart['table']->rows ), static fn( string $day ): bool => '' !== $day );
			rsort( $days );
			$charts[] = array(
				'id'       => $id,
				'name'     => $chart['name'],
				'sizes'    => count( $chart['table']->rows ),
				'parts'    => $parts[ $id ] ?? 0,
				'read_on'  => $days[0] ?? '',
				'url'      => self::url( array( 'table' => $id ) ),
				'delete'   => self::url(
					array(
						'table'  => $id,
						'delete' => 1,
					)
				),
				/* translators: %s: a truck maker's name, such as Independent. */
				'question' => sprintf( __( 'Delete the chart %s?', 'creative-skateboard-builder' ), $chart['name'] ),
				'lose'     => null === $parts ? '' : self::losing( $parts[ $id ] ?? 0 ),
			);
		}
		return $charts;
	}

	/**
	 * What the list's script draws the table with: the charts and the words (D-641).
	 *
	 * @param list<array<string, int|string>> $charts The charts, as charts() gives them.
	 * @return array<string, mixed>
	 */
	private static function listed( array $charts ): array {
		return array(
			'charts' => $charts,
			'words'  => array(
				'maker'      => __( 'Maker', 'creative-skateboard-builder' ),
				'sizes'      => __( 'Sizes', 'creative-skateboard-builder' ),
				'parts'      => __( 'Parts using it', 'creative-skateboard-builder' ),
				// Its heading, short, so it keeps to one line; the whole name stays its name for a screen reader (D-1000).
				'partsShort' => __( 'Parts', 'creative-skateboard-builder' ),
				'readOn'     => __( 'Read on', 'creative-skateboard-builder' ),
				'edit'       => __( 'Edit', 'creative-skateboard-builder' ),
				'actions'    => Mount::menu(),
				'delete'     => __( 'Delete', 'creative-skateboard-builder' ),
				'gone'       => __( 'A deleted chart cannot be brought back.', 'creative-skateboard-builder' ),
				'confirm'    => __( 'Delete the chart', 'creative-skateboard-builder' ),
				'keep'       => __( 'Keep it', 'creative-skateboard-builder' ),
				'empty'      => __( 'A chart gives trucks their axle width and deck range by size, so they are checked against each deck.', 'creative-skateboard-builder' ),
				'add'        => __( 'Add a chart', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * What deleting a chart does to the parts that name it, as a sentence.
	 *
	 * @param int $parts How many parts name it.
	 */
	private static function losing( int $parts ): string {
		if ( 0 === $parts ) {
			return __( 'No part names this chart.', 'creative-skateboard-builder' );
		}
		return sprintf(
			/* translators: %s: how many parts name a maker's chart in their Part specs. */
			_n( '%s part names this chart and will lose its figures.', '%s parts name this chart and will lose its figures.', $parts, 'creative-skateboard-builder' ),
			number_format_i18n( $parts )
		);
	}

	/**
	 * The form that adds a chart, as the admin kit describes it, with what was refused on its field (D-641): the name
	 * alone, under the page's heading.
	 *
	 * @since 1.5.0
	 */
	public function adding(): Form {
		$errors = Errors::none();
		if ( null !== $this->refused ) {
			$errors = $errors->with( 'name', self::problem( $this->refused['draft']->problems[0]['code'] ) );
		}
		return Form::of(
			'cbuild-chart-add',
			array( self::name( $this->refused['name'] ?? '' ) ),
			// No card: the page's own heading, Add a chart, is the form's.
			array()
		)->failed( $errors );
	}

	/**
	 * A chart's form, as the admin kit describes it: what is saved, or what was sent and refused with each refusal on
	 * its field (D-641). Null where there is no such chart.
	 *
	 * @since 1.5.0
	 *
	 * @param int $id The chart's ID.
	 */
	public function form( int $id ): ?Form {
		$tables = $this->tables->all();
		if ( ! isset( $tables[ $id ] ) ) {
			return null;
		}
		return $this->chartForm( $this->refused['name'] ?? $tables[ $id ]['name'], $this->rows( $tables[ $id ]['table']->rows ) );
	}

	/**
	 * The maker's name, as both forms have it.
	 *
	 * @param string $name The name.
	 */
	private static function name( string $name ): Field {
		return Field::of( 'name', 'cbuild_name', __( 'Maker\'s name', 'creative-skateboard-builder' ), 'text' )
			->rules( required: true, maxLength: SpecTableEditor::MAX_NAME )
			->value( $name )
			->at( 'cbuild-name' );
	}

	/**
	 * A chart's form: its name, and its sizes as a list whose columns are the server's (D-641).
	 *
	 * @param string                                                                                   $name The maker's name.
	 * @param list<array{size: string, source: string, read_on: string, specs: array<string, string>}> $rows The rows, the blank ones among them.
	 */
	private function chartForm( string $name, array $rows ): Form {
		$columns = array(
			Field::of( 'size', '[size]', __( 'Size', 'creative-skateboard-builder' ), 'text' )
				->rules( required: true, maxLength: TableRow::MAX_SIZE )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'As the maker names it, such as 149 or 5.2.', 'creative-skateboard-builder' ) ),
		);
		$shown   = array();
		foreach ( self::columns() as $key ) {
			$shown[] = $key->value;
			$column  = Field::of( $key->value, '[specs][' . $key->value . ']', Labels::field( $key ), 'text' );
			$choices = $key->choices();
			if ( array() !== $choices ) {
				$labels = array( '' => __( 'Not set', 'creative-skateboard-builder' ) );
				foreach ( $choices as $choice ) {
					$labels[ $choice ] = Labels::choice( $choice );
				}
				$column = $column->control( 'select' )->choices( $labels );
			}
			$columns[] = $column;
		}
		$columns[] = Field::of( 'source', '[source]', __( 'Source', 'creative-skateboard-builder' ), 'text' )
			->rules( maxLength: TableRow::MAX_SOURCE )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Where the figures were read, such as the maker\'s page.', 'creative-skateboard-builder' ) );
		$columns[] = Field::of( 'read_on', '[read_on]', __( 'Read on', 'creative-skateboard-builder' ), 'date' );

		// A figure a row holds that no column shows, as an import may give, rides with its row (D-640).
		$carried = array();
		$listed  = array();
		$sent    = array();
		foreach ( $rows as $number => $row ) {
			if ( '' === $row['size'] . $row['source'] . $row['read_on'] . implode( '', $row['specs'] ) ) {
				continue;
			}
			$values = array(
				'size'    => $row['size'],
				'source'  => $row['source'],
				'read_on' => $row['read_on'],
			);
			foreach ( $row['specs'] as $key => $value ) {
				$values[ $key ] = $value;
				if ( ! in_array( $key, $shown, true ) ) {
					$carried[ $key ] = true;
				}
			}
			$listed[]            = $values;
			$sent[ $number + 1 ] = count( $listed );
		}
		foreach ( array_keys( $carried ) as $key ) {
			$columns[] = Field::of( $key, '[specs][' . $key . ']', $key, 'text' );
		}

		$sizes = Field::rows( 'sizes', 'cbuild_rows', __( 'Sizes', 'creative-skateboard-builder' ), $columns, SpecTableEditor::MAX_ROWS )
			->words(
				__( 'Add a size', 'creative-skateboard-builder' ),
				__( 'Edit the size', 'creative-skateboard-builder' ),
				__( 'This chart has no sizes yet. Add a size for each truck the maker lists, with its figures.', 'creative-skateboard-builder' ),
				__( 'A chart holds 100 sizes at most.', 'creative-skateboard-builder' )
			)
			->distinct( array( 'size' ), __( 'Another row has this size. Give each size one row.', 'creative-skateboard-builder' ) )
			->range(
				'deck_range',
				// With its unit, as each measure's column is named (the M15 walkthrough's #22).
				sprintf( /* translators: 1: a spec's name, such as Deck width. 2: its unit, such as in or mm. */ _x( '%1$s (%2$s)', 'the label of a field, with its unit', 'creative-skateboard-builder' ), __( 'Deck range', 'creative-skateboard-builder' ), Labels::short( SpecKey::DeckMin ) ?? '' ),
				SpecKey::DeckMin->value,
				SpecKey::DeckMax->value,
				__( 'The narrowest deck is wider than the widest deck.', 'creative-skateboard-builder' ),
				array(
					/* translators: 1: the smaller of a range, such as a deck width of 7″ or a US shoe size of 7. 2: the larger, such as 7.75″ or 8.5. */
					'both' => __( '%1$s to %2$s', 'creative-skateboard-builder' ),
					/* translators: %s: the narrowest deck a truck fits, with no widest given. */
					'from' => __( 'From %s', 'creative-skateboard-builder' ),
					/* translators: %s: the widest deck a truck fits, with no narrowest given. */
					'to'   => __( 'Up to %s', 'creative-skateboard-builder' ),
				),
				wc_get_price_decimal_separator()
			)
			->carries( array_keys( $carried ) )
			// The size as the title at every width; short headings with their units, the figures at their cells' end,
			// a source's addresses as links named by their site, and compact rows, as core's tables are (D-1000).
			->titled( 'size' )
			->headed( self::headings() )
			->figures( array( SpecKey::AxleWidth->value, 'deck_range', SpecKey::TruckHeight->value, SpecKey::MaxWheel->value ) )
			->linking( array( 'source' ) )
			->compact()
			// A phone shows the size and its axle width; a row's Edit shows the rest (D-792).
			->narrow( 'size', array( SpecKey::AxleWidth->value ) )
			->listed( $listed )
			->at( 'cbuild-row-1-size' );

		return Form::of(
			'cbuild-chart',
			array( self::name( $name ), $sizes ),
			array(
				Card::of( 'chart', __( 'Chart', 'creative-skateboard-builder' ), array( 'name' ) )->alwaysOpen(),
				Card::of( 'sizes', __( 'Sizes', 'creative-skateboard-builder' ), array( 'sizes' ) )->alwaysOpen()
					->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'A row a size, from the maker\'s chart. Leave a figure blank where the maker gives none.', 'creative-skateboard-builder' ) ),
			)
		)->failed( $this->errors( $sent ) );
	}

	/**
	 * A chart's headings in its table, short, each measure's with its unit, so none wraps: "Axle (in)" for "Axle width
	 * (in)", "Wheel (mm)" for "Largest wheel without risers (mm)" (D-1000). The labels stay the columns' names.
	 *
	 * @return array<string, string>
	 */
	private static function headings(): array {
		$unit = static fn( string $words, SpecKey $key ): string => sprintf(
			/* translators: 1: a spec's name, such as Deck width. 2: its unit, such as in or mm. */
			_x( '%1$s (%2$s)', 'the label of a field, with its unit', 'creative-skateboard-builder' ),
			$words,
			Labels::short( $key ) ?? ''
		);
		return array(
			SpecKey::AxleWidth->value   => $unit( _x( 'Axle', 'a short column heading for a truck\'s axle width', 'creative-skateboard-builder' ), SpecKey::AxleWidth ),
			'deck_range'                => $unit( _x( 'Deck', 'a short column heading for the range of deck widths a truck fits', 'creative-skateboard-builder' ), SpecKey::DeckMin ),
			SpecKey::TruckHeight->value => $unit( _x( 'Height', 'a short column heading for a truck\'s height', 'creative-skateboard-builder' ), SpecKey::TruckHeight ),
			SpecKey::MaxWheel->value    => $unit( _x( 'Wheel', 'a short column heading for the largest wheel a truck takes without risers', 'creative-skateboard-builder' ), SpecKey::MaxWheel ),
			SpecKey::Baseplate->value   => _x( 'Baseplate', 'a short column heading for a truck\'s baseplate hole pattern', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * What was refused, by the field it is on: the name, or the sizes with each row's problems by its number.
	 *
	 * @param array<int, int> $sent Each row sent, by its number from 1, as the list's row it became.
	 */
	private function errors( array $sent ): Errors {
		$errors = Errors::none();
		if ( null === $this->refused ) {
			return $errors;
		}
		$sizes = array();
		foreach ( $this->problems() as $row => $sentences ) {
			foreach ( $sentences as $sentence ) {
				if ( 0 !== $row ) {
					/* translators: 1: a row's number in a maker's chart. 2: what is wrong with it. */
					$sizes[] = sprintf( __( 'Row %1$d: %2$s', 'creative-skateboard-builder' ), $sent[ $row ] ?? $row, $sentence );
				}
			}
		}
		foreach ( $this->refused['draft']->problems as $problem ) {
			if ( 0 !== $problem['row'] ) {
				continue;
			}
			if ( SpecTableEditor::TOO_MANY === $problem['code'] ) {
				array_unshift( $sizes, self::problem( $problem['code'] ) );
			} else {
				$errors = $errors->with( 'name', self::problem( $problem['code'] ) );
			}
		}
		return array() === $sizes ? $errors : $errors->with( 'sizes', implode( ' ', $sizes ) );
	}

	/**
	 * The rows the form shows: what was typed when a save was refused, or the chart's own with their figures as a
	 * person types them, and blank ones after.
	 *
	 * @param list<TableRow> $stored The chart's rows.
	 * @return list<array{size: string, source: string, read_on: string, specs: array<string, string>}>
	 */
	private function rows( array $stored ): array {
		if ( null !== $this->refused ) {
			return $this->refused['rows'];
		}
		$rows = array();
		foreach ( $stored as $row ) {
			$specs = array();
			foreach ( $row->values as $name => $value ) {
				$key            = SpecKey::tryFrom( $name );
				$specs[ $name ] = null !== $key && SpecKind::Measure === $key->kind() ? Labels::typed( $value ) : $value;
			}
			$rows[] = array(
				'size'    => $row->size,
				'source'  => $row->source,
				'read_on' => $row->readOn,
				'specs'   => $specs,
			);
		}
		for ( $blank = 0; $blank < self::BLANK_ROWS; $blank++ ) {
			$rows[] = array(
				'size'    => '',
				'source'  => '',
				'read_on' => '',
				'specs'   => array(),
			);
		}
		return $rows;
	}

	/**
	 * What is wrong with what was sent, as sentences, by row from 1; 0 is the chart itself.
	 *
	 * @return array<int, list<string>>
	 */
	private function problems(): array {
		$problems = array();
		foreach ( $this->refused['draft']->problems ?? array() as $problem ) {
			$key                           = SpecKey::tryFrom( $problem['field'] );
			$typed                         = $this->refused['rows'][ $problem['row'] - 1 ]['specs'][ $problem['field'] ] ?? '';
			$problems[ $problem['row'] ][] = null === $key
				? self::problem( $problem['code'] )
				: self::figure( Labels::spec( $key ), $typed, $problem['code'] );
		}
		return $problems;
	}

	/**
	 * What a notice says.
	 *
	 * @param string $code The notice asked for.
	 */
	private static function notice( string $code ): string {
		$notices = array(
			'added'   => __( 'The chart was added. Give it a row for each size.', 'creative-skateboard-builder' ),
			'saved'   => __( 'The chart was saved. Every part is being read again, in the background.', 'creative-skateboard-builder' ),
			'deleted' => __( 'The chart was deleted.', 'creative-skateboard-builder' ),
			'missing' => __( 'That chart is no longer there.', 'creative-skateboard-builder' ),
		);
		return $notices[ $code ] ?? '';
	}

	/**
	 * What is wrong with a chart, a size, a source or a day, as a sentence.
	 *
	 * @param string $code The problem's code.
	 */
	private static function problem( string $code ): string {
		$problems = array(
			SpecTableEditor::NAME_MISSING   => __( 'Type the maker\'s name.', 'creative-skateboard-builder' ),
			SpecTableEditor::NAME_LONG      => __( 'The maker\'s name is too long. Use 190 characters or fewer.', 'creative-skateboard-builder' ),
			SpecTableEditor::NAME_TAKEN     => __( 'Another chart has this name. Give this one a name of its own.', 'creative-skateboard-builder' ),
			SpecTableEditor::TABLE_MISSING  => __( 'That chart is no longer there.', 'creative-skateboard-builder' ),
			SpecTableEditor::SIZE_MISSING   => __( 'Type the size this row is for, or clear the row.', 'creative-skateboard-builder' ),
			SpecTableEditor::SIZE_LONG      => __( 'The size is too long. Use 40 characters or fewer.', 'creative-skateboard-builder' ),
			SpecTableEditor::SIZE_DUPLICATE => __( 'This size is on a row above. Clear one of the two.', 'creative-skateboard-builder' ),
			SpecTableEditor::SOURCE_LONG    => __( 'The source is too long. Use 200 characters or fewer.', 'creative-skateboard-builder' ),
			SpecTableEditor::DATE_INVALID   => __( 'The day it was read is not a date. Choose one, or clear it.', 'creative-skateboard-builder' ),
			SpecTableEditor::TOO_MANY       => __( 'A chart holds 100 sizes at most. Clear some rows.', 'creative-skateboard-builder' ),
		);
		return $problems[ $code ] ?? $code;
	}

	/**
	 * What is wrong with a figure, as a sentence.
	 *
	 * @param string $label The figure's name.
	 * @param string $typed What was typed.
	 * @param string $code  The domain's code.
	 */
	private static function figure( string $label, string $typed, string $code ): string {
		return match ( $code ) {
			SpecTableEditor::RANGE => __( 'The narrowest deck is wider than the widest deck. Check the two figures on this row.', 'creative-skateboard-builder' ),
			/* translators: 1: a spec's name. 2: what was typed. */
			MeasureError::Malformed->value => sprintf( __( '%1$s: "%2$s" is not a measurement. Type a number, or a fraction such as 8 1/4.', 'creative-skateboard-builder' ), $label, $typed ),
			/* translators: 1: a spec's name. 2: what was typed. */
			MeasureError::ZeroDenominator->value => sprintf( __( '%1$s: the fraction in "%2$s" divides by zero.', 'creative-skateboard-builder' ), $label, $typed ),
			/* translators: 1: a spec's name. 2: what was typed. */
			MeasureError::Negative->value => sprintf( __( '%1$s: "%2$s" is below zero.', 'creative-skateboard-builder' ), $label, $typed ),
			/* translators: 1: a spec's name. 2: what was typed. */
			default => sprintf( __( '%1$s: "%2$s" is not a value it takes.', 'creative-skateboard-builder' ), $label, $typed ),
		};
	}
}
