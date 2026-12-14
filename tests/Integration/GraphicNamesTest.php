<?php
/**
 * The names shoppers' graphics are stored under.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Health\NameKeyAction;
use CreativeBranding\SkateboardBuilder\Health\NameKeyHealth;
use CreativeBranding\SkateboardBuilder\Health\SiteHealth;
use CreativeBranding\SkateboardBuilder\Hooks\GraphicHooks;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use CreativeBranding\SkateboardBuilder\Port\GraphicRecordNames;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WC_Product_Simple;
use WC_Order_Item_Product;
use WC_Order;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Order\GraphicOrderHooks;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PrintsContract;
use CreativeBranding\SkateboardBuilder\Tests\Support\ServesGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\StoredGraphics;

/**
 * A4's audit, Routes F7 (D-2700, amending D-2102; Zach, 9 Dec): a graphic uploaded from 1.10.0 is stored under the
 * first 32 hex digits of its token's HMAC-SHA256 under the site's key, `cbuild_graphic_name_key`, so its token, which
 * its address and a log carry, names no file on a server that reads none of the folder's rules. Files uploaded before
 * keep their token's name: they are read, served and deleted by it, and expire on the retention. Covers the folder's
 * every reader and deleter through the services; the network's must-use file runs in the multisite leg.
 */
final class GraphicNamesTest extends IntegrationTestCase {

	use GraphicKit;
	use PrintsContract;
	use ServesGraphics;
	use StoredGraphics;

	/**
	 * The folder itself, with files of these names in it, for the case the unit tests' double runs too (ALL-R-5,
	 * D-2957).
	 *
	 * @param list<string> $names The files' names.
	 */
	protected function printsOf( array $names ): GraphicPrints {
		$files = $this->service( GraphicFiles::class );
		self::assertInstanceOf( GraphicPrints::class, $files );
		// The folder made with its rules, then each file under the name given.
		self::assertNotNull( $files->path( str_repeat( 'a', 32 ) . '.png' ) );
		foreach ( $names as $name ) {
			copy( self::FIXTURE, self::folder() . '/' . $name );
		}
		return $files;
	}

	private const FIXTURE = __DIR__ . '/../Fixtures/graphics/plain.png';

	private int $ana = 0;

	public function set_up(): void {
		parent::set_up();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		$this->ana = self::factory()->user->create( array( 'user_email' => 'shopper+192@example.com' ) );
	}

