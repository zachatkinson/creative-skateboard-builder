<?php
/**
 * Uninstall tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Install\Activator;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRegistry;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Install\Uninstaller;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadingNames;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;
use CreativeBranding\SkateboardBuilder\Support\ReviewLockKey;
use CreativeBranding\SkateboardBuilder\Support\StoredNames;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\RunsWpCli;

/**
 * Uninstall leaves nothing: no table, option, transient, scheduled action or cache entry, with WooCommerce on or off
 * (D-024), and keeps the shop's own records.
 */
final class UninstallTest extends IntegrationTestCase {

	use RunsWpCli;

	/**
	 * Rows of the plugin's group in Action Scheduler's tables, whatever their status, and their log lines.
	 *
	 * @return array{actions: int, logs: int, groups: int}
	 */
	private static function actionRows(): array {
		global $wpdb;
		$actions = $wpdb->prefix . 'actionscheduler_actions';
		$groups  = $wpdb->prefix . 'actionscheduler_groups';
		$logs    = $wpdb->prefix . 'actionscheduler_logs';
		return array(
			'actions' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i a INNER JOIN %i g ON g.group_id = a.group_id WHERE g.slug = %s', $actions, $groups, Options::QUEUE_GROUP ) ), // phpcs:ignore
			'logs'    => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i l INNER JOIN %i a ON a.action_id = l.action_id INNER JOIN %i g ON g.group_id = a.group_id WHERE g.slug = %s', $logs, $actions, $groups, Options::QUEUE_GROUP ) ), // phpcs:ignore
			'groups'  => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE slug = %s', $groups, Options::QUEUE_GROUP ) ), // phpcs:ignore
		);
	}

	/**
	 * The order and the product a test made that the uninstall commits, since it drops real tables: WordPress's suite
	 * empties its own tables after the class, and none of WooCommerce's, so the order's lines and the product's lookup
	 * row would stay for the rest of the run (ALL-Q-2, D-2961).
	 *
	 * @var list<int>
	 */
	private array $kept = array();

	public function tear_down(): void {
		foreach ( $this->kept as $id ) {
			$record = wc_get_order( $id );
			$record = false === $record ? wc_get_product( $id ) : $record;
			if ( $record instanceof \WC_Data ) {
				$record->delete( true );
			}
		}
		$this->kept = array();
		parent::tear_down();
	}

	/**
	 * An order with one line carrying a builder meta key, and a product: the shop's records.
	 *
	 * @return array{order: int, item: int, product: int}
	 */
	private static function shopRecords(): array {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Deck' );
		$product->set_regular_price( '10' );
		$product->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.2500' ) );
		$product->update_meta_data( Options::META_LAYER, '41' );
		$product->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$product->update_meta_data( Options::META_RANK, '3' );
		$product->save();
		$order = wc_create_order();
		$item  = new \WC_Order_Item_Product();
		$item->set_product( $product );
		$item->set_quantity( 1 );
		// The keys the checkout writes on a build's lines (spec: Uninstall), as it writes them.
		$item->add_meta_data( Options::ORDER_BUILD, 'c0ffee', true );
		$item->add_meta_data( Options::ORDER_ROLE, Options::ROLE_KIT, true );
		$item->add_meta_data( Options::ORDER_SNAPSHOT, array( 'kit' => 1, 'picks' => array() ), true );
		$order->add_item( $item );
		$order->save();
		$items = $order->get_items();
		return array(
			'order'   => $order->get_id(),
			'item'    => (int) array_key_first( $items ),
			'product' => $product->get_id(),
		);
	}

