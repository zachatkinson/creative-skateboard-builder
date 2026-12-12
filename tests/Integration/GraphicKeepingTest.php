<?php
/**
 * How long a shopper's graphic is kept, and the privacy tools, account deletion and uninstall.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Hooks\GraphicHooks;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Privacy\GraphicPrivacyHooks;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\StoredGraphics;
use ZipArchive;

/**
 * Spec: Your own graphic, Retention and Privacy. Seven days for a graphic no order holds and 90 after its order is
 * completed for one that does, on the Clock; the exporter lists an account's graphics and the eraser and account
 * deletion delete those no order holds (D-2103). UninstallTest holds uninstall's part.
 */
final class GraphicKeepingTest extends IntegrationTestCase {

	use GraphicKit;
	use StoredGraphics;

	private const FIXTURE = __DIR__ . '/../Fixtures/graphics/plain.png';

	private int $ana = 0;

	public function set_up(): void {
		parent::set_up();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		$this->ana = self::factory()->user->create( array( 'user_email' => 'shopper+191@example.com' ) );
		$this->service( GraphicPrivacyHooks::class )->register();
		self::empty();
	}

	public function tear_down(): void {
		wp_set_current_user( 0 );
		self::empty();
		parent::tear_down();
	}

	// The release audit's COH-14 (D-2289): a page's orders are read in one query, each status `wc_get_order()` finds
	// one in, the bin's among them, as the one-by-one read did.
	public function test_the_orders_that_hold_graphics_are_read_at_once_whatever_their_status(): void {
		$ids = array();
		foreach ( array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed', 'checkout-draft' ) as $status ) {
			$order = wc_create_order( array( 'status' => $status ) );
			$ids[] = (int) $order->get_id();
		}
		$binned = wc_create_order();
		$ids[]  = (int) $binned->get_id();
		$binned->delete();
		$done     = wc_get_order( $ids[3] );
		self::assertInstanceOf( \WC_Order::class, $done );
		$done->set_date_completed( 1800000000 );
		$done->save();
		$orders = $this->service( GraphicOrders::class );
		$asked  = static function ( array $some ) use ( $orders ): int {
			wp_cache_flush();
			$before = $GLOBALS['wpdb']->num_queries;
			$orders->held( $some );
			return $GLOBALS['wpdb']->num_queries - $before;
		};
		self::assertSame( $asked( array_slice( $ids, 0, 2 ) ), $asked( $ids ), 'as many queries for nine orders as for two: not one an order' );
		$held = $orders->held( array_merge( $ids, array( 999999 ) ) );
		self::assertSame( $ids, array_values( array_intersect( $ids, array_keys( $held ) ) ), 'each order there, the bin\'s too' );
		self::assertArrayNotHasKey( 999999, $held, 'an order that is gone' );
		self::assertSame( 1800000000, $held[ $ids[3] ]?->getTimestamp() );
		self::assertNull( $held[ $ids[0] ] );
		foreach ( $ids as $id ) {
			self::assertSame( wc_get_order( $id ) instanceof \WC_Order, array_key_exists( $id, $held ), 'as wc_get_order() finds it' );
		}
	}

	// D-2508: `include` is no argument of an order query, in HPOS's table or the posts', so the read took the newest
	// orders of any kind, as many as were asked for. Only the orders asked for are read, among others newer and older.
	public function test_the_orders_read_are_those_asked_for_and_no_others(): void {
		$ids = array();
		foreach ( range( 1, 4 ) as $made ) {
			$ids[] = (int) wc_create_order()->get_id();
		}
		$held = $this->service( GraphicOrders::class )->held( array( $ids[1] ) );
		self::assertSame( array( $ids[1] ), array_keys( $held ), 'the second of four, not the newest' );
		$held = $this->service( GraphicOrders::class )->held( array( $ids[0], $ids[2] ) );
		self::assertEqualsCanonicalizing( array( $ids[0], $ids[2] ), array_keys( $held ) );
		self::assertSame( array(), $this->service( GraphicOrders::class )->held( array() ), 'none asked, none read' );
	}

