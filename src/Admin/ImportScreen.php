<?php
/**
 * Import and export, at WooCommerce > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Port\Uploads;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every part's specs as a CSV file, out and in (spec: Admin, Import and export). A file that is chosen is read and
 * shown: what it would change, and each row it cannot read. Nothing is written until the import is confirmed, and
 * then it runs in the background. Every form is a plain post with a nonce, checked with the capability before
 * anything is read. Nothing here needs a script.
 *
 * @since 0.3.0
 */
final class ImportScreen {

	/**
	 * The forms' nonce action, and the file field's name.
	 */
	public const NONCE = 'cbuild_import';
	public const FILE  = 'cbuild_file';

	/**
	 * The most rows of changes, and of problems, the page lists.
	 */
	public const SHOWN = 200;

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-import';

	/**
	 * The screen's styles: a wide table scrolls inside its own box, not the page; the steps are a stepper, each a number
	 * in a ring, the current one bold and its number in the admin's colour; the file control's button is a secondary
	 * button (the admin styling research's Should 4, D-1063); and the export is a card beside the steps where the
	 * screen is wide enough (D-631).
	 */
	private const STYLES = '.cbuild-scroll{overflow-x:auto;margin:0 0 16px}'
		. '.cbuild-steps{display:flex;flex-wrap:wrap;gap:8px 24px;margin:16px 0;padding:0;list-style:none;counter-reset:cbuild-step}'
		. '.cbuild-steps li{display:flex;align-items:center;gap:8px;margin:0;counter-increment:cbuild-step;color:#50575e}'
		. '.cbuild-steps li::before{content:counter(cbuild-step);display:inline-grid;place-items:center;box-sizing:border-box;width:24px;height:24px;border:1px solid #949494;border-radius:50%;font-size:12px}'
		. '.cbuild-steps [aria-current]{font-weight:600;color:#1e1e1e}'
		. '.cbuild-steps [aria-current]::before{border-color:var(--wp-admin-theme-color,#3858e9);background:var(--wp-admin-theme-color,#3858e9);color:#fff}'
		. '#cbuild-file::file-selector-button{margin-inline-end:12px;padding:6px 12px;border:1px solid var(--wp-admin-theme-color,#3858e9);border-radius:2px;background:transparent;color:var(--wp-admin-theme-color,#3858e9);font:inherit;cursor:pointer}'
		. '.cbuild-import{display:grid;gap:0 32px;grid-template-columns:minmax(0,1fr)}'
		. '.cbuild-import__export.card{max-width:none;margin-top:16px;box-sizing:border-box}'
		. '.cbuild-import progress{display:block;width:100%;max-width:40rem;height:1.25rem}'
		. '@media (min-width:1100px){.cbuild-import{grid-template-columns:minmax(0,1fr) 20rem}.cbuild-import__export.card{align-self:start;grid-column:2;grid-row:1}}';

	/**
	 * The step a waiting import is at, and a running one's, and every other's (D-631).
	 */
	public const STEP_CHOOSE = 'choose';
	public const STEP_CHECK  = 'check';
	public const STEP_IMPORT = 'import';

	/**
	 * The file field's own part of the form, which the kit shows as the server drew it.
	 */
	private const FILE_PART = 'cbuild-file-field';

	/**
	 * Why the file sent with this request was not read.
	 *
	 * @var list<string>
	 */
	private array $refused = array();

	/**
	 * What parts are matched by, as the form sent it: kept when the file is refused (#202).
	 *
	 * @var string
	 */
	private string $key = SpecSheet::ID;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param SpecImport $import  Reads, shows and writes a file.
	 * @param SpecExport $export  Writes the sheet.
	 * @param Uploads    $uploads The file a form sent.
	 */
	public function __construct( private SpecImport $import, private SpecExport $export, private Uploads $uploads ) {}

