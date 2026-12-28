<?php
/**
 * Import and export, at WooCommerce > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use CreativeBranding\SkateboardBuilder\Admin\Import\ImportActions;
use CreativeBranding\SkateboardBuilder\Admin\Import\ImportReport;
use CreativeBranding\SkateboardBuilder\Admin\Import\ReportTables;
use CreativeBranding\SkateboardBuilder\Port\Uploads;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\MatchKey;
use CreativeBranding\SkateboardBuilder\Service\SheetMark;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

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
	public const string NONCE = 'cbuild_import';
	public const string FILE  = 'cbuild_file';

	/**
	 * The most rows of changes, and of problems, the page lists.
	 */
	public const int SHOWN = 200;

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 */
	private const string STYLE = 'cbuild-import';

	/**
	 * The step a waiting import is at, and a running one's, and every other's (D-631).
	 */
	public const string STEP_CHOOSE = 'choose';
	public const string STEP_CHECK  = 'check';
	public const string STEP_IMPORT = 'import';

	/**
	 * The file field's own part of the form, which the kit shows as the server drew it.
	 */
	private const string FILE_PART = 'cbuild-file-field';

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
		return BuilderPage::url( BuilderHooks::TAB_IMPORT, $args );
	}

	/**
	 * Style the tables.
	 *
	 * @since 0.3.0
	 */
	public function styles(): void {
		InlineStyles::add( self::STYLE, array(), InlineStyles::SCROLL, InlineStyles::IMPORT );
		// The admin kit draws the file's form and the import's tables in front of the server's (D-631).
		KitAssets::enqueue( 'import', CBUILD_PATH, CBUILD_URL );
	}

	/**
	 * The sheet, when the export's form was sent.
	 *
	 * @since 0.3.0
	 *
	 * @return string|null The file's text, or null when it was not asked for.
	 */
	public function download(): ?string {
		// The mark `wp cbuild specs export` writes too: without it a spreadsheet reads the names' accents as another alphabet.
		return 'export' === ImportActions::asked() ? SheetMark::marked( $this->export->text() ) : null;
	}

	/**
	 * Act on a form that was sent, as `Import\ImportActions` does it.
	 *
	 * @since 0.3.0
	 *
	 * @return string|null Where to go next, or null to draw the page: nothing was sent, or the file was refused.
	 */
	public function handle(): ?string {
		$answer        = ( new ImportActions( $this->import, $this->uploads ) )->handle();
		$this->refused = $answer->refused;
		$this->key     = $answer->key;
		return $answer->next;
	}

	/**
	 * Draw the tab: the export, the form that reads a file, and the import in hand.
	 *
	 * @since 0.3.0
	 */
	public function render(): void {
		if ( ! StaffCapability::held() ) {
			return;
		}
		// An import left running with no job, by a request that died or a deactivation, gets its job back here.
		$resumed             = $this->import->resume();
		$state               = $this->import->state();
		$status              = $state->status ?? '';
		$problems            = array_map( Sentences::fileRefused( ... ), $this->refused );
		[ $notice, $failed ] = self::said( $resumed, $status, array() !== $problems );

		$report  = ImportReport::of( $state, $this->import );
		$counts  = $report->counts;
		$listed  = array_slice( $report->worded(), 0, self::SHOWN );
		$tables  = ReportTables::of( $report );
		$more    = array(
			'wrong'   => count( $report->wrong ) - count( $listed ),
			'changes' => max( 0, count( $report->changes ) - self::SHOWN ),
		);
		$wrong   = $listed;
		$changes = array_slice( $report->changes, 0, self::SHOWN );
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
		$choose  = self::form( $this->key, ListWords::sentencesOf( $problems ) );
		$matched = $this->key;
		$part    = self::FILE_PART;
		include CBUILD_PATH . 'templates/admin/import.php';
	}

	/**
	 * What the tab says above the import, and whether it is of something refused: a file not read, then an import that
	 * stopped, then one started again, then the notice the address asks for.
	 *
	 * @param bool   $resumed Whether an import that had stopped was started again in this request.
	 * @param string $status  The import's status, '' for none.
	 * @param bool   $refused Whether the file sent was not read.
	 * @return array{0: string, 1: bool}
	 */
	private static function said( bool $resumed, string $status, bool $refused ): array {
		if ( $refused ) {
			return array( __( 'The file was not read. Nothing was changed.', 'creative-skateboard-builder' ), true );
		}
		if ( ImportState::FAILED === $status ) {
			/* translators: %s: how many times a batch is tried, such as 4. */
			return array( sprintf( _n( 'The import stopped: a batch failed %s time. The parts before it were written. WooCommerce > Status > Logs has the reason.', 'The import stopped: a batch failed %s times. The parts before it were written. WooCommerce > Status > Logs has the reason.', ImportState::MAX_FAILURES, 'creative-skateboard-builder' ), number_format_i18n( ImportState::MAX_FAILURES ) ), true );
		}
		if ( $resumed ) {
			return array( __( 'The import had stopped part way and has been started again from where it was.', 'creative-skateboard-builder' ), false );
		}
		return array( self::notice( ScreenNotice::read() ), false );
	}

	/**
	 * The three steps, named, in order (D-631).
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, string> Each step's name, by step.
	 */
	private static function steps(): array {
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
				Field::drawn( 'file', self::fileLabel(), self::FILE_PART )->at( 'cbuild-file' ),
				Field::of( 'key', 'cbuild_key', __( 'Match parts by', 'creative-skateboard-builder' ), 'text' )
					->control( 'radio' )
					->choices(
						array(
							SpecSheet::ID  => __( 'Product ID, the id column', 'creative-skateboard-builder' ),
							SpecSheet::SKU => __( 'SKU, the sku column', 'creative-skateboard-builder' ),
						)
					)
					->value( MatchKey::of( $key ) )
					->at( 'cbuild-key' ),
			),
			array(
				Card::of( 'choose', __( 'Choose the file', 'creative-skateboard-builder' ), array( 'file', 'key' ) )->alwaysOpen()
					->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'A row for each part and a column for each spec. Start from the export, which has a row for every part.', 'creative-skateboard-builder' ) ),
			)
		)->failed( $errors );
	}

	/**
	 * The file field's label, with the size and the rows the import takes.
	 */
	private static function fileLabel(): string {
		return sprintf(
			/* translators: 1: the largest file the import takes, such as 2 MB. 2: the most rows it takes, such as 5,000. */
			__( 'CSV file, %1$s and %2$s rows at most', 'creative-skateboard-builder' ),
			Cast::str( size_format( SpecImport::MAX_BYTES ) ),
			PlainNumber::of( SpecImport::MAX_ROWS )
		);
	}

	/**
	 * What a notice says.
	 *
	 * @param string $code The notice asked for.
	 */
	private static function notice( string $code ): string {
		$notices = array(
			/* translators: %s: how many rows a batch of the import reads, such as 100. */
			ScreenNotice::IMPORT_STARTED   => sprintf( __( 'The import has started. It runs in the background, %s rows at a time.', 'creative-skateboard-builder' ), PlainNumber::of( SpecImport::BATCH ) ),
			ScreenNotice::IMPORT_DISCARDED => __( 'The file was discarded. Nothing was changed.', 'creative-skateboard-builder' ),
			ScreenNotice::IMPORT_STALE     => __( 'That import is no longer waiting. Choose the file again.', 'creative-skateboard-builder' ),
		);
		return $notices[ $code ] ?? '';
	}
}
