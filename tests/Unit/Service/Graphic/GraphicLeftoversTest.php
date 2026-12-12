<?php
/**
 * GraphicLeftovers, and the retention's sweep of files with no record.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Audit SEC-3 and UPD-4 (D-2272): a graphic's file goes whenever its record is deleted, by any path, and the day's
 * retention deletes the files with no record older than the retention for a graphic no order holds.
 */
final class GraphicLeftoversTest extends TestCase {

	private const int DAY = 86400;

	private InMemoryGraphics $graphics;

	private FakeLogger $logger;

	private GraphicLeftovers $leftovers;

	private FakeClock $clock;

	protected function setUp(): void {
		$this->graphics  = new InMemoryGraphics();
		$this->logger    = new FakeLogger();
		$this->leftovers = new GraphicLeftovers( $this->graphics, $this->graphics, $this->logger );
		$this->clock     = new FakeClock();
	}

	public function test_a_records_files_of_either_type_go_with_it_and_nothing_else(): void {
		$token                    = str_repeat( 'a1', 16 );
		$this->graphics->files    = array(
			$token . '.png'                 => 'bytes',
			$token . '.jpg'                 => 'bytes',
			str_repeat( 'b2', 16 ) . '.png' => 'bytes',
			'index.php'                     => 'rules',
			'index.png'                     => 'a file of the shop\'s',
		);
		$this->leftovers->forget( $token );
		self::assertSame( array( str_repeat( 'b2', 16 ) . '.png', 'index.php', 'index.png' ), array_keys( $this->graphics->files ) );
		$this->leftovers->forget( 'index' );
		$this->leftovers->forget( '../' . str_repeat( 'b', 29 ) );
		self::assertCount( 3, $this->graphics->files, 'a name that is no token is never a path' );
		self::assertSame( array(), $this->logger->lines );
	}

	// D-2297's display copies (S2): a record deleted by another path takes its display copy too, of either type.
	public function test_a_records_display_copies_go_with_it(): void {
		$token                 = str_repeat( 'a1', 16 );
		$other                 = str_repeat( 'b2', 16 );
		$this->graphics->files = array(
			$token . '.png'      => 'bytes',
			$token . '-view.webp' => 'bytes',
			$token . '-view.png' => 'bytes',
			$token . '-view.jpg' => 'bytes',
			$other . '-view.webp' => 'bytes',
		);
		$this->leftovers->forget( $token );
		self::assertSame( array( $other . '-view.webp' ), array_keys( $this->graphics->files ) );
	}

	// D-2297: a display copy whose record is gone is swept like the print file, and one whose record stays is not.
	public function test_the_sweep_deletes_a_display_copy_with_no_record(): void {
		$now = $this->clock->timestamp();
		$this->file( 'aa', $now - 8 * self::DAY );
		$this->file( 'bb', $now - 8 * self::DAY, true );
		foreach ( array( 'aa', 'bb' ) as $mark ) {
			$this->graphics->files[ str_repeat( $mark, 16 ) . '-view.webp' ]   = 'bytes';
			$this->graphics->written[ str_repeat( $mark, 16 ) . '-view.webp' ] = $now - 8 * self::DAY;
		}
		self::assertSame( 2, $this->leftovers->sweep( $now ) );
		self::assertSame( array( $this->fileOf( 'bb' ), str_repeat( 'bb', 16 ) . '-view.webp' ), array_keys( $this->graphics->files ) );
	}

	// A4's audit, A-2 (D-2685): a record deleted by another path, a network's account deletion or `wp post delete`,
	// takes its lines' print files too, and the sweep deletes one whose record is gone; another graphic's stay. It
	// does not cover the network's must-use file, which `GraphicKeysTest` and `GraphicKeepingTest` cover.
	public function test_a_records_print_files_go_with_it_and_the_sweep_deletes_one_left_alone(): void {
		$token                 = str_repeat( 'a1', 16 );
		$other                 = str_repeat( 'b2', 16 );
		$this->graphics->files = array(
			$token . '.png'         => 'bytes',
			$token . '.print.7.png' => 'print',
			$token . '.print.9.jpg' => 'print',
			$other . '.print.7.png' => 'another\'s',
		);
		$this->leftovers->forget( $token );
		self::assertSame( array( $other . '.print.7.png' ), array_keys( $this->graphics->files ) );
		$now                                                 = $this->clock->timestamp();
		$this->graphics->written[ $other . '.print.7.png' ] = $now - 8 * self::DAY;
		self::assertSame( 1, $this->leftovers->sweep( $now ) );
		self::assertSame( array(), $this->graphics->files );
	}