	/**
	 * The tab's address, with these arguments.
	 *
	 * @since 0.3.0
	 *
	 * @param array<string, int|string> $args Query arguments.
	 */
	public static function url( array $args = array() ): string {
		return add_query_arg(
			array_merge(
				array(
					'page' => BuilderHooks::PAGE,
					'tab'  => BuilderHooks::TAB_IMPORT,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Style the tables.
	 *
	 * @since 0.3.0
	 */
	public function styles(): void {
		// A handle of the plugin's own with no file, not one another enqueues: WordPress prints what is added to it
		// and asks for nothing (D-450).
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, self::STYLES );
		wp_enqueue_style( self::STYLE );
		// The admin kit draws the file's form and the import's tables in front of the server's (D-631).
		Assets::enqueue( 'import', CBUILD_PATH, CBUILD_URL );
	}

	/**
	 * What the form sent asked for, once who sent it may ask and the nonce is theirs.
	 */
	private static function asked(): string {
		if ( ! isset( $_POST['cbuild_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return '';
		}
		check_admin_referer( self::NONCE );
		return is_string( $_POST['cbuild_action'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_action'] ) ) : '';
	}

	/**
	 * The sheet, when the export's form was sent.
	 *
	 * @since 0.3.0
	 *
	 * @return string|null The file's text, or null when it was not asked for.
	 */
	public function download(): ?string {
		// A byte-order mark first: without it a spreadsheet reads the names' accents as another alphabet.
		return 'export' === self::asked() ? "\xEF\xBB\xBF" . $this->export->text() : null;
	}

	/**
	 * Act on a form that was sent.
	 *
	 * @since 0.3.0
	 *
	 * @return string|null Where to go next, or null to draw the page: nothing was sent, or the file was refused.
	 */
	public function handle(): ?string {
		$action = self::asked();
		if ( 'discard' === $action ) {
			$this->import->discard();
			return self::url( array( 'notice' => 'discarded' ) );
		}
		if ( 'confirm' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in asked().
			$token = isset( $_POST['cbuild_token'] ) && is_string( $_POST['cbuild_token'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_token'] ) ) : '';
			return self::url( array( 'notice' => $this->import->confirm( $token, get_current_user_id() ) ? 'started' : 'stale' ) );
		}
		if ( 'read' !== $action ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in asked().
		$key       = isset( $_POST['cbuild_key'] ) && is_string( $_POST['cbuild_key'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_key'] ) ) : '';
		$this->key = SpecSheet::SKU === $key ? SpecSheet::SKU : SpecSheet::ID;
		try {
			$this->refused = $this->import->read( $this->uploads->csv( self::FILE, SpecImport::MAX_BYTES ), $this->key, wc_get_price_decimal_separator(), get_current_user_id() );
		} catch ( UploadRefused $refused ) {
			$this->refused = array( $refused->getMessage() );
		}
		return array() === $this->refused ? self::url() : null;
	}

	/**
	 * Draw the tab: the export, the form that reads a file, and the import in hand.
	 *
	 * @since 0.3.0
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chooses what is shown and changes nothing.
		$notice = self::notice( isset( $_GET['notice'] ) && is_string( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '' );
		$failed = false;
		// An import left running with no job, by a request that died or a deactivation, gets its job back here.
		if ( $this->import->resume() ) {
			$notice = __( 'The import had stopped part way and has been started again from where it was.', 'creative-skateboard-builder' );
		}
		$state  = $this->import->state();
		$status = $state->status ?? '';
		if ( ImportState::FAILED === $status ) {
			$failed = true;
			$notice = __( 'The import stopped: a batch failed four times. The parts before it were written. WooCommerce > Status > Logs has the reason.', 'creative-skateboard-builder' );
		}
		$problems = array_map( Sentences::fileRefused( ... ), $this->refused );
		if ( array() !== $problems ) {
			$failed = true;
			$notice = __( 'The file was not read. Nothing has changed.', 'creative-skateboard-builder' );
		}

		$counts  = array(
			'rows'    => $state->total ?? 0,
			'done'    => min( $state->cursor ?? 0, $state->total ?? 0 ),
			'changed' => $state->changed ?? 0,
			'same'    => $state->same ?? 0,
			'refused' => 0,
		);
		$wrong   = array();
		$changes = array();
		$rows    = array();
		if ( null !== $state && ImportState::WAITING === $status ) {
			$summary           = SpecImport::summary( $this->import->plan( $state, 0, $state->total ) );
			$wrong             = $summary['refused'];
			$counts['changed'] = count( $summary['changed'] );
			$counts['same']    = $summary['same'];
			foreach ( $wrong as $left ) {
				$rows[ $left['row'] ] = true;
			}
			foreach ( $summary['changed'] as $row ) {
				$part = '' === $row['name'] ? $row['sku'] : $row['name'];
				foreach ( $row['changes'] as $change ) {
					$changes[] = array(
						'row'    => $row['row'],
						'part'   => $part,
						'column' => self::column( $change['key'] ),
						'from'   => self::shown( $change['key'], $change['from'] ),
						'to'     => self::shown( $change['key'], $change['to'] ),
					);
				}
			}
		} else {
			$wrong = $state->refused ?? array();
			foreach ( $wrong as $left ) {
				$rows[ $left['row'] ] = true;
			}
		}
		$counts['refused'] = count( $rows );
		$listed            = array();
		foreach ( array_slice( $wrong, 0, self::SHOWN ) as $entry ) {
			$listed[] = array(
				'row'     => $entry['row'],
				'part'    => $entry['part'],
				'column'  => self::column( $entry['key'] ),
				'problem' => Sentences::rowProblem( $entry['code'], $entry['text'] ),
			);
		}
		// The kit's tables carry every row the page has, up to their limit, and page them (D-631).
		$tables  = array_map(
			static fn( Table $table ): Table => $table->beyond() > 0
				/* translators: %s: how many more rows a list has than it shows. */
				? $table->footnote( sprintf( _n( 'And %s more.', 'And %s more.', $table->beyond(), 'creative-skateboard-builder' ), number_format_i18n( $table->beyond() ) ) )
				: $table,
			array(
				'changes' => self::changesTable( $changes ),
				'wrong'   => self::wrongTable( $wrong ),
			)
		);
		$more    = array(
			'wrong'   => count( $wrong ) - count( $listed ),
			'changes' => max( 0, count( $changes ) - self::SHOWN ),
		);
		$wrong   = $listed;
		$changes = array_slice( $changes, 0, self::SHOWN );
		$token   = $state->token ?? '';
		$mine    = get_current_user_id() === ( $state->by ?? 0 );
		$tabs    = BuilderHooks::tabs( BuilderHooks::TAB_IMPORT );
		$nonce   = self::NONCE;
		$file    = self::FILE;
		$back    = self::url();
		$step    = array(
			ImportState::WAITING => self::STEP_CHECK,
			ImportState::RUNNING => self::STEP_IMPORT,
		)[ $status ] ?? self::STEP_CHOOSE;
		$steps   = self::steps();
		$choose  = self::form( $this->key, implode( ' ', $problems ) );
		$matched = $this->key;
		$part    = self::FILE_PART;
		include CBUILD_PATH . 'templates/admin/import.php';
	}

	/**
	 * The three steps, named, in order (D-631).
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, string> Each step's name, by step.
	 */
	public static function steps(): array {
		return array(
			self::STEP_CHOOSE => __( 'Choose the file', 'creative-skateboard-builder' ),
			self::STEP_CHECK  => __( 'Check what changes', 'creative-skateboard-builder' ),
			self::STEP_IMPORT => __( 'Import', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The file's form, as the admin kit draws it: the file field as the server drew it, and what parts are matched by
	 * as two choices, in one card (D-631). A refused file is the kit's refusal on the file field, so its summary is
	 * printed first and takes focus, and the choice that was sent is kept (#202).
	 *
	 * @since 1.5.0
	 * @since 1.6.0 What parts are matched by, and why the file was refused.
	 *
	 * @param string $key     What parts are matched by: sku, or id for anything else.
	 * @param string $refused Why the file was refused, translated; '' when it was not.
	 */
	public static function form( string $key = SpecSheet::ID, string $refused = '' ): Form {
		$errors = '' === $refused ? Errors::none() : Errors::none()->with( 'file', $refused );
		return Form::of(
			'cbuild-import',
			array(
				// The summary's link, with no script, goes to the file's own input, not the part around it.
				Field::drawn( 'file', __( 'CSV file, 2 MB and 5,000 rows at most', 'creative-skateboard-builder' ), self::FILE_PART )->at( 'cbuild-file' ),
				Field::of( 'key', 'cbuild_key', __( 'Match parts by', 'creative-skateboard-builder' ), 'text' )
					->control( 'radio' )
					->choices(
						array(
							'id'  => __( 'Product ID, the id column', 'creative-skateboard-builder' ),
							'sku' => __( 'SKU, the sku column', 'creative-skateboard-builder' ),
						)
					)
					->value( SpecSheet::SKU === $key ? SpecSheet::SKU : SpecSheet::ID )
					->at( 'cbuild-key' ),
			),
			array(
				Card::of( 'choose', __( 'Choose the file', 'creative-skateboard-builder' ), array( 'file', 'key' ) )->alwaysOpen()
					->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'A row for each part and a column for each spec. Start from the export, which has a row for every part.', 'creative-skateboard-builder' ) ),
			)
		)->failed( $errors );
	}

	/**
	 * What a waiting import would change, as the kit's table: filtered by spec and searched by part (D-631).
	 *
	 * @param list<array{row: int, part: string, column: string, from: string, to: string}> $changes The changes.
	 */
	private static function changesTable( array $changes ): Table {
		$specs = array_values( array_unique( array_column( $changes, 'column' ) ) );
		sort( $specs );
		$rows = array();
		foreach ( $changes as $at => $change ) {
			$rows[] = array(
				'id'   => (string) $at,
				'row'  => (string) $change['row'],
				'part' => $change['part'],
				'spec' => $change['column'],
				'from' => $change['from'],
				'to'   => $change['to'],
			);
		}
		return Table::of(
			'cbuild-changes',
			__( 'What would change', 'creative-skateboard-builder' ),
			array(
				'row'  => __( 'Row', 'creative-skateboard-builder' ),
				'part' => __( 'Part', 'creative-skateboard-builder' ),
				'spec' => __( 'Spec', 'creative-skateboard-builder' ),
				'from' => __( 'Now', 'creative-skateboard-builder' ),
				'to'   => __( 'After', 'creative-skateboard-builder' ),
			)
		)
			->numbered( 'row' )
			// The part as the title at every width, as core's tables have one (D-1000).
			->titled( 'part' )
			// A phone shows the part, the spec under it, and Now and After (D-792).
			->narrow( 'part', 'spec', array( 'from', 'to' ) )
			->searched( array( 'part' ), __( 'Search by part', 'creative-skateboard-builder' ) )
			->filtered( 'spec', array_combine( $specs, $specs ) )
			->paged( 50 )
			->empty( __( 'No change matches.', 'creative-skateboard-builder' ) )
			->listed( $rows );
	}

	/**
	 * The rows that cannot be read, as the kit's table: filtered by column (D-631).
	 *
	 * @param list<array{row: int, part: string, key: string, code: string, text: string}> $wrong The problems.
	 */
	private static function wrongTable( array $wrong ): Table {
		$rows    = array();
		$columns = array();
		foreach ( $wrong as $at => $entry ) {
			$column             = self::column( $entry['key'] );
			$columns[ $column ] = $column;
			$rows[]             = array(
				'id'      => (string) $at,
				'row'     => (string) $entry['row'],
				'part'    => $entry['part'],
				'column'  => $column,
				'problem' => Sentences::rowProblem( $entry['code'], $entry['text'] ),
			);
		}
		ksort( $columns );
		return Table::of(
			'cbuild-wrong',
			__( 'Rows that cannot be read', 'creative-skateboard-builder' ),
			array(
				'row'     => __( 'Row', 'creative-skateboard-builder' ),
				'part'    => __( 'Part', 'creative-skateboard-builder' ),
				'column'  => __( 'Column', 'creative-skateboard-builder' ),
				'problem' => __( 'What is wrong', 'creative-skateboard-builder' ),
			)
		)
			->numbered( 'row' )
			->titled( 'part' )
			->sized( 'problem', '16rem', '24rem' )
			// A phone shows the part, what is wrong under it, and the column (D-792).
			->narrow( 'part', 'problem', array( 'column' ) )
			->filtered( 'column', $columns )
			->paged( 50 )
			->empty( __( 'No row matches.', 'creative-skateboard-builder' ) )
			->listed( $rows );
	}

	/**
	 * A column's name as a person reads it.
	 *
	 * @param string $name The column.
	 */
	private static function column( string $name ): string {
		$key = SpecKey::tryFrom( $name );
		if ( null !== $key ) {
			return Labels::spec( $key );
		}
		$columns = array(
			SpecSheet::ID    => __( 'ID', 'creative-skateboard-builder' ),
			SpecSheet::SKU   => __( 'SKU', 'creative-skateboard-builder' ),
			SpecSheet::TABLE => __( 'Maker\'s chart', 'creative-skateboard-builder' ),
			SpecSheet::SIZE  => __( 'Size in the chart', 'creative-skateboard-builder' ),
			SpecSheet::LAYER => __( 'Layer image', 'creative-skateboard-builder' ),
		);
		return $columns[ $name ] ?? $name;
	}

	/**
	 * A value as a person reads it, and a word for none.
	 *
	 * @param string $name The column.
	 * @param string $text The value.
	 */
	private static function shown( string $name, string $text ): string {
		if ( '' === $text ) {
			return __( 'Nothing', 'creative-skateboard-builder' );
		}
		$key = SpecKey::tryFrom( $name );
		return null === $key ? $text : Labels::value( $key, $text );
	}

	/**
	 * What a notice says.
	 *
	 * @param string $code The notice asked for.
	 */
	private static function notice( string $code ): string {
		$notices = array(
			'started'   => __( 'The import has started. It runs in the background, 100 rows at a time.', 'creative-skateboard-builder' ),
			'discarded' => __( 'The file was discarded. Nothing was changed.', 'creative-skateboard-builder' ),
			'stale'     => __( 'That import is no longer waiting. Choose the file again.', 'creative-skateboard-builder' ),
		);
		return $notices[ $code ] ?? '';
	}
}