	public function tear_down(): void {
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	// D-2807: the key is made by the first file stored, never by the update or activation, and once made it is autoloaded,
	// kept, and deleted by uninstall.
	public function test_the_key_is_made_by_the_first_file_stored_and_kept(): void {
		$was = get_option( GraphicNameKey::OPTION );
		try {
			delete_option( GraphicNameKey::OPTION );
			self::assertNull( GraphicNameKey::current() );
			$graphic = $this->kept( 0 );
			$key     = GraphicNameKey::current();
			self::assertIsString( $key, 'made by the upload' );
			self::assertMatchesRegularExpression( '/\A[0-9a-f]{64}\z/', $key, '32 random bytes' );
			$autoload = wp_load_alloptions( true );
			self::assertArrayHasKey( GraphicNameKey::OPTION, $autoload, 'every graphic read needs it, so it costs no query' );
			self::assertContains( GraphicNameKey::OPTION, Options::names(), 'uninstall deletes it' );
			$this->kept( 0 );
			self::assertSame( $key, GraphicNameKey::current(), 'the next upload keeps the key the first was named by' );
			self::assertNotNull( $this->service( GraphicFiles::class )->found( $graphic->fileName() ) );
		} finally {
			if ( is_string( $was ) ) {
				update_option( GraphicNameKey::OPTION, $was, true );
			}
		}
	}

	public function test_a_key_that_is_missing_or_not_a_key_is_made_by_the_first_upload_and_one_that_is_kept(): void {
		// A4's lane audit, F3 (D-2704): the path a live site takes, an upload, not the migration called by hand.
		$was = get_option( GraphicNameKey::OPTION );
		try {
			delete_option( GraphicNameKey::OPTION );
			self::assertNull( GraphicNameKey::current() );
			$first = $this->upload();
			$made  = GraphicNameKey::current();
			self::assertIsString( $made, 'made on first need' );
			self::assertNotSame( $was, $made, 'random' );
			self::assertFileExists( self::folder() . '/' . GraphicStem::of( $first->token, $made ) . '.png', 'stored under the key just made' );
			self::assertSame( array(), glob( self::folder() . '/' . $first->token . '*' ), 'never by its token' );
			$this->upload();
			self::assertSame( $made, GraphicNameKey::current(), 'kept by the next upload' );
			update_option( GraphicNameKey::OPTION, 'not a key' );
			$third = $this->upload();
			$again = (string) GraphicNameKey::current();
			self::assertMatchesRegularExpression( '/\A[0-9a-f]{64}\z/', $again, 'a value that is no key named nothing, and is replaced' );
			self::assertFileExists( self::folder() . '/' . GraphicStem::of( $third->token, $again ) . '.png' );
		} finally {
			update_option( GraphicNameKey::OPTION, $was, true );
		}
	}

	public function test_a_key_another_request_stored_in_the_same_instant_is_the_one_files_are_named_by(): void {
		// A4's lane audit, F3 (D-2704): core's add_option() writes over a row another request inserted in the same
		// instant, so the key is read back from the table, past the cache, and both requests name files by the one it holds.
		$was   = get_option( GraphicNameKey::OPTION );
		$other = str_repeat( 'c3', 32 );
		$race  = static function () use ( $other ): void {
			global $wpdb;
			$wpdb->update( $wpdb->options, array( 'option_value' => $other ), array( 'option_name' => GraphicNameKey::OPTION ) );
		};
		try {
			delete_option( GraphicNameKey::OPTION );
			add_action( 'add_option_' . GraphicNameKey::OPTION, $race );
			$graphic = $this->upload();
			self::assertSame( $other, GraphicNameKey::current() );
			self::assertFileExists( self::folder() . '/' . GraphicStem::of( $graphic->token, $other ) . '.png', 'named by the key the table holds' );
			self::assertSame( self::folder() . '/' . GraphicStem::of( $graphic->token, $other ) . '.png', $this->service( GraphicFiles::class )->found( $graphic->fileName() ), 'so it is read' );
		} finally {
			remove_action( 'add_option_' . GraphicNameKey::OPTION, $race );
			update_option( GraphicNameKey::OPTION, $was, true );
		}
	}

	public function test_an_upload_is_stored_under_its_keyed_name_and_no_file_is_named_by_its_token(): void {
		$graphic = $this->upload();
		$stem    = substr( hash_hmac( 'sha256', $graphic->token, (string) get_option( GraphicNameKey::OPTION ) ), 0, 32 );
		self::assertFileExists( self::folder() . '/' . $stem . '.png' );
		self::assertFileExists( self::folder() . '/' . $stem . '-view.webp', 'its display copy too' );
		self::assertSame( array(), glob( self::folder() . '/' . $graphic->token . '*' ), 'no file carries the token' );
		$files = $this->service( GraphicFiles::class );
		self::assertSame( self::folder() . '/' . $stem . '.png', $files->found( $graphic->fileName() ), 'found by its token' );
		self::assertSame( (int) filesize( self::folder() . '/' . $stem . '.png' ), $files->size( $graphic->fileName() ) );
		self::assertSame( (string) file_get_contents( self::folder() . '/' . $stem . '.png' ), $this->sent( $graphic ), 'served by its token' );
	}

	public function test_a_file_uploaded_before_1_10_0_is_found_served_and_deleted_by_its_tokens_name(): void {
		$graphic = $this->old( 0 );
		$files   = $this->service( GraphicFiles::class );
		self::assertSame( self::folder() . '/' . $graphic->fileName(), $files->found( $graphic->fileName() ) );
		self::assertSame( (int) filesize( self::FIXTURE ), $files->size( $graphic->fileName() ) );
		self::assertSame( (string) file_get_contents( self::FIXTURE ), $this->sent( $graphic ), 'served' );
		self::assertSame( self::folder() . '/' . $graphic->fileName(), $files->path( $graphic->fileName() ), 'a file there is written in place' );
		wp_set_current_user( $this->ana );
		self::assertTrue( $this->service( OwnGraphics::class )->delete( $graphic->token ), 'the shopper deletes it' );
		self::assertFileDoesNotExist( self::folder() . '/' . $graphic->fileName() );
	}

	public function test_a_print_file_made_now_for_a_graphic_uploaded_before_is_keyed_and_both_are_found_by_the_token(): void {
		$graphic = $this->old( 0 );
		$files   = $this->service( GraphicFiles::class );
		self::assertInstanceOf( GraphicPrints::class, $files );
		$printed = (string) $files->path( $graphic->token . '.print.7.png' );
		self::assertSame( self::stored( $graphic->token . '.print.7.png' ), $printed, 'a new file is keyed' );
		copy( self::FIXTURE, $printed );
		copy( self::FIXTURE, self::folder() . '/' . $graphic->token . '.print.8.png' );
		$names = $files->prints( $graphic->token );
		sort( $names );
		self::assertSame( array( $graphic->token . '.print.7.png', $graphic->token . '.print.8.png' ), $names, 'by the token, whichever name each is stored under' );
		$this->service( GraphicRemoval::class )->remove( $graphic );
		self::assertFileDoesNotExist( $printed );
		self::assertFileDoesNotExist( self::folder() . '/' . $graphic->token . '.print.8.png' );
		self::assertFileDoesNotExist( self::folder() . '/' . $graphic->fileName() );
	}

	// Zach, 9 Dec: every 1.9.0 graphic is unordered, so it goes on the retention for one no order holds.
	public function test_a_graphic_uploaded_before_1_10_0_expires_with_its_file_on_the_retention(): void {
		$graphic = $this->old( 8 * DAY_IN_SECONDS );
		self::assertSame( 1, $this->purge( time() ) );
		self::assertNull( $this->service( GraphicStore::class )->find( $graphic->token ) );
		self::assertFileDoesNotExist( self::folder() . '/' . $graphic->fileName() );
	}

	// The day's sweep deletes a file with no record once past the retention, by either name, and keeps one a record holds
	// by either name (audit SEC-3, D-2272).
	public function test_the_days_sweep_matches_files_to_records_by_either_name(): void {
		$order = wc_create_order();
		$order->save();
		$heldNew    = $this->kept( (int) $order->get_id() );
		$heldOld    = $this->old( 0, (int) $order->get_id() );
		$orphanNew  = $this->kept( 0 );
		$orphanOld  = $this->old( 0 );
		$hooks      = $this->service( GraphicHooks::class );
		remove_action( 'before_delete_post', array( $hooks, 'deleted' ), 10 );
		try {
			wp_delete_post( $this->postOf( $orphanNew ), true );
			wp_delete_post( $this->postOf( $orphanOld ), true );
		} finally {
			add_action( 'before_delete_post', array( $hooks, 'deleted' ), 10, 2 );
		}
		$old = time() - 400 * DAY_IN_SECONDS;
		foreach ( array( self::stored( $heldNew->fileName() ), self::folder() . '/' . $heldOld->fileName(), self::stored( $orphanNew->fileName() ), self::folder() . '/' . $orphanOld->fileName() ) as $file ) {
			self::assertFileExists( $file );
			touch( $file, $old );
		}
		self::assertSame( 0, $this->purge( time() ), 'no record is due' );
		self::assertFileExists( self::stored( $heldNew->fileName() ), 'its record holds it' );
		self::assertFileExists( self::folder() . '/' . $heldOld->fileName(), 'its record holds it' );
		self::assertFileDoesNotExist( self::stored( $orphanNew->fileName() ), 'no record' );
		self::assertFileDoesNotExist( self::folder() . '/' . $orphanOld->fileName(), 'no record' );
	}

	// A4's lane audit, F2 (D-2705): a database restored from elsewhere brings another key. The folder's mark tells it,
	// so the sweep keeps every file it can't match, ordered ones among them, says why once, and Site Health says it too.
	public function test_a_changed_key_keeps_every_file_the_sweep_cannot_match_and_says_so(): void {
		// The site's key, as its first stored file makes it; a bare install has none (D-2807).
		$was   = (string) GraphicNameKey::made();
		$order = wc_create_order();
		$order->save();
		$held   = $this->kept( (int) $order->get_id() );
		$orphan = $this->kept( 0 );
		self::assertSame( GraphicStem::mark( $was ), (string) file_get_contents( self::folder() . '/' . GraphicNameKey::MARK ), 'the folder keeps its key\'s mark' );
		$hooks = $this->service( GraphicHooks::class );
		remove_action( 'before_delete_post', array( $hooks, 'deleted' ), 10 );
		try {
			wp_delete_post( $this->postOf( $orphan ), true );
		} finally {
			add_action( 'before_delete_post', array( $hooks, 'deleted' ), 10, 2 );
		}
		$heldFile   = self::stored( $held->fileName() );
		$orphanFile = self::stored( $orphan->fileName() );
		foreach ( array( $heldFile, $orphanFile ) as $file ) {
			touch( $file, time() - 400 * DAY_IN_SECONDS );
		}
		$logger    = new FakeLogger();
		$leftovers = new GraphicLeftovers( $this->service( GraphicStore::class ), $this->service( GraphicFiles::class ), $logger );
		$health    = $this->service( NameKeyHealth::class );
		try {
			update_option( GraphicNameKey::OPTION, str_repeat( 'e5', 32 ), true );
			self::assertSame( 0, $leftovers->sweep( time() ) );
			self::assertSame( 0, $leftovers->sweep( time() ) );
			self::assertFileExists( $heldFile, 'the ordered graphic\'s file stays' );
			self::assertFileExists( $orphanFile, 'and every file the key can\'t match' );
			self::assertSame( array( 'graphic_name_key_changed' => true ), $logger->keys );
			self::assertCount( 1, $logger->lines, 'one log line' );
			self::assertSame( 'critical', $health->key()['status'] );
			delete_option( GraphicNameKey::OPTION );
			self::assertSame( 'critical', $health->key()['status'], 'a missing key is told as well' );
			$this->service( SiteHealth::class )->register();
			$tests = (array) apply_filters( 'site_status_tests', array( 'direct' => array() ) );
			self::assertSame( array( $health, 'key' ), $tests['direct'][ NameKeyHealth::TEST ]['test'] ?? null, 'on Site Health\'s page, built when it runs' );
			update_option( GraphicNameKey::OPTION, $was, true );
			self::assertSame( 'good', $health->key()['status'], 'the key put back' );
			self::assertSame( 1, $leftovers->sweep( time() ), 'and the sweep matches again' );
			self::assertFileExists( $heldFile );
			self::assertFileDoesNotExist( $orphanFile );
		} finally {
			remove_all_filters( 'site_status_tests' );
			update_option( GraphicNameKey::OPTION, $was, true );
		}
	}

	// A4's lane audit, F4 (D-2706): the sweep found which stem-named files are a record's by hashing every record's
	// token, a page of 500 at a time, so its cost grew with every graphic the shop ever kept. The stem is kept with its
	// record, and the sweep asks for the names it holds in one query, as many records as there are.
	public function test_the_sweeps_queries_do_not_grow_with_the_graphics_kept(): void {
		$order = wc_create_order();
		$order->save();
		$held = $this->kept( (int) $order->get_id() );
		self::assertSame( GraphicStem::of( $held->token, (string) GraphicNameKey::current() ), get_post_meta( $this->postOf( $held ), GraphicNameKey::STEM, true ), 'the stem kept with its record' );
		$few = $this->sweptQueries( $held );
		for ( $i = 0; $i < 520; ++$i ) {
			$this->graphic( 0, (int) $order->get_id() );
		}
		self::assertSame( $few, $this->sweptQueries( $held ), 'as many queries with 520 more graphics kept' );
		$key    = (string) GraphicNameKey::current();
		$stems  = array_map( fn( Graphic $graphic ): string => GraphicStem::of( $graphic->token, $key ), array( $held, $this->graphic( 0, 0 ), $this->graphic( 0, 0 ) ) );
		$store  = $this->service( GraphicStore::class );
		self::assertInstanceOf( GraphicRecordNames::class, $store );
		self::assertEqualsCanonicalizing( $stems, $store->stemmed( array( ...$stems, str_repeat( 'f6', 16 ) ) ), 'every stem a record keeps, at once, and no other' );
	}

	/**
	 * How many queries a sweep runs that finds one file a record holds and one no record does, both past the retention.
	 *
	 * @param Graphic $held The graphic whose record holds its file.
	 */
	private function sweptQueries( Graphic $held ): int {
		global $wpdb;
		$orphan = $this->kept( 0 );
		$hooks  = $this->service( GraphicHooks::class );
		remove_action( 'before_delete_post', array( $hooks, 'deleted' ), 10 );
		try {
			wp_delete_post( $this->postOf( $orphan ), true );
		} finally {
			add_action( 'before_delete_post', array( $hooks, 'deleted' ), 10, 2 );
		}
		foreach ( array( self::stored( $held->fileName() ), self::stored( $orphan->fileName() ) ) as $file ) {
			touch( $file, time() - 400 * DAY_IN_SECONDS );
		}
		$leftovers = $this->service( GraphicLeftovers::class );
		$before    = $wpdb->num_queries;
		self::assertSame( 1, $leftovers->sweep( time() ) );
		$queries = $wpdb->num_queries - $before;
		self::assertFileExists( self::stored( $held->fileName() ) );
		self::assertFileDoesNotExist( self::stored( $orphan->fileName() ) );
		return $queries;
	}

	// A4's lane audit, F5 (D-2707): a graphic uploaded before 1.10.0 kept its token's name for good once ordered, as the
	// retention never takes an ordered graphic. When an order takes it, its files are renamed to its stem and its record
	// keeps the stem: renamed on use, no migration.
	public function test_a_graphic_uploaded_before_1_10_0_is_renamed_to_its_stem_when_an_order_takes_it(): void {
		$graphic = $this->old( 0 );
		copy( self::FIXTURE, self::folder() . '/' . $graphic->token . '.print.7.png' );
		$key   = (string) GraphicNameKey::current();
		$stem  = GraphicStem::of( $graphic->token, $key );
		$order = $this->ordered( $graphic );
		self::assertSame( array(), glob( self::folder() . '/' . $graphic->token . '*' ), 'no file keeps the token\'s name' );
		self::assertFileExists( self::folder() . '/' . $stem . '.png' );
		self::assertFileExists( self::folder() . '/' . $stem . '.print.7.png', 'its print file too' );
		self::assertSame( $stem, get_post_meta( $this->postOf( $graphic ), GraphicNameKey::STEM, true ), 'the record keeps the stem' );
		$files = $this->service( GraphicFiles::class );
		self::assertSame( self::folder() . '/' . $stem . '.png', $files->found( $graphic->fileName() ), 'found by its token' );
		self::assertInstanceOf( GraphicPrints::class, $files );
		self::assertSame( array( $graphic->token . '.print.7.png' ), $files->prints( $graphic->token ) );
		self::assertSame( (string) file_get_contents( self::FIXTURE ), $this->sent( $graphic ), 'served' );
		$this->service( GraphicOrderHooks::class )->hold( $order );
		self::assertFileExists( self::folder() . '/' . $stem . '.png', 'taken again, nothing changes' );
	}

	// The lane audit of A4's fixes, should-fix 1 (D-2714): the record keeps the stem before a file is renamed to it, and
	// where it can't, nothing is renamed: a renamed file no record names is one the sweep deletes, an ordered graphic's.
	public function test_a_graphic_whose_record_cannot_keep_its_stem_is_not_renamed_and_the_sweep_keeps_it(): void {
		$graphic = $this->old( 0 );
		$file    = self::folder() . '/' . $graphic->fileName();
		$refuse  = static fn( mixed $done, int $id, string $key ): mixed => GraphicNameKey::STEM === $key ? false : $done;
		add_filter( 'update_post_metadata', $refuse, 10, 3 );
		add_filter( 'add_post_metadata', $refuse, 10, 3 );
		try {
			$this->ordered( $graphic );
		} finally {
			remove_filter( 'update_post_metadata', $refuse, 10 );
			remove_filter( 'add_post_metadata', $refuse, 10 );
		}
		self::assertFileExists( $file, 'the file keeps its token\'s name' );
		self::assertFileDoesNotExist( self::stored( $graphic->fileName() ), 'and takes no stem no record names' );
		self::assertSame( '', get_post_meta( $this->postOf( $graphic ), GraphicNameKey::STEM, true ) );
		touch( $file, time() - 400 * DAY_IN_SECONDS );
		$this->service( GraphicLeftovers::class )->sweep( time() );
		self::assertFileExists( $file, 'the sweep keeps it' );
	}

	// The lane audit of A4's fixes, should-fixes 2 and 3 (D-2715): a graphic's files are read and deleted by the stem its
	// record keeps first, then the site's key, then its token, so a changed key neither hides a file nor leaves one behind.
	public function test_a_graphic_stored_under_another_key_is_erased_with_its_files(): void {
		$graphic = $this->kept( 0 );
		$file    = self::stored( $graphic->fileName() );
		$was     = (string) get_option( GraphicNameKey::OPTION );
		update_option( GraphicNameKey::OPTION, str_repeat( 'e5', 32 ), true );
		try {
			self::assertTrue( $this->service( GraphicRemoval::class )->remove( $graphic ) );
			self::assertFileDoesNotExist( $file, 'its file goes with it' );
		} finally {
			update_option( GraphicNameKey::OPTION, $was, true );
		}
	}

	public function test_a_graphic_uploaded_under_another_key_is_found_once_the_key_is_put_back(): void {
		$was = (string) GraphicNameKey::made();
		update_option( GraphicNameKey::OPTION, str_repeat( 'e5', 32 ), true );
		try {
			$graphic = $this->upload();
			$file    = self::stored( $graphic->fileName() );
		} finally {
			update_option( GraphicNameKey::OPTION, $was, true );
		}
		$files = $this->service( GraphicFiles::class );
		self::assertSame( $file, $files->found( $graphic->fileName() ), 'found by the stem its record keeps' );
		self::assertSame( (string) file_get_contents( $file ), $this->sent( $graphic ), 'and served' );
		self::assertSame( dirname( $file ) . '/' . substr( basename( $file ), 0, 32 ) . '.print.9.png', $files->path( $graphic->token . '.print.9.png' ), 'a new file of its own goes under the same stem' );
	}

	// The lane audit of A4's fixes, minor 6 (D-2719): two requests make the key in turn, and the first's write is
	// overwritten after its file is stored under it. The record keeps the stem the file was stored under, so the file is
	// still read, served and deleted with its graphic.
	public function test_a_file_stored_under_a_key_another_request_then_overwrote_is_still_read(): void {
		$was   = (string) GraphicNameKey::made();
		$won   = str_repeat( 'f6', 32 );
		$race  = static function ( mixed $format ) use ( $won ): mixed {
			update_option( GraphicNameKey::OPTION, $won, true );
			return $format;
		};
		add_filter( 'image_editor_output_format', $race );
		try {
			$graphic = $this->upload();
		} finally {
			remove_filter( 'image_editor_output_format', $race );
		}
		try {
			$file = self::folder() . '/' . GraphicStem::name( $graphic->fileName(), $was );
			self::assertFileExists( $file, 'stored under the key it read' );
			self::assertSame( $won, GraphicNameKey::current(), 'which the other request overwrote' );
			$files = $this->service( GraphicFiles::class );
			self::assertSame( $file, $files->found( $graphic->fileName() ), 'found by the stem its record keeps' );
			self::assertSame( (string) file_get_contents( $file ), $this->sent( $graphic ) );
			self::assertTrue( $this->service( GraphicRemoval::class )->remove( $graphic ) );
			self::assertFileDoesNotExist( $file, 'and deleted with it' );
		} finally {
			update_option( GraphicNameKey::OPTION, $was, true );
		}
	}

	// D-2727: a record is deleted through the post the request read it from, while that post is still the record. One
	// renamed since, or moved to another type, is not deleted by the old token; the token's own record is looked up.
	public function test_a_record_read_then_changed_is_not_deleted_by_its_old_token(): void {
		$store   = $this->service( GraphicStore::class );
		$graphic = $this->kept( 0 );
		self::assertNotNull( $store->find( $graphic->token ) );
		$id = $this->postOf( $graphic );
		wp_update_post( array( 'ID' => $id, 'post_name' => bin2hex( random_bytes( 16 ) ) ) );
		$store->remove( $graphic->token );
		self::assertNotNull( get_post( $id ), 'renamed since it was read' );
		$other = $this->kept( 0 );
		self::assertNotNull( $store->find( $other->token ) );
		$moved = $this->postOf( $other );
		set_post_type( $moved, 'post' );
		$store->remove( $other->token );
		self::assertNotNull( get_post( $moved ), 'another type since it was read' );
		$read = $this->kept( 0 );
		self::assertNotNull( $store->find( $read->token ) );
		$post = $this->postOf( $read );
		$store->remove( $read->token );
		self::assertNull( get_post( $post ), 'and one that is still the record is deleted' );
		wp_delete_post( $id, true );
		wp_delete_post( $moved, true );
	}

	// D-2729: a batch lists the folder once, and reads each graphic's print files, under its stem or its token, from
	// that listing. A file written after it is not seen until the batch ends, so the folder was not read again.
	public function test_a_batch_reads_stem_and_token_print_files_from_one_listing_of_the_folder(): void {
		$folder  = $this->service( GraphicFiles::class );
		$stemmed = $this->kept( 0 );
		copy( self::FIXTURE, (string) $folder->path( $stemmed->token . '.print.7.png' ) );
		$old = $this->old( 0 );
		copy( self::FIXTURE, self::folder() . '/' . $old->token . '.print.8.png' );
		$late = $this->kept( 0 );
		$folder->batch(
			function () use ( $folder, $stemmed, $old, $late ): void {
				self::assertSame( array( $stemmed->token . '.print.7.png' ), $folder->prints( $stemmed->token ), 'under its stem' );
				copy( self::FIXTURE, (string) $folder->path( $late->token . '.print.9.png' ) );
				self::assertSame( array(), $folder->prints( $late->token ), 'the folder is listed once a batch' );
				self::assertSame( array( $old->token . '.print.8.png' ), $folder->prints( $old->token ), 'under its token' );
			}
		);
		self::assertSame( array( $late->token . '.print.9.png' ), $folder->prints( $late->token ), 'and looked for again after' );
	}

	public function test_the_purge_deletes_stem_and_token_print_files_alike(): void {
		$folder  = $this->service( GraphicFiles::class );
		$stemmed = $this->kept( 0 );
		$print   = (string) $folder->path( $stemmed->token . '.print.7.png' );
		copy( self::FIXTURE, $print );
		$old      = $this->old( 0 );
		$oldPrint = self::folder() . '/' . $old->token . '.print.8.png';
		copy( self::FIXTURE, $oldPrint );
		self::assertGreaterThanOrEqual( 2, $this->purge( time() + 400 * DAY_IN_SECONDS ) );
		self::assertFileDoesNotExist( $print, 'under its stem' );
		self::assertFileDoesNotExist( $oldPrint, 'under its token' );
		self::assertNull( $folder->found( $stemmed->fileName() ) );
		self::assertNull( $folder->found( $old->fileName() ) );
	}

	// D-2715 settles D-2705's owner call: staff with manage_woocommerce use the site's key from Site Health, and the sweep
	// starts again, keeping every recorded file whichever key named it and deleting only what no record names.
	public function test_staff_use_the_sites_key_and_the_sweep_keeps_every_recorded_file(): void {
		$was    = (string) GraphicNameKey::made();
		$before = $this->kept( 0 );
		$older  = $this->old( 0 );
		$orphan = $this->kept( 0 );
		$hooks  = $this->service( GraphicHooks::class );
		remove_action( 'before_delete_post', array( $hooks, 'deleted' ), 10 );
		try {
			wp_delete_post( $this->postOf( $orphan ), true );
		} finally {
			add_action( 'before_delete_post', array( $hooks, 'deleted' ), 10, 2 );
		}
		$health = $this->service( NameKeyHealth::class );
		$mark   = self::folder() . '/' . GraphicNameKey::MARK;
		$new    = str_repeat( 'e5', 32 );
		update_option( GraphicNameKey::OPTION, $new, true );
		try {
			$after = $this->kept( 0 );
			self::assertSame( 'critical', $health->key()['status'] );
			self::assertStringContainsString( 'name="action" value="' . NameKeyAction::ADOPT . '"', $health->key()['actions'] );
			$this->service( SiteHealth::class )->register();
			self::assertNotFalse( has_action( 'admin_post_' . NameKeyAction::ADOPT ), 'admin-post.php hears it' );
			wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
			self::assertSame( '403 Sorry, you are not allowed to change the key shoppers\' graphics are named by.', $this->adopted( wp_create_nonce( NameKeyAction::ADOPT ) ), 'a customer' );
			wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
			self::assertSame( '403 This form has expired. Go back to Site Health and try again.', $this->adopted( 'stale' ), 'a stale nonce' );
			self::assertSame( GraphicStem::mark( $was ), (string) file_get_contents( $mark ), 'neither changes the mark' );
			self::assertStringEndsWith( 'site-health.php', $this->adopted( wp_create_nonce( NameKeyAction::ADOPT ) ) );
			self::assertSame( GraphicStem::mark( $new ), (string) file_get_contents( $mark ) );
			self::assertSame( 'good', $health->key()['status'] );
			$files = array( $before, $older, $after, $orphan );
			$paths = array();
			foreach ( $files as $graphic ) {
				$path = $this->service( GraphicFiles::class )->found( $graphic->fileName() ) ?? self::folder() . '/' . GraphicStem::name( $graphic->fileName(), $was );
				touch( $path, time() - 400 * DAY_IN_SECONDS );
				$paths[] = $path;
			}
			self::assertSame( 1, $this->service( GraphicLeftovers::class )->sweep( time() ), 'the orphan alone' );
			self::assertFileExists( $paths[0], 'stored under the old key' );
			self::assertFileExists( $paths[1], 'named by its token' );
			self::assertFileExists( $paths[2], 'stored under the new key' );
			self::assertFileDoesNotExist( $paths[3] );
		} finally {
			remove_all_actions( 'admin_post_' . NameKeyAction::ADOPT );
			remove_all_filters( 'site_status_tests' );
			wp_set_current_user( 0 );
			update_option( GraphicNameKey::OPTION, $was, true );
		}
	}

	// The release audit's UPD-4 (D-2838): with the key's option gone, the case Site Health offers "Use this site's key"
	// for, adopt() found no key and did nothing, and staff were sent back without a word. It makes one and marks it.
	public function test_use_this_sites_key_makes_one_where_the_site_lost_its_own(): void {
		$was  = (string) get_option( GraphicNameKey::OPTION );
		$mark = self::folder() . '/' . GraphicNameKey::MARK;
		$this->kept( 0 );
		delete_option( GraphicNameKey::OPTION );
		try {
			wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
			self::assertStringEndsWith( 'site-health.php', $this->adopted( wp_create_nonce( NameKeyAction::ADOPT ) ) );
			$made = (string) get_option( GraphicNameKey::OPTION );
			self::assertMatchesRegularExpression( '/\\A' . GraphicNameKey::PATTERN . '\\z/', $made, 'a key was made' );
			self::assertNotSame( $was, $made );
			self::assertSame( GraphicStem::mark( $made ), (string) file_get_contents( $mark ), 'and the folder is marked with it' );
		} finally {
			wp_set_current_user( 0 );
			update_option( GraphicNameKey::OPTION, $was, true );
			file_put_contents( $mark, GraphicStem::mark( $was ) );
		}
	}

	/**
	 * Post "Use this site's key" from Site Health: where it went after, or the refusal's status and words, so a stop for
	 * another reason is not read as this one (the 1.11.0 audit's ALL-L-4).
	 *
	 * @param string $nonce The nonce sent.
	 */
	private function adopted( string $nonce ): string {
		$_POST = array(
			'action'   => NameKeyAction::ADOPT,
			'_wpnonce' => $nonce,
		);
		$catch = static function ( string $location ): never {
			throw new \DomainException( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught by the test.
		};
		add_filter( 'wp_redirect', $catch );
		try {
			$this->service( NameKeyAction::class )->adopt();
		} catch ( \DomainException $redirect ) {
			return $redirect->getMessage();
		} catch ( \WPDieException $stopped ) {
			return $stopped->getCode() . ' ' . html_entity_decode( $stopped->getMessage(), ENT_QUOTES );
		} finally {
			remove_filter( 'wp_redirect', $catch );
			$_POST = array();
		}
		self::fail( 'Neither refused nor sent on.' );
	}

	/**
	 * An order that takes a graphic, as checkout's hook gets it: a deck line carrying the graphic, held.
	 *
	 * @param Graphic $graphic The graphic.
	 */
	private function ordered( Graphic $graphic ): WC_Order {
		$order = wc_create_order();
		$deck  = new WC_Product_Simple();
		$deck->set_name( 'Deck' );
		$deck->set_status( 'publish' );
		$deck->set_regular_price( '60' );
		$deck->save();
		$id   = $order->add_product( $deck, 1 );
		$item = $order->get_item( $id );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$item->update_meta_data(
			GraphicLineKeys::LINE,
			array(
				'token'  => $graphic->token,
				'kit'    => 1,
				'deck'   => $deck->get_id(),
				'at'     => '0,0,203200,0',
				'dpi'    => 300,
				'width'  => 215900,
				'length' => 812800,
			)
		);
		$item->save();
		$order->save();
		$saved = wc_get_order( $order->get_id() );
		self::assertInstanceOf( WC_Order::class, $saved );
		$this->service( GraphicOrderHooks::class )->hold( $saved );
		return $saved;
	}

	/**
	 * The network's must-use file deletes a graphic's files by both names where the plugin is not loaded (SEC-3, D-2272).
	 */
	public function test_the_network_file_deletes_a_graphics_files_by_both_names(): void {
		self::assertStringContainsString( "get_option( '" . GraphicNameKey::OPTION . "' )", NetworkFile::content() );
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'The multisite leg (composer test:integration:multisite).' );
		}
		self::assertTrue( NetworkFile::ensure(), 'the must-use folder is writable here' );
		$graphic = $this->kept( 0 );
		$keyed   = self::stored( $graphic->fileName() );
		$printed = self::stored( $graphic->token . '.print.7.jpg' );
		$named   = self::folder() . '/' . $graphic->token . '-view.webp';
		copy( $keyed, $printed );
		copy( $keyed, $named );
		$hooks = $this->service( GraphicHooks::class );
		try {
			remove_action( 'before_delete_post', array( $hooks, 'deleted' ), 10 );
			require NetworkFile::path();
			wp_delete_post( $this->postOf( $graphic ), true );
			self::assertFileDoesNotExist( $keyed );
			self::assertFileDoesNotExist( $printed, 'its keyed print file' );
			self::assertFileDoesNotExist( $named, 'and a file by its token' );
		} finally {
			NetworkFile::remove();
		}
	}