	public function test_a_file_that_stays_is_said_once_an_hour(): void {
		$token                       = str_repeat( 'a1', 16 );
		$this->graphics->files       = array( $token . '.png' => 'bytes' );
		$this->graphics->undeletable = array( $token . '.png', $token . '.jpg' );
		$this->leftovers->forget( $token );
		self::assertSame(
			array(
				array(
					'level'   => 'error',
					'message' => 'A shopper\'s graphic\'s file whose record is gone could not be deleted.',
					'context' => array(),
				),
			),
			$this->logger->lines
		);
		self::assertSame( array( 'graphic_file_not_deleted' => true ), $this->logger->keys );
	}

	public function test_the_sweep_deletes_old_files_with_no_record_alone(): void {
		$now = $this->clock->timestamp();
		$this->file( 'aa', $now - 8 * self::DAY );
		$this->file( 'bb', $now - 8 * self::DAY, true );
		$this->file( 'cc', $now - 7 * self::DAY );
		$this->file( 'dd', $now - 6 * self::DAY );
		$this->graphics->files['index.php'] = 'rules';
		self::assertSame( 1, $this->leftovers->sweep( $now - 7 * self::DAY ) );
		self::assertSame( array( $this->fileOf( 'bb' ), $this->fileOf( 'cc' ), $this->fileOf( 'dd' ), 'index.php' ), array_keys( $this->graphics->files ) );
	}

	public function test_the_sweep_counts_only_the_files_it_deleted(): void {
		$now = $this->clock->timestamp();
		$this->file( 'aa', $now - 8 * self::DAY );
		$this->file( 'bb', $now - 8 * self::DAY );
		$this->graphics->undeletable = array( $this->fileOf( 'aa' ) );
		self::assertSame( 1, $this->leftovers->sweep( $now ) );
		self::assertSame( array( $this->fileOf( 'aa' ) ), array_keys( $this->graphics->files ) );
		self::assertCount( 1, $this->logger->lines );
	}

	public function test_the_sweep_reads_as_many_files_as_a_run_reads_graphics(): void {
		for ( $i = 0; $i < GraphicJobs::BATCH * GraphicJobs::PAGES + 5; ++$i ) {
			$this->graphics->files[ sprintf( '%032x', $i ) . '.png' ] = 'bytes';
		}
		self::assertSame( GraphicJobs::BATCH * GraphicJobs::PAGES, $this->leftovers->sweep( $this->clock->timestamp() ) );
		self::assertCount( 5, $this->graphics->files, 'the rest the next day' );
	}

	// The release audit's UPD-2 (D-2836): the files of graphics that have their records, an order's kept 90 days, filled
	// the first files the folder listed every day, so a leftover past them was never reached. The whole folder is read.
	public function test_a_leftover_past_a_runs_worth_of_recorded_files_is_swept(): void {
		$most = GraphicJobs::BATCH * GraphicJobs::PAGES;
		for ( $i = 1; $i <= $most; ++$i ) {
			$token                              = sprintf( '%032x', $i );
			$this->graphics->files[ $token . '.png' ] = 'bytes';
			$this->graphics->records[ $token ]        = new Graphic( $token, 'user:1', GraphicType::Png, 10, 10, 5, new DateTimeImmutable( '@1' ), 0 );
		}
		$this->file( 'ff', 1 );
		self::assertSame( 0, $this->leftovers->sweep( $this->clock->timestamp() ), 'as 1.9.0 read it: the first files alone' );
		self::assertSame( 1, $this->leftovers->withWalk( $this->graphics )->sweep( $this->clock->timestamp() ) );
		self::assertArrayNotHasKey( $this->fileOf( 'ff' ), $this->graphics->files );
		self::assertCount( $most, $this->graphics->files, 'and no recorded file went' );
	}

