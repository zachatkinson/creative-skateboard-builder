<?php
/**
 * Reads the specs sheet, shows what it would change, and writes it once confirmed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\NamedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartLayers;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drives a specs import's lifecycle (spec: Admin, Import and export): a file read waits, is confirmed by the user who
 * sent it, and is written a batch at a time in the background, each batch planned again so what is written is what
 * the shop holds when it runs. SheetReader reads the file and ImportPlan says what each row would do (the cohesion
 * review's C-45, D-1224); nothing is written until the import is confirmed.
 *
 * @since 0.3.0
 */
final class SpecImport {

	/**
	 * The job's action. `Support\Options` lists the same name, and a test holds the two together.
	 */
	public const string JOB = 'cbuild_import';

	/**
	 * Rows in one batch, the most a file may hold, its most bytes, and how long one waits to be confirmed.
	 */
	public const int BATCH     = 100;
	public const int MAX_ROWS  = 5000;
	public const int MAX_BYTES = 2097152;
	public const int KEEP      = ImportExpiry::KEEP;

	/**
	 * Seconds before a failed batch's first retry; each later one waits twice as long.
	 */
	public const int RETRY_AFTER = 60;

	/**
	 * Why a file is not read.
	 */
	public const string FILE_BIG     = 'file_too_big';
	public const string FILE_NOT_UTF = 'file_not_utf8';
	public const string FILE_EMPTY   = 'file_empty';
	public const string ROWS_MANY    = 'rows_too_many';
	public const string KEY_COLUMN   = 'key_column_missing';
	public const string COLUMN_TWICE = 'column_twice';
	public const string NO_SPECS     = 'no_spec_columns';
	public const string BUSY         = 'import_running';

	/**
	 * Why a row is not written. A cell's problem carries `SpecWriter`'s code or the domain's.
	 */
	public const string KEY_MISSING   = 'key_missing';
	public const string KEY_TWICE     = 'key_twice';
	public const string PART_MISSING  = 'part_missing';
	public const string SKU_MISMATCH  = 'sku_mismatch';
	public const string TABLE_UNKNOWN = 'table_unknown';
	public const string TABLE_TWICE   = 'table_ambiguous';

	/**
	 * A row's `layer` that leaves the part's Layer image as it is.
	 */
	public const int KEEP_LAYER = -1;

	/**
	 * Reads a file into rows (D-1224).
	 *
	 * @var SheetReader
	 */
	private SheetReader $reader;

	/**
	 * Says what each row would do (D-1224).
	 *
	 * @var ImportPlan
	 */
	private ImportPlan $planner;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param PartSpecs   $parts  What each product holds.
	 * @param SpecTables  $tables The charts.
	 * @param SpecWriter  $writer Checks each row.
	 * @param ImportStore $store  Where the import waits.
	 * @param Queue       $queue  The background queue.
	 * @param Clock       $clock  The time.
	 * @param Logger      $logger Where failures go.
	 * @param LayerNeeds  $needs  @since 1.7.0. What the picture needs of a page's parts, read together. Required
	 *                            from 1.8.0 (D-1956).
	 */
	public function __construct(
		private PartSpecs $parts,
		SpecTables $tables,
		SpecWriter $writer,
		private ImportStore $store,
		private Queue $queue,
		private Clock $clock,
		private Logger $logger,
		private LayerNeeds $needs
	) {
		$this->reader  = new SheetReader( $parts, $clock );
		$this->planner = new ImportPlan( $parts, $tables, $writer );
	}

	/**
	 * The parts' own layer images, which a batch assigns. Without them the `layer_image` column is passed over, as a
	 * 0.9.0 container builds this class (D-208).
	 *
	 * @var PartLayers|null
	 */
	private ?PartLayers $layers = null;

	/**
	 * A copy with the `layer_image` column read and written (Cowork's 1.0.0 request; D-287).
	 *
	 * @since 1.0.0
	 *
	 * @param LayerCheck       $check  Checks an image as the Layer image field does.
	 * @param PartLayers       $layers The parts' own layer images, and the Media Library's by name.
	 * @param NamedLayers|null $named @since 1.7.0. The Media Library's images by a page's names, looked up together.
	 *                                Null only where 1.6.0's container adds the layers, and each name is then looked
	 *                                up alone, as 1.6.0 did (D-1352).
	 */
	public function withLayers( LayerCheck $check, PartLayers $layers, ?NamedLayers $named = null ): self {
		$copy          = clone $this;
		$copy->layers  = $layers;
		$copy->planner = $this->planner->withLayers( $check, $layers, $this->needs, $named );
		return $copy;
	}