	/**
	 * Upload the plain PNG as Ana.
	 */
	private function upload(): Graphic {
		wp_set_current_user( $this->ana );
		$copy = (string) wp_tempnam( 'plain.png' );
		copy( self::FIXTURE, $copy );
		try {
			return $this->service( GraphicUploads::class )->upload( $copy, (int) filesize( $copy ), self::graphicKit(), 'cb007109' );
		} finally {
			wp_delete_file( $copy );
			wp_set_current_user( 0 );
		}
	}

	/**
	 * A graphic of Ana's recorded now, its file written through the folder, as from 1.10.0.
	 *
	 * @param int $order The order that holds it, or 0.
	 */
	private function kept( int $order ): Graphic {
		$graphic = $this->graphic( 0, $order );
		copy( self::FIXTURE, (string) $this->service( GraphicFiles::class )->path( $graphic->fileName() ) );
		return $graphic;
	}

	/**
	 * A graphic of Ana's whose file is named by its token, as 1.9.0 wrote it.
	 *
	 * @param int $age   How long ago it was uploaded, in seconds.
	 * @param int $order The order that holds it, or 0.
	 */
	private function old( int $age, int $order = 0 ): Graphic {
		$graphic = $this->graphic( $age, $order );
		// 1.9.0's record keeps no stem (D-2706).
		delete_post_meta( $this->postOf( $graphic ), GraphicNameKey::STEM );
		$this->service( GraphicFiles::class )->path( 'index.php' );
		copy( self::FIXTURE, self::folder() . '/' . $graphic->fileName() );
		return $graphic;
	}