	public function test_the_walks_batches_are_counted_together_and_the_sweep_given_a_walk_is_another(): void {
		$names = array();
		foreach ( array( 1, 2, 3 ) as $i ) {
			$names[]                             = sprintf( '%032x', $i ) . '.png';
			$this->graphics->files[ end( $names ) ] = 'bytes';
		}
		$walk   = new class( $names ) implements \CreativeBranding\SkateboardBuilder\Port\OldGraphicFiles {
			/** @param list<string> $names */
			public function __construct( private array $names ) {}

			public function each( int $before, int $size, \Closure $each ): void {
				$each( array( $this->names[0] ) ) && $each( array( $this->names[1], $this->names[2] ) );
			}
		};
		$walked = $this->leftovers->withWalk( $walk );
		self::assertNotSame( $this->leftovers, $walked, '1.9.0\'s sweep is left as it was' );
		self::assertSame( 3, $walked->sweep( $this->clock->timestamp() ) );
	}

	public function test_the_whole_folders_sweep_stops_at_a_runs_worth_of_deletions(): void {
		$most = GraphicJobs::BATCH * GraphicJobs::PAGES;
		for ( $i = 0; $i < $most + 5; ++$i ) {
			$this->graphics->files[ sprintf( '%032x', $i ) . '.png' ] = 'bytes';
		}
		self::assertSame( $most, $this->leftovers->withWalk( $this->graphics )->sweep( $this->clock->timestamp() ) );
		self::assertCount( 5, $this->graphics->files, 'the rest the next day' );
	}