	/**
	 * The packs a batch lists wheels in, since 1.8.0, given by the container through `withPacks()`. Without them the
	 * `pack_wheels` column is passed over, as an earlier release's container builds this class (D-208, D-1902).
	 *
	 * @var WheelPacks|null
	 */
	private ?WheelPacks $packs = null;

	/**
	 * The `pack_wheels` column's reader, made with the packs and handed to the plan (D-1902).
	 *
	 * @var PackColumn|null
	 */
	private ?PackColumn $column = null;

	/**
	 * A copy with the `pack_wheels` column read and written (M18, L2-3, D-1902).
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks $packs The packs.
	 */
	public function withPacks( WheelPacks $packs ): self {
		$copy         = clone $this;
		$copy->packs  = $packs;
		$copy->column = new PackColumn( $packs, $this->parts );
		return $copy;
	}

	/**
	 * Read a file's text into rows that wait to be confirmed, in place of any that waited before. Nothing is
	 * written to a product.
	 *
	 * @since 0.3.0
	 *
	 * @param string $text      The file's text.
	 * @param string $key       The column rows are matched by: `id` or `sku`.
	 * @param string $separator The shop's decimal separator.
	 * @param int    $by        The user who sent it, who alone may confirm it.
	 * @return list<string> Why the file was not read; none when it now waits.
	 */
	public function read( string $text, string $key = SpecSheet::ID, string $separator = '.', int $by = 0 ): array {
		$this->resume();
		if ( ImportState::RUNNING === $this->state()?->status ) {
			return array( self::BUSY );
		}
		$state = $this->reader->read( $text, $key, $separator, $by );
		if ( is_array( $state ) ) {
			return $state;
		}
		$this->store->save( $state->toArray() );
		// Forgotten at its hour with nothing reading it, the sender's ID with it (S9-4, D-1584): the one clear, for the
		// file read last, as this one replaces any that waited.
		$this->queue->cancelAll( ImportExpiry::JOB );
		$this->queue->scheduleUnique( $state->at + self::KEEP + 1, ImportExpiry::JOB );
		return array();
	}

	/**
	 * The import in hand, or null when there is none. One that waited too long to be confirmed is forgotten.
	 *
	 * @since 0.3.0
	 */
	public function state(): ?ImportState {
		$state = ImportState::fromArray( $this->store->load() );
		if ( null !== $state && ImportState::WAITING === $state->status && $this->clock->now()->getTimestamp() - $state->at > self::KEEP ) {
			$this->store->clear();
			return null;
		}
		return $state;
	}

	/**
	 * Give a running import its job back when it has none. A batch that died with its request, or a deactivation
	 * that cancelled the queue, leaves the import running with nothing to run it; without this it would refuse
	 * every new file for good. The job starts from the saved place, and a batch run twice writes the same values.
	 *
	 * @since 0.3.0
	 *
	 * @return bool Whether it had stopped and was queued again.
	 */
	public function resume(): bool {
		if ( ImportState::RUNNING !== $this->state()?->status || $this->queue->isPending( self::JOB ) ) {
			return false;
		}
		$this->queue->enqueueUnique( self::JOB );
		return true;
	}

	/**
	 * Forget an import that waits, or one that has finished. One that is running is left to finish.
	 *
	 * @since 0.3.0
	 */
	public function discard(): void {
		if ( ImportState::RUNNING !== $this->state()?->status ) {
			$this->store->clear();
		}
	}

	/**
	 * Confirm the import that waits: it runs in the background, a batch at a time.
	 *
	 * @since 0.3.0
	 *
	 * @param string $token The token of the import that was shown.
	 * @param int    $by    The user who confirms it.
	 * @return bool Whether that import was waiting, and was this user's.
	 */
	public function confirm( string $token, int $by = 0 ): bool {
		if ( ! $this->start( $token, $by ) ) {
			return false;
		}
		$this->queue->enqueueUnique( self::JOB );
		return true;
	}