	public function test_uninstall_leaves_nothing_and_keeps_the_shop_records(): void {
		global $wpdb;

		// Make the plugin's footprint as big as it ever gets.
		update_option( Options::DB_VERSION, '1' );
		update_option( Options::MIGRATIONS, array( 'x' => array() ) );
		update_option( Options::MIGRATION_LOCK, '1' );
		update_option( Options::SETTINGS, array( Options::SETTING_SOURCE_ORDER => array( 'field', 'table', 'attribute' ) ) );
		self::assertIsArray( get_option( Options::REINDEX ), 'saving the settings started a reindex, with its state and its job' );
		update_option( Options::IMPORT, array( 'status' => 'waiting' ), false );
		self::assertTrue( as_has_scheduled_action( Options::JOB_REINDEX, null, Options::QUEUE_GROUP ) );
		set_transient( Options::TRANSIENT_PREFIX . 'notice_1', 'x', HOUR_IN_SECONDS );
		set_transient( Options::TRANSIENT_PREFIX . 'forever', 'x' );
		set_transient( Options::TRANSIENT_PREFIX . 'wheel_face_' . md5( '1' ), array( 'refused' => 'not_square' ), 30 * DAY_IN_SECONDS );
		// A section of a kit's Build tab that was not saved, kept for the user who typed it (D-108).
		set_transient( Options::TRANSIENT_PREFIX . 'kit_draft_12_1', array( 'refused' => array() ), HOUR_IN_SECONDS );
		set_transient( Options::TRANSIENT_PREFIX . 'part_refused_12_1', array( 'deck_width' => 'x' ), HOUR_IN_SECONDS );
		set_transient( Options::RENDITIONS_FAILED, 1, 30 * DAY_IN_SECONDS );
		set_site_transient( Options::UPDATE_MANIFEST, array( 'data' => null ), HOUR_IN_SECONDS );
		wp_cache_set( 'fit:1', array( 1 ), Options::CACHE_GROUP );
		// 1.8.0 dropped the source columns: an insert that names one fails, and the table would be dropped empty (UPD-5).
		self::assertSame( 1, $wpdb->insert( Tables::specs(), array( 'part_id' => 1, 'spec' => 'width', 'number' => '8.25', 'indexed_at' => '2026-11-09 00:00:00' ) ), 'the specs table takes the row' );
		$spec_table = $this->service( SpecTables::class )->create( 'Independent', SpecTable::read( array( array( 'size' => '149' ) ) ), 'independent' );
		$binned     = $this->service( SpecTables::class )->create( 'Binned', SpecTable::read( array() ) );
		wp_trash_post( $binned );
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		// 1.9.0's shopper's graphic: its record and its file, in the graphics' folder with its rules (A1, D-2101).
		$graphic = new Graphic( str_repeat( 'ab', 16 ), 'user:1', GraphicType::Png, 1, 1, 1, new \DateTimeImmutable( '2026-12-06 00:00:00', new \DateTimeZone( 'UTC' ) ), 0 );
		file_put_contents( (string) $this->service( GraphicFiles::class )->path( $graphic->fileName() ), 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A file the plugin would have made.
		$this->service( GraphicStore::class )->add( $graphic );
		$records    = self::shopRecords();
		$this->kept = array( $records['order'], $records['product'] );
		// 1.8.0's wheel pack, and what a later release might write under the plugin's prefix, which a rollback's own list
		// of keys does not name (UPD-5, UPD-7, D-2036).
		update_post_meta( $records['product'], PackMeta::KEY, '{"wheels":[1,2]}' );
		update_post_meta( $records['product'], '_cbuild_future', 'x' );
		// 1.8.0's readings of a pack's photo and a part's photo, and a wheel's face, each with the mark that it was looked
		// at (D-1925), named by the photo they were read from: under a persistent object cache they are not in the
		// options table, and uninstall finds them by the photo (D-2071).
		$photo    = self::factory()->attachment->create( array( 'post_mime_type' => 'image/jpeg' ) );
		// The names are the adapter's own, from their one home, so a change to them reaches this test (W5-4, D-3911).
		$readings = array();
		foreach ( PhotoReadings::all() as $kind ) {
			$readings[ $kind ]           = PhotoReadingNames::kept( $kind, $photo );
			$readings[ $kind . 'seen_' ] = PhotoReadingNames::seen( $kind, $photo );
		}
		self::assertCount( 6, $readings );
		foreach ( $readings as $name ) {
			set_transient( $name, array( 'file' => null ), 30 * DAY_IN_SECONDS );
		}
		$pending  = as_schedule_single_action( 1_900_000_000, Options::JOB_MIGRATE, array(), Options::QUEUE_GROUP );
		$complete = as_enqueue_async_action( Options::JOB_MIGRATE, array( 'a' => 1 ), Options::QUEUE_GROUP );
		\ActionScheduler::store()->mark_complete( $complete );
		\ActionScheduler::logger()->log( $complete, 'done' );
		self::assertGreaterThan( 0, $pending );
		self::assertGreaterThan( 0, self::actionRows()['logs'] );

		$uploads = wp_get_upload_dir()['basedir'];
		foreach ( array( 'layers/abc-105x407.webp', 'pictures/0123456789abcdef0123456789abcdef.jpg' ) as $made ) {
			wp_mkdir_p( dirname( $uploads . '/' . Options::UPLOADS_FOLDER . '/' . $made ) );
			file_put_contents( $uploads . '/' . Options::UPLOADS_FOLDER . '/' . $made, 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A file the plugin would have made.
		}
		file_put_contents( $uploads . '/cbuild-shop-own.txt', 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- The shop's own upload beside it.

		// A customer's saved build (milestone 8): personal data, which goes with the plugin.
		$this->withRealTables(
			static function () use ( $wpdb ): void {
				$wpdb->insert( Tables::builds(), array( 'uuid' => '00000000-0000-4000-8000-0000000000aa', 'user_id' => 1, 'kit_id' => 1, 'picks' => '{}', 'assembly' => 0, 'name' => 'Kept?', 'created_at' => '2026-11-17 00:00:00', 'updated_at' => '2026-11-17 00:00:00' ) );
				self::assertSame( '1', (string) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', Tables::builds() ) ) );
				Uninstaller::run();
			}
		);

		self::assertDirectoryDoesNotExist( $uploads . '/' . Options::UPLOADS_FOLDER, 'the layers\' renditions and the composed pictures left behind' );
		self::assertFileExists( $uploads . '/cbuild-shop-own.txt', 'the shop\'s uploads are never touched' );
		wp_delete_file( $uploads . '/cbuild-shop-own.txt' );
		foreach ( Tables::all() as $table ) {
			self::assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', Tables::name( $table ) ) ), Tables::name( $table ) . ' still exists' );
		}
		$options = $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s', $wpdb->options, '%' . $wpdb->esc_like( 'cbuild' ) . '%', $wpdb->esc_like( '_transient_cbuild_' ) . '%', $wpdb->esc_like( '_transient_timeout_cbuild_' ) . '%' ) );
		self::assertSame( array(), $options, 'options or transients left behind' );
		self::assertFalse( get_option( Options::DB_VERSION ) );
		self::assertFalse( get_site_transient( Options::UPDATE_MANIFEST ), 'the update manifest cache left behind' );
		self::assertSame( array( 'actions' => 0, 'logs' => 0, 'groups' => 0 ), self::actionRows(), 'actions of any status, their logs or the group left behind' );
		self::assertSame( array(), as_get_scheduled_actions( array( 'group' => Options::QUEUE_GROUP, 'status' => '', 'per_page' => 5 ), 'ids' ) );
		self::assertFalse( wp_cache_get( 'fit:1', Options::CACHE_GROUP ), 'cache group not flushed' );

		self::assertFalse( get_option( Options::SETTINGS ), 'the settings left behind' );
		self::assertFalse( get_option( Options::REINDEX ), 'the reindex\'s state left behind' );
		self::assertFalse( get_option( Options::IMPORT ), 'a waiting import left behind' );
		self::assertNull( get_post( $spec_table ), 'a spec table left behind' );
		self::assertNull( get_post( $binned ), 'a spec table in the bin left behind' );
		self::assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE post_type = %s', $wpdb->posts, Options::POST_TYPE_SPEC_TABLE ) ) );
		self::assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE post_type = %s', $wpdb->posts, GraphicKeys::POST_TYPE ) ), 'the shoppers\' graphics\' records' );
		self::assertSame( array(), $wpdb->get_results( $wpdb->prepare( 'SELECT m.meta_key, p.post_type FROM %i m LEFT JOIN %i p ON p.ID = m.post_id WHERE m.meta_key LIKE %s', $wpdb->postmeta, $wpdb->posts, $wpdb->esc_like( '_cbuild_' ) . '%' ), ARRAY_A ), 'meta of the plugin\'s left behind' );
		self::assertNotNull( get_post( $page ), 'the shop\'s pages are never touched' );
		self::assertFalse( metadata_exists( 'post', $records['product'], Options::META_SPECS ), 'a part\'s specs left behind' );
		self::assertFalse( metadata_exists( 'post', $records['product'], Options::META_LAYER ), 'a part\'s layer image left behind' );
		self::assertFalse( metadata_exists( 'post', $records['product'], Options::META_NOT_OFFERED ), 'a part\'s Not offered box left behind' );
		self::assertFalse( metadata_exists( 'post', $records['product'], Options::META_RANK ), 'a part\'s rank left behind' );
		self::assertFalse( metadata_exists( 'post', $records['product'], PackMeta::KEY ), 'a wheel pack left behind' );
		self::assertFalse( metadata_exists( 'post', $records['product'], '_cbuild_future' ), 'a key of a later release\'s left behind' );
		foreach ( $readings as $kind => $name ) {
			self::assertFalse( get_transient( $name ), $kind . ' left behind' );
		}
		self::assertNotEmpty( get_post( $records['product'] ), 'products are never touched' );
		$order = wc_get_order( $records['order'] );
		self::assertNotFalse( $order, 'orders are never touched' );
		$line = $order->get_item( $records['item'] );
		self::assertSame( 'c0ffee', (string) $line->get_meta( Options::ORDER_BUILD ), 'order item meta is part of the shop\'s records (spec: Uninstall)' );
		self::assertSame( Options::ROLE_KIT, (string) $line->get_meta( Options::ORDER_ROLE ) );
		self::assertSame( array( 'kit' => 1, 'picks' => array() ), $line->get_meta( Options::ORDER_SNAPSHOT ) );
	}

	public function test_delete_jobs_by_sql_removes_only_the_plugin_group(): void {
		$ours   = as_enqueue_async_action( Options::JOB_MIGRATE, array(), Options::QUEUE_GROUP );
		$theirs = as_enqueue_async_action( 'cbuild_test_other_plugin', array(), 'another-plugin' );
		\ActionScheduler::logger()->log( $ours, 'ours' );
		\ActionScheduler::logger()->log( $theirs, 'theirs' );
		// Two log lines: Action Scheduler's own "action created" and this one.
		self::assertSame( array( 'actions' => 1, 'logs' => 2, 'groups' => 1 ), self::actionRows() );
		$theirLogs = count( \ActionScheduler::logger()->get_logs( $theirs ) );

		Uninstaller::deleteJobsBySql();

		self::assertSame( array( 'actions' => 0, 'logs' => 0, 'groups' => 0 ), self::actionRows() );
		self::assertCount( 1, as_get_scheduled_actions( array( 'group' => 'another-plugin', 'status' => '', 'per_page' => 5 ), 'ids' ), 'the other plugin\'s action stays' );
		self::assertCount( $theirLogs, \ActionScheduler::logger()->get_logs( $theirs ), 'and its logs' );
	}

	public function test_delete_jobs_removes_the_import_expirys_group_too(): void {
		as_schedule_single_action( $this->now() + 3600, ImportExpiry::JOB, array(), Upkeep::GROUP );
		Uninstaller::deleteJobs();
		global $wpdb;
		self::assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE slug = %s', $wpdb->prefix . 'actionscheduler_groups', Upkeep::GROUP ) ), 'its group gone' ); // phpcs:ignore
		self::assertSame( array(), as_get_scheduled_actions( array( 'hook' => ImportExpiry::JOB, 'status' => '', 'per_page' => 5 ), 'ids' ), 'and its action' );
	}

	public function test_uninstall_with_woocommerce_deactivated_removes_the_actions_too(): void {
		if ( ! self::hasWpCli() ) {
			self::markTestSkipped( 'Needs wp on the path (wp-env).' );
		}
		// On the integration site (its own tables), as a shop does it: deactivate the builder, then WooCommerce, then
		// delete the builder. uninstall.php runs with no Action Scheduler loaded (D-024).
		// The second site keeps its state between runs, so the test empties the plugin's queue there itself.
		// It is brought up to date first: a site with a migration pending queues that job itself on every request.
		self::wpEval( '\\CreativeBranding\\SkateboardBuilder\\Plugin::container()->get( \\CreativeBranding\\SkateboardBuilder\\Install\\Migrations\\MigrationRunner::class )->run(); \\CreativeBranding\\SkateboardBuilder\\Install\\Uninstaller::deleteJobs();' );
		$seed = self::wpEval( 'echo as_enqueue_async_action( "' . Options::JOB_MIGRATE . '", array(), "' . Options::QUEUE_GROUP . '", true ) > 0 ? "queued" : "not queued";' );
		self::assertSame( 'queued', $seed['out'], $seed['err'] );
		$count = 'global $wpdb; echo (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}actionscheduler_actions a INNER JOIN {$wpdb->prefix}actionscheduler_groups g ON g.group_id = a.group_id WHERE g.slug = \'' . Options::QUEUE_GROUP . '\'" ), "|", (int) $wpdb->get_var( "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE \'{$wpdb->prefix}cbuild_%\'" ), "|", (string) get_option( "' . Options::DB_VERSION . '", "none" );';
		self::assertSame( '1|3|' . MigrationRegistry::VERSION, self::wpEval( $count )['out'], 'one action, three tables, the version before' );
		try {
			$off = self::wp( 'plugin', 'deactivate', 'creative-skateboard-builder' );
			self::assertSame( 0, $off['code'], $off['err'] );
			self::assertStringContainsString( 'Deactivated 1 of 1', $off['out'], 'the deactivate ran: a redirect exits 0 before it does (#249)' );
			$gone = self::wp( 'plugin', 'uninstall', 'creative-skateboard-builder', '--skip-delete', '--skip-plugins=woocommerce', '--skip-themes' );
			self::assertSame( 0, $gone['code'], $gone['err'] );
			self::assertStringNotContainsString( 'Fatal', $gone['err'] . $gone['out'] );
			self::assertSame( '0|0|none', self::wpEval( $count )['out'], 'no action, no table, no version after' );
		} finally {
			self::wp( 'plugin', 'activate', 'creative-skateboard-builder' );
		}
		// Activation asks for every part to be read again (D-082): the one action is that job.
		self::assertSame( '1|3|' . MigrationRegistry::VERSION, self::wpEval( $count )['out'], 'reactivated: the tables and the version are back, and the reindex waits' );
		self::assertSame( Options::JOB_REINDEX, self::wpEval( 'global $wpdb; echo $wpdb->get_var( "SELECT a.hook FROM {$wpdb->prefix}actionscheduler_actions a INNER JOIN {$wpdb->prefix}actionscheduler_groups g ON g.group_id = a.group_id WHERE g.slug = \'' . Options::QUEUE_GROUP . '\'" );' )['out'] );
		self::wpEval( '\\CreativeBranding\\SkateboardBuilder\\Install\\Uninstaller::deleteJobs(); delete_option( "' . Options::REINDEX . '" );' );
	}

	public function test_a_plugin_command_runs_on_a_second_site_woocommerce_was_just_installed_on(): void {
		if ( ! self::hasWpCli() ) {
			self::markTestSkipped( 'Needs wp on the path (wp-env).' );
		}
		// A matrix leg's empty database server (#249): the second site is installed there by hasWpCli(), and WooCommerce's
		// first install arms its setup wizard's redirect for 30 seconds. While it is armed, the next WP-CLI command that
		// loads wp-admin (every `wp plugin` command does) is sent to the wizard and exits 0 before it runs.
		self::onFreshSite(
			'cbuildfresh_',
			static function (): void {
				self::readySecondSite();
				$list = self::wp( 'plugin', 'list', '--status=active', '--field=name' );
				self::assertSame( 0, $list['code'], $list['err'] );
				self::assertStringContainsString( 'creative-skateboard-builder', $list['out'], 'the command ran, not WooCommerce\'s redirect to its wizard' );
			}
		);
	}

	public function test_a_deleted_network_site_drops_the_plugin_tables(): void {
		$tables = apply_filters( 'wpmu_drop_tables', array( 'wp_posts' ), 1 );
		foreach ( Tables::all() as $table ) {
			self::assertContains( Tables::name( $table ), $tables );
		}
		self::assertSame( 'not a list', Uninstaller::siteTables( 'not a list' ) );
	}

	public function test_uninstall_on_a_network_clears_every_site(): void {
		global $wpdb;
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'The multisite leg (composer test:integration:multisite).' );
		}
		$site = (int) self::factory()->blog->create();
		$this->withRealTables(
			static function () use ( $site, $wpdb ): void {
				Activator::activate( true );
				switch_to_blog( $site );
				$specs = Tables::specs();
				self::assertNotNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $specs ) ), 'installed on the second site first' );
				self::assertSame( MigrationRegistry::VERSION, (string) get_option( Options::DB_VERSION ) );
				set_transient( Options::TRANSIENT_PREFIX . 'x', 'x', HOUR_IN_SECONDS );
				restore_current_blog();

				self::assertTrue( NetworkFile::ensure(), 'the network\'s must-use file, written on activation' );
				$wpdb->last_error = '';
				Uninstaller::run();
				self::assertSame( '', $wpdb->last_error, 'a site with no Action Scheduler tables raises nothing' );
				self::assertFileDoesNotExist( NetworkFile::path(), 'and the must-use file goes with the plugin (#8)' );

				switch_to_blog( $site );
				try {
					foreach ( Tables::all() as $table ) {
						self::assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', Tables::name( $table ) ) ), Tables::name( $table ) . ' still exists on the second site' );
					}
					self::assertStringContainsString( '_' . $site . '_', $specs, 'the second site has tables of its own' );
					foreach ( Options::names() as $option ) {
						self::assertFalse( get_option( $option ), $option . ' left on the second site' );
					}
					self::assertFalse( get_transient( Options::TRANSIENT_PREFIX . 'x' ) );
				} finally {
					restore_current_blog();
				}
			}
		);
		self::assertFalse( get_option( Options::DB_VERSION ), 'and the first site' );
	}

	public function test_uninstall_php_without_the_autoloader_loads_all_the_uninstaller_needs(): void {
		// One uninstaller: with no vendor/ folder uninstall.php requires the class files themselves. Every class of
		// the plugin's that the uninstaller, or a file it needs, names must be among them, or it would fatal there.
		$source = (string) file_get_contents( CBUILD_PATH . 'uninstall.php' );
		self::assertSame( 1, preg_match_all( '/Uninstaller::run\(\)/', $source ), 'and nothing of its own beside the call' );
		self::assertStringNotContainsString( '$wpdb', $source );
		preg_match_all( "#require_once __DIR__ \\. '/(src/[^']+)'#", $source, $required );
		$required = $required[1];
		self::assertContains( 'src/Install/Uninstaller.php', $required );
		foreach ( $required as $file ) {
			self::assertFileExists( CBUILD_PATH . $file );
			$code = (string) file_get_contents( CBUILD_PATH . $file );
			preg_match_all( '/^use CreativeBranding\\\\SkateboardBuilder\\\\([A-Za-z\\\\]+);/m', $code, $uses );
			foreach ( $uses[1] as $class ) {
				self::assertContains( 'src/' . str_replace( '\\', '/', $class ) . '.php', $required, "{$file} uses {$class}, which uninstall.php does not load" );
			}
			// A class of the file's own namespace needs no import, so every class called statically is looked for too.
			preg_match( '/^namespace CreativeBranding\\\\SkateboardBuilder\\\\([A-Za-z\\\\]+);/m', $code, $namespace );
			preg_match_all( '/(?<![\\\\A-Za-z_$>])([A-Z][A-Za-z]+)::/', $code, $called );
			foreach ( array_unique( $called[1] ) as $class ) {
				$own = 'src/' . str_replace( '\\', '/', ( $namespace[1] ?? '' ) . '\\' . $class ) . '.php';
				if ( file_exists( CBUILD_PATH . $own ) ) {
					self::assertContains( $own, $required, "{$file} calls {$class}, which uninstall.php does not load" );
				}
			}
			self::assertDoesNotMatchRegularExpression( '/\\\\CreativeBranding\\\\SkateboardBuilder\\\\(?!Install\\\\Uninstaller)/', $code, "{$file} names a class by its full name" );
			self::assertStringNotContainsString( 'Plugin::', $code, "{$file} reaches for the container" );
		}
	}

	// The 1.9.0 audit's ALL-A-1: the spec tables were deleted a page of 100 at a time until a page came back empty, so
	// a post a plugin's `pre_delete_post` refused came back on every page, and uninstall went round until PHP stopped
	// it, with the tables, options and graphics never removed. A refused post is passed over, and asked once.
	public function test_uninstall_passes_over_a_spec_table_a_plugin_refuses_to_delete_and_removes_the_rest(): void {
		$tables = $this->service( SpecTables::class );
		$kept   = $tables->create( 'Kept', SpecTable::read( array() ) );
		$gone   = $tables->create( 'Gone', SpecTable::read( array() ) );
		update_option( Options::DB_VERSION, '1' );
		$asked  = 0;
		$refuse = static function ( mixed $check, \WP_Post $post ) use ( $kept, &$asked ): mixed {
			if ( $post->ID !== $kept ) {
				return $check;
			}
			++$asked;
			if ( $asked > 5 ) {
				throw new \RuntimeException( 'uninstall asked to delete the refused post ' . $asked . ' times' );
			}
			return false;
		};
		add_filter( 'pre_delete_post', $refuse, 10, 2 );
		try {
			$this->withRealTables( static fn() => Uninstaller::site() );
		} finally {
			remove_filter( 'pre_delete_post', $refuse, 10 );
		}
		self::assertSame( 1, $asked, 'the refused post asked once' );
		self::assertNull( get_post( $gone ), 'the other table deleted' );
		self::assertNotNull( get_post( $kept ), 'the refused one left, as the plugin asked' );
		self::assertFalse( get_option( Options::DB_VERSION ), 'and the rest of uninstall run' );
	}

	// The release audit's UPD-8 (D-2280): posts are deleted by the `cbuild_` prefix too, as the meta is (D-1772), so a
	// later release's type, left after a rollback to this one, goes with an uninstall; another plugin's type stays.
	public function test_uninstall_deletes_posts_of_any_type_under_the_plugins_prefix(): void {
		$later = self::factory()->post->create( array( 'post_type' => 'cbuild_later', 'post_status' => 'private', 'post_title' => 'user:1' ) );
		$kept  = self::factory()->post->create( array( 'post_type' => 'cbuildx_other', 'post_status' => 'publish' ) );
		$this->withRealTables( static fn() => Uninstaller::site() );
		self::assertNull( get_post( $later ) );
		self::assertNotNull( get_post( $kept ), 'only the prefix with its underscore' );
	}

	// The release audit's UPD-1 (D-2830): a line's hold, left by a request that stopped mid-refusal, has a name of its
	// own for each line, so no fixed list names it; uninstall finds it by its prefix. Another plugin's option stays.
	public function test_uninstall_deletes_a_lines_hold_left_behind(): void {
		add_option( ReviewLockKey::PREFIX . '41_7', '1765000000', '', false );
		add_option( 'cbuild_refusingx_other', 'kept', '', false );
		$this->withRealTables( static fn() => Uninstaller::site() );
		self::assertFalse( get_option( ReviewLockKey::PREFIX . '41_7' ) );
		self::assertSame( 'kept', get_option( 'cbuild_refusingx_other' ), 'only the prefix' );
	}

	// The release audit's UPD-7 (D-2838): where orders are posts, the prefix took the order's own meta with it, which
	// docs/PRIVACY.md says stays with the order. A key found on an order is left; the plugin's on its own posts goes.
	public function test_uninstall_leaves_an_orders_own_meta_where_orders_are_posts(): void {
		$order = self::factory()->post->create( array( 'post_type' => 'shop_order', 'post_status' => 'wc-processing' ) );
		$part  = self::factory()->post->create( array( 'post_type' => 'product' ) );
		add_post_meta( $order, '_cbuild_graphic_waiting_sent', '1' );
		add_post_meta( $part, '_cbuild_later_release', 'x' );
		try {
			$this->withRealTables( static fn() => Uninstaller::site() );
			self::assertSame( '1', get_post_meta( $order, '_cbuild_graphic_waiting_sent', true ), 'the order keeps its record' );
			self::assertSame( '', get_post_meta( $part, '_cbuild_later_release', true ), 'a key on no order still goes by the prefix' );
		} finally {
			// Uninstall drops tables, which ends the test's transaction, so the order it kept would stay for the tests
			// after it: it is deleted here, and that kept too.
			wp_delete_post( $order, true );
			wp_delete_post( $part, true );
			self::commit_transaction();
		}
	}

	// The whole pass's ALL-G-1 (D-2838): Action Scheduler's store throws where an action's row is gone by the time it
	// is deleted, as when a runner's cleaner took it; uninstall stopped there, before the uploads folder, which held
	// shoppers' images with no plugin left to remove them. The folder goes first, and a row gone is passed over.
	public function test_an_action_gone_while_uninstall_clears_the_queue_is_passed_over_and_the_uploads_still_go(): void {
		global $wpdb;
		$first  = as_schedule_single_action( $this->now() + HOUR_IN_SECONDS, 'cbuild_index_part', array( 'product' => 1 ), Options::QUEUE_GROUP );
		$second = as_schedule_single_action( $this->now() + HOUR_IN_SECONDS, 'cbuild_index_part', array( 'product' => 2 ), Options::QUEUE_GROUP );
		$folder = wp_get_upload_dir()['basedir'] . '/' . Options::UPLOADS_FOLDER . '/graphics';
		wp_mkdir_p( $folder );
		file_put_contents( $folder . '/left.png', 'a shopper\'s image' );
		// The cleaner: once the store has deleted one, the other's row is gone before the store reaches it.
		$cleaner = static function () use ( $wpdb, $first, $second ): void {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE action_id IN ( %d, %d )', $wpdb->prefix . 'actionscheduler_actions', $first, $second ) );
		};
		add_action( 'action_scheduler_deleted_action', $cleaner );
		try {
			$this->withRealTables( static fn() => Uninstaller::site() );
		} finally {
			remove_action( 'action_scheduler_deleted_action', $cleaner );
		}
		self::assertDirectoryDoesNotExist( wp_get_upload_dir()['basedir'] . '/' . Options::UPLOADS_FOLDER );
		self::assertFalse( as_has_scheduled_action( 'cbuild_index_part', null, Options::QUEUE_GROUP ) );
	}

	public function test_uninstall_is_idempotent(): void {
		global $wpdb;
		$this->withRealTables( static fn() => Uninstaller::run() );
		$wpdb->last_error = '';
		$this->withRealTables( static fn() => Uninstaller::run() );
		// ALL-Q-5 (c): "raises nothing" is read, as the network's test reads it.
		self::assertSame( '', $wpdb->last_error, 'a second run on an empty site raises nothing' );
		self::assertFalse( get_option( Options::DB_VERSION ) );
	}

	// M15's saved views (D-580): a scope of the plugin's own in core's preferences, which core keeps in each user's
	// `{prefix}persisted_preferences`. Uninstalling takes the plugin's scopes out, and leaves the editor's.
	public function test_uninstall_takes_the_plugins_saved_views_out_of_each_users_preferences(): void {
		global $wpdb;
		$key     = $wpdb->get_blog_prefix() . 'persisted_preferences';
		$shopper = self::factory()->user->create( array( 'user_email' => 'shopper+1@example.com' ) );
		$owner   = self::factory()->user->create( array( 'user_email' => 'shopper+2@example.com' ) );
		$elsewhere = self::factory()->user->create( array( 'user_email' => 'shopper+3@example.com' ) );
		update_user_meta(
			$shopper,
			$key,
			array(
				'core/edit-post'                    => array( 'welcomeGuide' => false ),
				Options::PREFERENCES_SCOPE . '/check' => array( 'view' => array( 'type' => 'table' ) ),
				'creative-skateboard-builder-other' => array( 'kept' => true ),
				'_modified'                         => '2026-11-28T09:00:00.000Z',
			)
		);
		update_user_meta( $owner, $key, array( Options::PREFERENCES_SCOPE . '/import' => array( 'view' => array() ) ) );
		update_user_meta( $elsewhere, $key, 'not an array' );
		// More users than one page of 200 (M15's audit): each one's meta goes, which takes it out of the query, so a
		// query paged while the meta changed would skip the users after the first page.
		$many = array();
		for ( $n = 4; $n <= 205; $n++ ) {
			$many[ $n ] = self::factory()->user->create( array( 'user_email' => 'shopper+' . $n . '@example.com' ) );
			update_user_meta( $many[ $n ], $key, array( Options::PREFERENCES_SCOPE . '/check' => array( 'view' => array() ) ) );
		}

		$this->withRealTables( static fn() => Uninstaller::site() );

		self::assertSame(
			array(
				'core/edit-post'                    => array( 'welcomeGuide' => false ),
				'creative-skateboard-builder-other' => array( 'kept' => true ),
				'_modified'                         => '2026-11-28T09:00:00.000Z',
			),
			get_user_meta( $shopper, $key, true ),
			'the editor\'s and anyone else\'s kept, only the plugin\'s own scopes out'
		);
		self::assertSame( '', get_user_meta( $owner, $key, true ), 'none left: the meta goes' );
		self::assertSame( 'not an array', get_user_meta( $elsewhere, $key, true ), 'a value the plugin did not write, left alone' );
		$left = array_keys( array_filter( $many, static fn( int $user ): bool => '' !== get_user_meta( $user, $key, true ) ) );
		self::assertSame( array(), $left, 'every user\'s saved views out, past the first page of 200' );
	}

	// The 1.6.0 audit's S9-1 (D-1105): the time each customer's builds were erased, a user option on the site, goes too.
	public function test_uninstall_takes_out_each_users_erasure_time(): void {
		global $wpdb;
		// An address no other test of the class takes: the network's test commits its users.
		$shopper = self::factory()->user->create( array( 'user_email' => 'shopper+301@example.com' ) );
		self::assertIsInt( $shopper );
		update_user_option( $shopper, StoredNames::ERASED, 1764633600 );
		update_user_meta( $shopper, 'cbuild_erased_elsewhere', 'kept' );
		self::assertSame( '1764633600', (string) get_user_meta( $shopper, $wpdb->get_blog_prefix() . StoredNames::ERASED, true ) );

		$this->withRealTables( static fn() => Uninstaller::site() );

		self::assertFalse( get_user_option( StoredNames::ERASED, $shopper ) );
		self::assertSame( 'kept', get_user_meta( $shopper, 'cbuild_erased_elsewhere', true ), 'another key left alone' );
	}
}