	public function test_a_graphic_no_order_holds_goes_seven_days_after_its_upload_on_the_clock(): void {
		$graphic  = $this->upload( $this->ana );
		$uploaded = $graphic->uploaded->getTimestamp();
		self::assertSame( 0, $this->purge( $uploaded + 7 * DAY_IN_SECONDS - 1 ), 'a second before its seventh day ends' );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $graphic->token ) );
		self::assertSame( 1, $this->purge( $uploaded + 7 * DAY_IN_SECONDS ) );
		self::assertNull( $this->service( GraphicStore::class )->find( $graphic->token ) );
		self::assertFileDoesNotExist( self::stored( $graphic->fileName() ) );
	}

	public function test_an_ordered_graphic_waits_for_its_order_and_then_its_ninety_days(): void {
		$order = wc_create_order();
		$order->save();
		$held  = $this->kept( (int) $order->get_id() );
		$start = $held->uploaded->getTimestamp();
		self::assertSame( 0, $this->purge( $start + 400 * DAY_IN_SECONDS ), 'an order not completed keeps it' );

		$order->set_date_completed( $start + DAY_IN_SECONDS );
		$order->save();
		self::assertSame( 0, $this->purge( $start + 91 * DAY_IN_SECONDS - 1 ) );
		self::assertSame( 1, $this->purge( $start + 91 * DAY_IN_SECONDS ), 'ninety days after the order was completed' );

		$gone = $this->kept( 999999 );
		self::assertSame( 1, $this->purge( $gone->uploaded->getTimestamp() + 7 * DAY_IN_SECONDS ), 'an order that is gone holds nothing' );
	}

	public function test_the_exporter_lists_an_accounts_graphics_and_no_one_elses(): void {
		$graphic = $this->upload( $this->ana );
		$this->upload( self::factory()->user->create( array( 'user_email' => 'shopper+192@example.com' ) ) );
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$export    = call_user_func( $exporters[ GraphicPrivacyHooks::ID ]['callback'], 'shopper+191@example.com', 1 );
		self::assertTrue( $export['done'] );
		self::assertCount( 1, $export['data'] );
		self::assertSame( 'Uploaded graphics', $export['data'][0]['group_label'] );
		self::assertContains(
			array(
				'name'  => 'File in this export',
				'value' => 'uploaded-graphics/' . $graphic->fileName(),
			),
			$export['data'][0]['data']
		);
		// Audit #13 (D-2231): when, as the site writes dates and times, in its zone.
		$at = $graphic->uploaded->getTimestamp();
		self::assertContains(
			array(
				'name'  => 'Uploaded',
				'value' => wp_date( (string) get_option( 'date_format' ), $at ) . ' at ' . wp_date( (string) get_option( 'time_format' ), $at ),
			),
			$export['data'][0]['data']
		);
		self::assertSame( array(), call_user_func( $exporters[ GraphicPrivacyHooks::ID ]['callback'], 'shopper+199@example.com', 1 )['data'], 'an address with no account' );
	}

	// Audit #7 (D-2225): the archive WordPress sends holds the images themselves, at the path the report lists.
	public function test_the_exports_archive_holds_the_accounts_images_and_no_one_elses(): void {
		$graphic = $this->upload( $this->ana );
		$other   = $this->upload( self::factory()->user->create( array( 'user_email' => 'shopper+193@example.com' ) ) );
		$request = wp_create_user_request( 'shopper+191@example.com', 'export_personal_data' );
		self::assertIsInt( $request );
		$archive = (string) wp_tempnam( 'export.zip' );
		wp_delete_file( $archive );
		$zip = new ZipArchive();
		self::assertTrue( $zip->open( $archive, ZipArchive::CREATE ) );
		$zip->addFromString( 'index.html', '<p>report</p>' );
		$zip->close();

		do_action( 'wp_privacy_personal_data_export_file_created', $archive, '', '', $request, '' );

		self::assertTrue( $zip->open( $archive ) );
		self::assertSame( (string) file_get_contents( self::stored( $graphic->fileName() ) ), $zip->getFromName( 'uploaded-graphics/' . $graphic->fileName() ) );
		self::assertFalse( $zip->getFromName( 'uploaded-graphics/' . $other->fileName() ), 'no one else\'s' );
		self::assertSame( '<p>report</p>', $zip->getFromName( 'index.html' ), 'WordPress\'s report kept' );
		$zip->close();

		$erase = wp_create_user_request( 'shopper+193@example.com', 'remove_personal_data' );
		$copy  = (string) wp_tempnam( 'erase.zip' );
		wp_delete_file( $copy );
		$zip->open( $copy, ZipArchive::CREATE );
		$zip->addFromString( 'index.html', '<p>report</p>' );
		$zip->close();
		do_action( 'wp_privacy_personal_data_export_file_created', $copy, '', '', $erase, '' );
		$zip->open( $copy );
		self::assertSame( 1, $zip->numFiles, 'an erasure request adds nothing' );
		$zip->close();
		wp_delete_file( $archive );
		wp_delete_file( $copy );
	}

	// The release audit's SEC-6 (D-2834): a graphic a guest ordered has no account to find it by. The exporter and the
	// archive find it through its order, by the billing email, with the order beside it; another address finds none.
	public function test_a_guests_ordered_graphic_is_exported_through_its_order_by_the_billing_email(): void {
		$deck = new \WC_Product_Simple();
		$deck->set_name( 'Deck' );
		$deck->set_status( 'publish' );
		$deck->set_regular_price( '80' );
		$deck->save();
		$order = wc_create_order();
		$id    = (int) $order->add_product( $deck, 1 );
		$order->set_billing_email( 'shopper+195@example.com' );
		$order->save();
		$graphic = $this->kept( $order->get_id() );
		$item    = $order->get_item( $id );
		self::assertInstanceOf( \WC_Order_Item_Product::class, $item );
		$item->update_meta_data(
			\CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::LINE,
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
		$item->update_meta_data( \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::REVIEW, \CreativeBranding\SkateboardBuilder\Domain\Graphic\Review::pending()->toArray() );
		$item->save();
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$answer    = call_user_func( $exporters[ GraphicPrivacyHooks::ID ]['callback'], 'shopper+195@example.com', 1 );
		self::assertTrue( $answer['done'] );
		self::assertCount( 1, $answer['data'], 'the guest\'s ordered graphic' );
		self::assertSame( 'cbuild-graphic-' . $graphic->token . '-order-' . $order->get_id(), $answer['data'][0]['item_id'] );
		self::assertContains(
			array(
				'name'  => 'Order',
				'value' => (string) $order->get_id(),
			),
			$answer['data'][0]['data']
		);
		self::assertSame( array(), call_user_func( $exporters[ GraphicPrivacyHooks::ID ]['callback'], 'shopper+196@example.com', 1 )['data'], 'another address finds none' );

		$request = wp_create_user_request( 'shopper+195@example.com', 'export_personal_data' );
		self::assertIsInt( $request );
		$archive = (string) wp_tempnam( 'export.zip' );
		wp_delete_file( $archive );
		$zip = new ZipArchive();
		self::assertTrue( $zip->open( $archive, ZipArchive::CREATE ) );
		$zip->addFromString( 'index.html', '<p>report</p>' );
		$zip->close();
		do_action( 'wp_privacy_personal_data_export_file_created', $archive, '', '', $request, '' );
		self::assertTrue( $zip->open( $archive ) );
		self::assertSame( (string) file_get_contents( self::stored( $graphic->fileName() ) ), $zip->getFromName( 'uploaded-graphics/' . $graphic->fileName() ), 'its image is in the archive' );
		$zip->close();
		wp_delete_file( $archive );
	}

	// The 1.9.0 audit's ALL-D-2 (D-2381): a graphic whose file is gone is said to be missing, not named as in the export.
	public function test_the_exporter_says_a_graphics_file_is_missing_where_it_is_gone(): void {
		$graphic = $this->upload( $this->ana );
		wp_delete_file( self::stored( $graphic->fileName() ) );
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$data      = call_user_func( $exporters[ GraphicPrivacyHooks::ID ]['callback'], 'shopper+191@example.com', 1 )['data'][0]['data'];
		self::assertContains(
			array(
				'name'  => 'File in this export',
				'value' => 'Missing from the site, so it is not in this export',
			),
			$data
		);
		self::assertNotContains( 'uploaded-graphics/' . $graphic->fileName(), array_column( $data, 'value' ) );
	}

	// The 1.9.0 audit's ALL-D-1 (D-2381): an archive the images can't be put in is a warning in the log, with the
	// request's ID alone, where the export went without them unsaid.
	public function test_an_archive_the_images_cant_go_in_is_one_warning_with_the_request_alone(): void {
		$this->upload( $this->ana );
		$request = wp_create_user_request( 'shopper+191@example.com', 'export_personal_data' );
		self::assertIsInt( $request );
		$logger = new class() implements \WC_Logger_Interface {
			/**
			 * The lines written.
			 *
			 * @var list<array{level: string, message: string, context: array<mixed>}>
			 */
			public array $entries = array();
			public function add( $handle, $message, $level = \WC_Log_Levels::NOTICE ) {}
			public function log( $level, $message, $context = array() ) {
				$this->entries[] = array(
					'level'   => $level,
					'message' => $message,
					'context' => $context,
				);
			}
			public function emergency( $message, $context = array() ) {}
			public function alert( $message, $context = array() ) {}
			public function critical( $message, $context = array() ) {}
			public function error( $message, $context = array() ) {}
			public function warning( $message, $context = array() ) {}
			public function notice( $message, $context = array() ) {}
			public function info( $message, $context = array() ) {}
			public function debug( $message, $context = array() ) {}
		};
		add_filter( 'woocommerce_logging_class', static fn() => $logger );
		$archive = (string) wp_tempnam( 'not-a-zip.zip' );
		file_put_contents( $archive, 'not a zip' );

		do_action( 'wp_privacy_personal_data_export_file_created', $archive, '', '', $request, '' );

		wp_delete_file( $archive );
		self::assertCount( 1, $logger->entries );
		self::assertSame( 'warning', $logger->entries[0]['level'] );
		self::assertStringContainsString( (string) $request, $logger->entries[0]['message'] );
		self::assertStringNotContainsString( 'shopper+191', $logger->entries[0]['message'] . wp_json_encode( $logger->entries[0]['context'] ), 'no address' );
	}

	// Audit #15 (D-2233): an account's graphics are found by the post's author, an indexed column, not the title alone.
	public function test_an_accounts_graphics_are_read_by_the_author_column(): void {
		$graphic = $this->upload( $this->ana );
		$asked   = array();
		$seen    = static function ( string $sql ) use ( &$asked ): string {
			$asked[] = $sql;
			return $sql;
		};
		add_filter( 'posts_request', $seen );
		try {
			$found = $this->service( GraphicStore::class )->ofOwner( GraphicOwner::signedIn( $this->ana )->key );
		} finally {
			remove_filter( 'posts_request', $seen );
		}
		self::assertSame( array( $graphic->token ), array_map( static fn( Graphic $kept ): string => $kept->token, $found ) );
		self::assertCount( 1, $asked );
		self::assertStringContainsString( 'post_author IN (' . $this->ana . ')', $asked[0] );
	}

	public function test_the_eraser_deletes_an_accounts_graphics_and_keeps_one_an_order_holds(): void {
		$free  = $this->upload( $this->ana );
		$order = wc_create_order();
		$order->save();
		$held = $this->kept( (int) $order->get_id(), $this->ana );

		$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
		$erased  = call_user_func( $erasers[ GraphicPrivacyHooks::ID ]['callback'], 'shopper+191@example.com', 1 );
		self::assertTrue( $erased['items_removed'] );
		self::assertTrue( $erased['items_retained'] );
		self::assertCount( 1, $erased['messages'] );
		self::assertNull( $this->service( GraphicStore::class )->find( $free->token ) );
		self::assertFileDoesNotExist( self::stored( $free->fileName() ) );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $held->token ), 'kept with its order' );
	}

	public function test_a_deleted_account_takes_its_graphics_with_it(): void {
		$graphic = $this->upload( $this->ana );
		$other   = $this->upload( self::factory()->user->create( array( 'user_email' => 'shopper+192@example.com' ) ) );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->ana );
		self::assertNull( $this->service( GraphicStore::class )->find( $graphic->token ) );
		self::assertFileDoesNotExist( self::stored( $graphic->fileName() ) );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $other->token ), 'no one else\'s' );
	}

	// Audit UPD-4 (D-2271): where the host won't delete the file (here a filter that stops wp_delete_file(), as an
	// offload plugin's may), the record stays, so the eraser, the export and the next run still find the file.
	public function test_a_graphic_whose_file_the_host_will_not_delete_keeps_its_record_until_it_can(): void {
		$graphic = $this->upload( $this->ana );
		$at      = $graphic->uploaded->getTimestamp() + 7 * DAY_IN_SECONDS;
		add_filter( 'wp_delete_file', '__return_empty_string' );
		try {
			self::assertSame( 0, $this->purge( $at ) );
		} finally {
			remove_filter( 'wp_delete_file', '__return_empty_string' );
		}
		self::assertNotNull( $this->service( GraphicStore::class )->find( $graphic->token ), 'the record kept' );
		self::assertFileExists( self::stored( $graphic->fileName() ) );
		self::assertSame( 1, $this->purge( $at ), 'the next run deletes both' );
		self::assertNull( $this->service( GraphicStore::class )->find( $graphic->token ) );
		self::assertFileDoesNotExist( self::stored( $graphic->fileName() ) );
	}

	// Audit SEC-3 and D-20 (D-2272): a graphic's post deleted by any path, here WordPress's own, takes its file.
	public function test_a_graphics_file_goes_with_its_post_whatever_deletes_it(): void {
		$graphic = $this->upload( $this->ana );
		self::assertFileExists( self::stored( $graphic->fileName() ) );
		self::assertCount( 2, $this->filesOf( $graphic ), 'the print file and its display copy (D-2297)' );
		// A4's audit, A-2 (D-2685): and a line's print file, which `Graphic::files()` does not name.
		$printed = self::stored( $graphic->token . '.print.7.png' );
		copy( self::stored( $graphic->fileName() ), $printed );
		wp_delete_post( $this->postOf( $graphic ), true );
		self::assertSame( array(), $this->filesOf( $graphic ), 'both go' );
		self::assertFileDoesNotExist( $printed, 'and the print file' );
	}

	// Audit SEC-3, UPD-4 (D-2272): a file whose record went where nothing deleted it (here the plugin's listener taken
	// off) is deleted by the day's run once it is older than the retention for a graphic no order holds; a newer one, and
	// one with a record, stay.
	public function test_the_days_run_deletes_a_file_with_no_record_once_past_the_retention(): void {
		$orphan = $this->upload( $this->ana );
		$young  = $this->upload( $this->ana );
		$order  = wc_create_order();
		$order->save();
		$held = $this->kept( (int) $order->get_id(), $this->ana );
		remove_action( 'before_delete_post', array( $this->service( GraphicHooks::class ), 'deleted' ), 10 );
		try {
			wp_delete_post( $this->postOf( $orphan ), true );
			wp_delete_post( $this->postOf( $young ), true );
		} finally {
			add_action( 'before_delete_post', array( $this->service( GraphicHooks::class ), 'deleted' ), 10, 2 );
		}
		$now = time();
		// A4's audit, A-2 (D-2685): a print file whose record is gone is swept as the original is.
		$printed = self::stored( $orphan->token . '.print.7.png' );
		copy( self::stored( $orphan->fileName() ), $printed );
		touch( $printed, $now - 7 * DAY_IN_SECONDS - 1 );
		touch( self::stored( $orphan->fileName() ), $now - 7 * DAY_IN_SECONDS - 1 );
		touch( self::stored( $young->fileName() ), $now - 7 * DAY_IN_SECONDS + 60 );
		touch( self::stored( $held->fileName() ), $now - 400 * DAY_IN_SECONDS );
		self::assertSame( 0, $this->purge( $now ), 'no graphic is due' );
		self::assertFileDoesNotExist( self::stored( $orphan->fileName() ) );
		self::assertFileDoesNotExist( $printed, 'its print file too' );
		self::assertFileExists( self::stored( $young->fileName() ), 'not yet past the retention' );
		self::assertFileExists( self::stored( $held->fileName() ), 'an order holds it' );
		foreach ( array( 'index.php', '.htaccess', 'web.config' ) as $rules ) {
			self::assertFileExists( self::folder() . '/' . $rules );
		}
	}

	// The folder's walk is left out of mutation testing, as it reads the disk (infection.json5, D-2836): its own
	// rules are held here. Only the folder's graphic files older than the moment, in batches of the size asked, the
	// last one short, and no further once a batch answers false.
	public function test_the_walk_gives_the_old_graphic_files_a_batch_at_a_time_and_stops_when_told(): void {
		$now   = time();
		$names = array();
		foreach ( array( 'a', 'b', 'c', 'd', 'e' ) as $letter ) {
			$names[] = str_repeat( $letter, 32 ) . '.png';
		}
		// Each under the name it is stored by, which is what the walk gives.
		$this->service( GraphicFiles::class )->path( $names[0] );
		$names = array_map( static fn( string $name ): string => basename( self::stored( $name ) ), $names );
		sort( $names );
		foreach ( $names as $name ) {
			copy( self::FIXTURE, self::folder() . '/' . $name );
			touch( self::folder() . '/' . $name, $now - 100 );
		}
		$young = str_repeat( 'f', 32 ) . '.png';
		copy( self::FIXTURE, self::stored( $young ) );
		touch( self::stored( $young ), $now );
		$edge = str_repeat( '9', 32 ) . '.png';
		copy( self::FIXTURE, self::stored( $edge ) );
		touch( self::stored( $edge ), $now - 50 );
		file_put_contents( self::folder() . '/notes.txt', 'not a graphic' );
		touch( self::folder() . '/notes.txt', $now - 100 );
		self::assertFileExists( self::folder() . '/index.php', 'the folder\'s own files are there to be passed over' );
		touch( self::folder() . '/index.php', $now - 100 );
		$walk = $this->service( \CreativeBranding\SkateboardBuilder\Port\OldGraphicFiles::class );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Adapter\GraphicFolderWalk::class, $walk );
		try {
			$batches = array();
			$walk->each(
				$now - 50,
				2,
				static function ( array $batch ) use ( &$batches ): bool {
					$batches[] = $batch;
					return true;
				}
			);
			self::assertSame( array( 2, 2, 1 ), array_map( 'count', $batches ), 'two a batch, and the last short' );
			$found = array_merge( ...$batches );
			sort( $found );
			self::assertSame( $names, $found, 'the old graphic files alone: none changed at the moment or after, no other file' );

			$first = array();
			$walk->each(
				$now - 50,
				2,
				static function ( array $batch ) use ( &$first ): bool {
					$first[] = $batch;
					return false;
				}
			);
			self::assertCount( 1, $first, 'a batch that answers false ends the walk' );

			$whole = array();
			$walk->each(
				$now - 50,
				5,
				static function ( array $batch ) use ( &$whole ): bool {
					$whole[] = $batch;
					return true;
				}
			);
			self::assertSame( array( 5 ), array_map( 'count', $whole ), 'a last batch that is full is given once, and no empty one after it' );
			$none = 0;
			$walk->each(
				$now - 50,
				0,
				static function () use ( &$none ): bool {
					++$none;
					return true;
				}
			);
			self::assertSame( 0, $none, 'a batch of no size reads nothing' );
		} finally {
			wp_delete_file( self::folder() . '/notes.txt' );
		}
	}

	// The billed orders' adapter is left out of mutation testing, as it asks WooCommerce (infection.json5, D-2834):
	// its own rules are held here. Orders by the billing email, a guest's among them, the oldest first, a page at a
	// time, and never a refund.
	public function test_the_orders_billed_to_an_address_are_read_oldest_first_a_page_at_a_time(): void {
		$ids = array();
		foreach ( array( 0, $this->ana, 0 ) as $customer ) {
			$order = wc_create_order( array( 'customer_id' => $customer ) );
			$order->set_billing_email( 'shopper+197@example.com' );
			$order->save();
			$ids[] = (int) $order->get_id();
		}
		$other = wc_create_order();
		$other->set_billing_email( 'shopper+198@example.com' );
		$other->save();
		$refund = wc_create_refund(
			array(
				'order_id' => $ids[0],
				'amount'   => '0',
			)
		);
		self::assertInstanceOf( \WC_Order_Refund::class, $refund );
		$billed = $this->service( \CreativeBranding\SkateboardBuilder\Port\BilledOrders::class );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Adapter\WooBilledOrders::class, $billed );
		self::assertSame( array( $ids[0], $ids[1] ), $billed->billedTo( 'shopper+197@example.com', 1, 2 ), 'the first page, the oldest first' );
		self::assertSame( array( $ids[2] ), $billed->billedTo( 'shopper+197@example.com', 2, 2 ), 'the second' );
		self::assertSame( array(), $billed->billedTo( 'shopper+197@example.com', 3, 2 ) );
		self::assertSame( $ids, $billed->billedTo( 'shopper+197@example.com', 1, 10 ), 'no refund among them' );
		self::assertSame( array( (int) $other->get_id() ), $billed->billedTo( 'shopper+198@example.com', 1, 10 ) );
		self::assertSame( array(), $billed->billedTo( '', 1, 10 ), 'no address' );
		self::assertSame( array(), $billed->billedTo( 'shopper+197@example.com', 0, 10 ), 'no page' );
		self::assertSame( array(), $billed->billedTo( 'shopper+197@example.com', 1, 0 ), 'no size' );
	}

	/**
	 * Audit SEC-3 (D-2272): on a network with the plugin active on a site alone, the network's admin deletes an account
	 * where the plugin is not loaded. WordPress deletes the account's posts on that site, its graphics' records among
	 * them; the must-use file deletes their files.
	 */
	public function test_a_network_deleting_an_account_takes_its_graphics_files_where_the_plugin_is_not_loaded(): void {
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'The multisite leg (composer test:integration:multisite).' );
		}
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		$site = (int) self::factory()->blog->create();
		add_user_to_blog( $site, $this->ana, 'customer' );
		self::assertTrue( NetworkFile::ensure(), 'the must-use folder is writable here' );
		$hooks = $this->service( GraphicHooks::class );
		switch_to_blog( $site );
		try {
			$graphic = $this->kept( 0, $this->ana );
			$file    = self::stored( $graphic->fileName() );
			$view    = self::stored( $graphic->token . '-view.webp' );
			copy( $file, $view );
			// A4's audit, A-2 (D-2685): a line's print file goes with it there too.
			$printed = self::stored( $graphic->token . '.print.7.jpg' );
			copy( $file, $printed );
			self::assertFileExists( $file );
			self::assertStringContainsString( '/sites/' . $site . '/', $file );
		} finally {
			restore_current_blog();
		}
		try {
			// The network's admin, where the plugin is not loaded: its own hooks are gone, the must-use file's stay.
			remove_all_actions( 'wpmu_delete_user' );
			remove_action( 'before_delete_post', array( $hooks, 'deleted' ), 10 );
			require NetworkFile::path();
			wpmu_delete_user( $this->ana );
			self::assertFileDoesNotExist( $file );
			self::assertFileDoesNotExist( $view, 'its display copy too (D-2297)' );
			self::assertFileDoesNotExist( $printed, 'and its print file (D-2685)' );
		} finally {
			// The suite puts every hook back after the test.
			NetworkFile::remove();
			switch_to_blog( $site );
			self::empty();
			restore_current_blog();
		}
	}

	// Audit UPD-3 (D-2273): a record with no meta, as an uninstall of 1.8.0 leaves one, is read as such, counted in
	// the page's read, and deleted on the retention with its file; it no longer counts against the site.
	public function test_a_record_that_cant_be_read_is_deleted_on_the_retention_with_its_file(): void {
		$token  = str_repeat( 'c3', 16 );
		$gmt    = gmdate( 'Y-m-d H:i:s', time() - 8 * DAY_IN_SECONDS );
		$id     = wp_insert_post( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'private', 'post_name' => $token, 'post_title' => 'user:' . $this->ana, 'post_date_gmt' => $gmt, 'post_date' => get_date_from_gmt( $gmt ) ), true );
		self::assertIsInt( $id );
		copy( self::FIXTURE, (string) $this->service( GraphicFiles::class )->path( $token . '.png' ) );
		$young = $this->upload( $this->ana );
		$store = $this->service( GraphicStore::class );
		$page  = $store->page( 0, 5 );
		self::assertSame( 2, $page->read() );
		self::assertSame( array( $id ), array_map( static fn( $record ): int => $record->id, $page->unreadable ) );
		self::assertSame( 2, $store->unordered() );
		self::assertSame( 0, $this->purge( time() ), 'no graphic is due' );
		self::assertNull( get_post( $id ), 'the record that can\'t be read' );
		self::assertFileDoesNotExist( self::stored( $token . '.png' ), 'and its file, through the post\'s deletion' );
		self::assertSame( 1, $store->unordered() );
		self::assertNotNull( $store->find( $young->token ) );
	}

	public function test_a_record_whose_details_were_not_written_is_refused_and_removed(): void {
		$refuse = static fn( mixed $check, int $id, string $key ): mixed => GraphicKeys::META === $key ? false : $check;
		add_filter( 'add_post_metadata', $refuse, 10, 3 );
		try {
			$this->upload( $this->ana );
			self::fail( 'The upload was kept.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Unavailable, $refused->reason, 'the site\'s, not the file\'s (UPD-6, D-2277)' );
		} finally {
			remove_filter( 'add_post_metadata', $refuse, 10 );
		}
		self::assertSame( array(), get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'fields' => 'ids' ) ) );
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
	 * Upload the plain PNG as a signed-in user.
	 *
	 * @param int $user The user.
	 */
	private function upload( int $user ): Graphic {
		wp_set_current_user( $user );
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
	 * A graphic an order holds, as A3 will keep one.
	 *
	 * @param int $order The order.
	 * @param int $user  Its owner.
	 */
	private function kept( int $order, int $user = 0 ): Graphic {
		$owner   = 0 === $user ? GraphicOwner::session( wp_generate_password( 20, false ) ) : GraphicOwner::signedIn( $user );
		$token   = bin2hex( random_bytes( 16 ) );
		$graphic = new Graphic( $token, $owner->key, GraphicType::Png, 40, 30, 146, $this->service( Clock::class )->now(), $order );
		copy( self::FIXTURE, (string) $this->service( GraphicFiles::class )->path( $graphic->fileName() ) );
		$this->service( GraphicStore::class )->add( $graphic );
		return $graphic;
	}

	/**
	 * Which of a graphic's files are in the folder.
	 *
	 * @param Graphic $graphic The graphic.
	 * @return list<string>
	 */
	private function filesOf( Graphic $graphic ): array {
		return array_values( array_filter( $graphic->files(), static fn( string $file ): bool => is_file( self::stored( $file ) ) ) );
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
		) )->run( 0 );
	}


	/**
	 * Delete the graphics' folder, which the database's rollback does not reach.
	 */
	private static function empty(): void {
		foreach ( glob( self::folder() . '/{,.}[!.]*', GLOB_BRACE ) ?: array() as $file ) {
			wp_delete_file( $file );
		}
		if ( is_dir( self::folder() ) ) {
			rmdir( self::folder() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- The test's own folder, emptied.
		}
	}

}