	/**
	 * A graphic of Ana's, recorded.
	 *
	 * @param int $age   How long ago it was uploaded, in seconds.
	 * @param int $order The order that holds it, or 0.
	 */
	private function graphic( int $age, int $order ): Graphic {
		$now     = $this->service( Clock::class )->now();
		$graphic = new Graphic( bin2hex( random_bytes( 16 ) ), GraphicOwner::signedIn( $this->ana )->key, GraphicType::Png, 40, 30, (int) filesize( self::FIXTURE ), $now->modify( '-' . $age . ' seconds' ), $order );
		$this->service( GraphicStore::class )->add( $graphic );
		return $graphic;
	}

	/**
	 * What serving a graphic as staff writes out.
	 *
	 * @param Graphic $graphic The graphic.
	 */
	private function sent( Graphic $graphic ): string {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ob_start();
		$this->keepBuffers();
		try {
			$own    = $this->service( OwnGraphics::class );
			$served = $own->served( $graphic->token );
			self::assertNotNull( $served );
			self::assertTrue( $own->send( $served['graphic'], $served['file'] ) );
		} finally {
			$this->releaseBuffers();
			wp_set_current_user( 0 );
		}
		return (string) ob_get_clean();
	}

	/**
	 * The post a graphic is recorded as.
	 *
	 * @param Graphic $graphic The graphic.
	 */
	private function postOf( Graphic $graphic ): int {
		$posts = get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'private', 'name' => $graphic->token, 'fields' => 'ids' ) );
		self::assertCount( 1, $posts );
		return (int) $posts[0];
	}

	/**
	 * Run the retention at a moment. How many were deleted.
	 *
	 * @param int $at The moment, as a timestamp.
	 */
	private function purge( int $at ): int {
		return ( new GraphicPurge(
			$this->service( GraphicStore::class ),
			$this->service( GraphicOrders::class ),
			$this->service( GraphicTerms::class ),
			$this->service( GraphicRemoval::class ),
			new FakeClock( $at ),
			$this->service( Queue::class ),
			$this->service( GraphicLeftovers::class ),
			$this->service( Logger::class )
		) )->withFolder( $this->service( GraphicFiles::class ) )->run( 0 );
	}
}