	/**
	 * Confirm the import that waits and write it in this process, a batch after another, for the command line.
	 * Nothing is queued: a queue runner would take a queued batch and run it beside this one, and count its rows
	 * twice. A batch that fails stops the run, and its retry is the queue's.
	 *
	 * @since 0.3.0
	 *
	 * @param string $token The token of the import that was shown.
	 * @param int    $by    The user who confirms it.
	 * @return ImportState|null Where it ended, or null when that import was not waiting or not this user's.
	 */
	public function runNow( string $token, int $by = 0 ): ?ImportState {
		if ( ! $this->start( $token, $by ) ) {
			return null;
		}
		do {
			$this->run( false );
			$state = $this->state();
		} while ( null !== $state && ImportState::RUNNING === $state->status && 0 === $state->failures );
		return $state;
	}

	/**
	 * Mark the waiting import as started, when it is the one shown and this user's.
	 *
	 * @param string $token The token of the import that was shown.
	 * @param int    $by    The user who confirms it.
	 */
	private function start( string $token, int $by ): bool {
		$state = $this->state();
		if ( null === $state || ImportState::WAITING !== $state->status || $token !== $state->token || $by !== $state->by ) {
			return false;
		}
		$this->store->save( $state->started()->toArray() );
		return true;
	}

	/**
	 * What some of an import's rows would do now.
	 *
	 * @since 0.3.0
	 *
	 * @param ImportState $state The import.
	 * @param int         $from  The first row, from 0.
	 * @param int         $count How many rows.
	 * @return list<array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}>
	 *         A row is counted from 2: the heading is row 1.
	 */
	public function plan( ImportState $state, int $from, int $count ): array {
		return $this->planner->plan( $state, $from, $count, $this->column );
	}

	/**
	 * The job: one batch from where the import has got to, its place saved, and the next batch queued. A batch run
	 * twice writes the same values; rows it had already written count the second time as changing nothing.
	 *
	 * @since 0.3.0
	 *
	 * @param bool $queued Whether the next batch is queued. The command line runs its batches itself.
	 */
	public function run( bool $queued = true ): void {
		$state = $this->state();
		if ( null === $state || ImportState::RUNNING !== $state->status ) {
			return;
		}
		$now = $this->clock->now()->getTimestamp();
		try {
			$summary = self::summary( $this->plan( $state, $state->cursor, self::BATCH ) );
			foreach ( $summary['changed'] as $row ) {
				$this->parts->write( $row['part'], $row['fields'], $row['table'], $row['size'] );
				if ( self::KEEP_LAYER !== $row['layer'] && null !== $this->layers ) {
					$this->layers->assign( $row['part'], $row['layer'] );
				}
				if ( null !== ( $row['pack'] ?? null ) && null !== $this->packs ) {
					$this->packs->write( $row['part'], $row['pack'] );
				}
			}
			$changed = count( $summary['changed'] );
			$same    = $summary['same'];
			$refused = $summary['refused'];
		} catch ( Throwable $failure ) {
			$failed = $state->failed( $now );
			$this->store->save( $failed->toArray() );
			$this->logger->log(
				Logger::ERROR,
				'A batch of the specs import failed.',
				array(
					'row'      => $state->cursor + 2,
					'failures' => $failed->failures,
					'error'    => $failure->getMessage(),
				)
			);
			if ( ImportState::RUNNING === $failed->status ) {
				$this->queue->schedule( $now + self::RETRY_AFTER * 2 ** $state->failures, self::JOB );
			}
			return;
		}
		$next = $state->advanced( self::BATCH, $changed, $same, $refused, $now );
		$this->store->save( $next->toArray() );
		if ( $queued && ImportState::RUNNING === $next->status ) {
			// Plain, not unique: this action is still running, and the unique check counts it.
			$this->queue->enqueue( self::JOB );
		}
	}

	/**
	 * A plan's rows sorted once: the rows that change a part, how many change nothing, and each problem with its row.
	 *
	 * @since 0.4.0
	 *
	 * @param list<array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}> $plan Rows, as `plan()` gives them.
	 * @return array{changed: list<array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}>, same: int, refused: list<array{row: int, part: string, key: string, code: string, text: string}>, rows: int}
	 */
	public static function summary( array $plan ): array {
		return ImportPlan::summary( $plan );
	}
}