	// The release audit's UPD-5 (D-2836): a sweep that threw ended the day's run before any record was read.
	public function test_a_sweep_that_throws_is_logged_and_the_days_retention_goes_on(): void {
		$purge                       = new GraphicPurge( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, $this->logger ), $this->clock, new FakeQueue(), $this->leftovers->withWalk( $this->graphics ), $this->logger );
		$this->graphics->folderFails = new \RuntimeException( '/srv/uploads/shopper', 13 );
		$this->file( 'aa', $this->clock->timestamp() - 30 * self::DAY, true );
		self::assertSame( 1, $purge->run( 0 ), 'the graphic past its days is deleted all the same' );
		self::assertSame(
			array(
				array(
					'level'   => 'error',
					'message' => 'The sweep of shoppers\' graphics\' leftover files failed; the retention went on.',
					'context' => array(
						'class' => 'RuntimeException',
						'code'  => 13,
					),
				),
			),
			$this->logger->lines
		);
	}

	// A4's audit, Routes F7 (D-2700): from 1.10.0 a file is stored under its token's stem, which no record names. The
	// sweep keeps a stem-named file whose stem is a record's, deletes one whose is no record's, and stops reading the
	// records once every name is found.
	public function test_the_sweep_matches_a_stored_name_to_its_records_stem(): void {
		$now  = $this->clock->timestamp();
		$held = str_repeat( 'b1', 16 );
		$this->file( 'aa', $now, true );
		$this->file( 'b1', $now, true );
		$this->file( 'cc', $now, true );
		$stem = (string) $this->graphics->stem( $held );
		$gone = (string) $this->graphics->stem( str_repeat( 'd1', 16 ) );
		unset( $this->graphics->files[ $this->fileOf( 'b1' ) ] );
		$this->graphics->files[ $stem . '.png' ]         = 'bytes';
		$this->graphics->files[ $stem . '.print.7.png' ] = 'print';
		$this->graphics->files[ $gone . '.png' ]         = 'bytes';
		foreach ( array_keys( $this->graphics->files ) as $name ) {
			$this->graphics->written[ $name ] = $now - 8 * self::DAY;
		}
		self::assertSame( 1, $this->leftovers->sweep( $now - 7 * self::DAY ) );
		self::assertArrayNotHasKey( $gone . '.png', $this->graphics->files, 'no record\'s' );
		self::assertArrayHasKey( $stem . '.png', $this->graphics->files, 'its record holds it' );
		self::assertArrayHasKey( $stem . '.print.7.png', $this->graphics->files, 'and its print file' );
		self::assertCount( 4, $this->graphics->files );
		self::assertSame( 1, $this->graphics->stemQueries, 'one ask for the names no record has as its token (D-2706)' );
		self::assertSame( array( $stem, $gone ), $this->graphics->stemsAsked, 'each stem once, as a list, however many files share it' );
	}

	public function test_the_sweep_reads_no_record_where_every_file_is_named_by_a_records_token(): void {
		$now = $this->clock->timestamp();
		$this->file( 'aa', $now - 8 * self::DAY, true );
		self::assertSame( 0, $this->leftovers->sweep( $now ) );
		self::assertSame( 0, $this->graphics->stemQueries );
	}

	// A4's lane audit, F2 (D-2705): where the folder's files were stored under another key, as after a database restored
	// from elsewhere, no name can be matched to a record's stem, so every file no record names by token stays, and the
	// sweep says why once an hour.
	public function test_the_sweep_keeps_every_file_where_the_key_changed_and_says_so_once(): void {
		$now = $this->clock->timestamp();
		$this->file( 'aa', $now - 8 * self::DAY );
		$this->file( 'bb', $now - 8 * self::DAY, true );
		$this->graphics->keyHeld = false;
		self::assertSame( 0, $this->leftovers->sweep( $now ) );
		self::assertSame( 0, $this->leftovers->sweep( $now ) );
		self::assertCount( 2, $this->graphics->files );
		self::assertSame( 0, $this->graphics->stemQueries, 'no record asked for stems the key can\'t make' );
		self::assertSame( array( 'graphic_name_key_changed' => true ), $this->logger->keys );
		self::assertCount( 1, $this->logger->lines, 'once' );
		self::assertSame( 'error', $this->logger->lines[0]['level'] ?? null );
	}

	public function test_the_sweep_says_nothing_of_the_key_where_it_holds(): void {
		$now = $this->clock->timestamp();
		$this->file( 'aa', $now - 8 * self::DAY );
		self::assertSame( 1, $this->leftovers->sweep( $now ) );
		self::assertSame( array(), $this->logger->keys );
	}

	public function test_the_days_run_sweeps_from_the_shops_retention_and_a_later_run_does_not(): void {
		$purge                    = new GraphicPurge( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, $this->logger ), $this->clock, new FakeQueue(), $this->leftovers, $this->logger );
		$this->graphics->settings = array( 'graphic_unordered_days' => 2 );
		$now                      = $this->clock->timestamp();
		$this->file( 'aa', $now - 2 * self::DAY - 1 );
		$this->file( 'bb', $now - 2 * self::DAY );
		self::assertSame( 0, $purge->run( 5 ), 'a run that goes on from another sweeps nothing' );
		self::assertCount( 2, $this->graphics->files );
		self::assertSame( 0, $purge->run( 0 ), 'no graphic deleted: the sweep counts apart' );
		self::assertSame( array( $this->fileOf( 'bb' ) ), array_keys( $this->graphics->files ) );
	}

	/**
	 * A file of the folder, written at a moment, and its record where asked.
	 *
	 * @param string $mark   Two hex digits its token repeats.
	 * @param int    $at     When it was written.
	 * @param bool   $record Whether it has a record.
	 */
	private function file( string $mark, int $at, bool $record = false ): void {
		$this->graphics->files[ $this->fileOf( $mark ) ]   = 'bytes';
		$this->graphics->written[ $this->fileOf( $mark ) ] = $at;
		if ( $record ) {
			$token                              = str_repeat( $mark, 16 );
			$this->graphics->records[ $token ] = new Graphic( $token, 'user:1', GraphicType::Png, 10, 10, 5, new DateTimeImmutable( '@' . $at ), 0 );
		}
	}

	/**
	 * The file's name for a mark.
	 *
	 * @param string $mark Two hex digits its token repeats.
	 */
	private function fileOf( string $mark ): string {
		return str_repeat( $mark, 16 ) . '.png';
	}
}
