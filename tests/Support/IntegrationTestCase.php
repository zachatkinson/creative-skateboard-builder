<?php
/**
 * Base class for integration tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRegistry;
use CreativeBranding\SkateboardBuilder\Install\Schema;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use WP_Interactivity_API;
use WP_UnitTestCase;

/**
 * Makes sure the schema exists and is current, empties the plugin's tables and queue before each test, puts back what
 * the test changed after it, and hands out the container. Its helpers are traits of their own, each one job: the queue,
 * the network, a test's requests; WP-CLI's is used only by the classes that spawn it (D-3581). PHPUnit 9.6:
 * set_up()/tear_down(), no attributes (docs/STANDARDS.md: Testing).
 */
abstract class IntegrationTestCase extends WP_UnitTestCase {

	use AsksTheSite;
	use GlobalAttributes;
	use OnTheNetwork;
	use RunsTheQueue;
	use StoresSettings;

	/**
	 * Set up.
	 */
	public function set_up(): void {
		global $wpdb;
		// `$_SERVER` as the test found it, put back after: WordPress's test case resets it only for core's own tests
		// (abstract-testcase.php, WP_RUN_CORE_TESTS), so an address a test set outlived it, a failed one's too (the
		// 1.11.0 audit's ALL-L2-6).
		$this->server = $_SERVER;
		// What is on disk before the test, so what it makes goes after it (#284, #289, D-2609).
		$this->onDisk = self::onDisk();
		// No REST server from the test before: WordPress's test case keeps one for the run, and each test that registered
		// a route registered it on that one again, up to 80,589 handlers and a 1.5 GB peak (#274, D-2603). A test
		// registers the routes it reaches (restRoutes()).
		$GLOBALS['wp_rest_server'] = null;
		// No Interactivity API state from the test before, as a request starts with none: WordPress keeps it in one global
		// for the process and merges each page's into it (class-wp-interactivity-api.php:255), so a step of 14 cards a
		// test drew left 13 past the next test's one (CI run 50947182885, seed 1797903966, D-4043).
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
		// The object cache first: it is the last test's, which may hold what that test's rollback took back, so a read
		// below would see a value the table no longer has (L3-14's shuffled run, D-1960).
		wp_cache_flush();
		self::restoreOptions();
		// The styles and scripts queued or printed by the last test are not this one's, as a new request has none: what
		// the process registered stays (L3-14's shuffled run, D-1960).
		foreach ( array( wp_styles(), wp_scripts() ) as $queue ) {
			$queue->queue = array();
			$queue->done  = array();
			$queue->to_do = array();
		}
		// WooCommerce's product screen notices are a static array a request starts empty: a pack refused by the last
		// test would otherwise be read as this one's (CI's object-cache leg, seed 1796590993, at fd4484e3). Only once a
		// test has loaded the class: loading it hooks WooCommerce's meta boxes into every test after.
		if ( class_exists( \WC_Admin_Meta_Boxes::class, false ) ) {
			\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		}
		// Before the test transaction opens: TRUNCATE and CREATE commit implicitly. A previous test may have
		// uninstalled, so the schema is put back first, as real tables (the WordPress suite rewrites CREATE TABLE to
		// CREATE TEMPORARY TABLE, which dbDelta cannot see on the next run). The lock is a row written around the
		// options API, so a test that took it and rolled back may still hold it.
		delete_option( Options::MIGRATION_LOCK );
		// A test that makes real tables commits what it wrote before, so a spec table, the settings or the reindex's
		// state it left would be here for the next test. The tables go first: deleting one asks for a reindex.
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s', $wpdb->posts, Options::POST_TYPE_SPEC_TABLE ) ) as $left ) { // phpcs:ignore
			wp_delete_post( (int) $left, true );
		}
		delete_option( Options::SETTINGS );
		delete_option( Options::REINDEX );
		self::dropLeftoverSites();
		Schema::install();
		foreach ( Tables::all() as $table ) {
			$wpdb->query( 'TRUNCATE TABLE ' . Tables::name( $table ) ); // phpcs:ignore
		}
		if ( MigrationRegistry::VERSION !== get_option( Options::DB_VERSION ) ) {
			update_option( Options::DB_VERSION, MigrationRegistry::VERSION, true );
			delete_option( Options::MIGRATIONS );
		}
		self::clearQueues();
		parent::set_up();
		wp_cache_flush();
		// Whether the shop offers a shopper's graphic is read once a request (D-2746), and each test is a request: the
		// suite's one container gives it an adapter with no answer yet.
		$used = new \CreativeBranding\SkateboardBuilder\Adapter\WooGraphicsUsed( $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicStore::class ) );
		$this->container()->set( \CreativeBranding\SkateboardBuilder\Port\GraphicsUsed::class, $used );
		$this->container()->set( \CreativeBranding\SkateboardBuilder\Adapter\WooGraphicsUsed::class, $used );
		// The deck-alone lines judged are kept for one request too (#374): the 1.13.0 audit's TST-9.
		$this->container()->set( \CreativeBranding\SkateboardBuilder\Cart\DeckAloneLines::class, new \CreativeBranding\SkateboardBuilder\Cart\DeckAloneLines() );
		// The email's copies of a graphic are made once a request (D-3555): the last test's, by the same token and path,
		// would answer this one's without an editor opened (the 1.13.0 audit's T2-2).
		$this->container()->set( \CreativeBranding\SkateboardBuilder\Port\MailImages::class, new \CreativeBranding\SkateboardBuilder\Adapter\WpMailImages() );
		// How far the shop has set the builder up is read once a request, and the Overview holds what it read: a test
		// that drew a shop set up left every step ticked on the next one's empty shop (CI run 51496179773, seed
		// 1798081369, the 1.14.0 audit's TPHP-1).
		$setup = new \CreativeBranding\SkateboardBuilder\Service\SetupState( $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicDecks::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\CheckRuns::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\ShopStanding::class ) );
		$this->container()->set( \CreativeBranding\SkateboardBuilder\Service\SetupState::class, $setup );
		$this->container()->set( \CreativeBranding\SkateboardBuilder\Admin\OverviewScreen::class, new \CreativeBranding\SkateboardBuilder\Admin\OverviewScreen( $setup, $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\CheckRuns::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\ShopStanding::class ) ) );
		// WordPress loads the suite at its non-debug error level, which hides deprecations and notices. Every level
		// is reported while a test runs, and phpunit-integration.xml.dist turns each into a failure.
		$this->errorLevel = error_reporting( E_ALL ); // phpcs:ignore
	}

	/**
	 * What was on disk before the test: whether the network's must-use file was there, the shoppers' graphics' folder,
	 * and the files in it.
	 *
	 * @var array{network: bool, folder: string, files: list<string>}
	 */
	private array $onDisk = array(
		'network' => false,
		'folder'  => '',
		'files'   => array(),
	);

	/**
	 * The network's must-use file and the shoppers' graphics' files as they are now.
	 *
	 * @return array{network: bool, folder: string, files: list<string>}
	 */
	private static function onDisk(): array {
		$folder = (string) ( \CreativeBranding\SkateboardBuilder\Adapter\UploadsFolder::of( Options::UPLOADS_FOLDER . '/' . \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::FOLDER )['dir'] ?? '' );
		$files  = '' === $folder ? false : glob( $folder . '/*' );
		return array(
			'network' => is_file( \CreativeBranding\SkateboardBuilder\Install\NetworkFile::path() ),
			'folder'  => $folder,
			'files'   => false === $files ? array() : $files,
		);
	}

	/**
	 * Removes what the test made on disk and left: the network's must-use file, which every activation on a network
	 * writes and the next process on the site loads (#289), and the shoppers' graphics' files, which the purge's
	 * benchmark met (#284). A lane's site keeps them from run to run; CI's fresh sites never saw them (D-2609).
	 */
	private function leftoversRemoved(): void {
		if ( ! $this->onDisk['network'] && is_file( \CreativeBranding\SkateboardBuilder\Install\NetworkFile::path() ) ) {
			\CreativeBranding\SkateboardBuilder\Install\NetworkFile::remove();
		}
		if ( '' === $this->onDisk['folder'] ) {
			return;
		}
		$now = glob( $this->onDisk['folder'] . '/*' );
		foreach ( array_diff( false === $now ? array() : $now, $this->onDisk['files'] ) as $made ) {
			if ( is_file( $made ) ) {
				unlink( $made ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- the test's own file.
			}
		}
	}

	/**
	 * The taxonomies the test registered, taken back after it (registerTaxonomy()).
	 *
	 * @var list<string>
	 */
	private array $taxonomies = array();

	/**
	 * `$_SERVER` before the test.
	 *
	 * @var array<mixed>
	 */
	private array $server = array();

	/**
	 * The error level before the test.
	 *
	 * @var int
	 */
	private int $errorLevel = E_ALL;

	/**
	 * The plugin's options and transients as the suite installed them, each a row of the options table, read before
	 * the first test.
	 *
	 * @var list<array<string, string>>|null
	 */
	private static ?array $installed = null;

	/**
	 * Puts the plugin's options and transients back as the suite installed them. A test that makes real tables commits
	 * what it wrote before, and its rollback then takes back only what came after: UninstallTest leaves its waiting
	 * import, its schema version and its migrations' states, which the next test met in another order (L3-14, D-1960).
	 * Written as rows, outside the test's transaction, as the tables above are.
	 */
	private static function restoreOptions(): void {
		global $wpdb;
		$where = $wpdb->prepare(
			'option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
			$wpdb->esc_like( 'cbuild_' ) . '%',
			$wpdb->esc_like( '_transient_cbuild_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_cbuild_' ) . '%',
			'%' . $wpdb->esc_like( '_site_transient_' ) . '%' . $wpdb->esc_like( 'cbuild_' ) . '%'
		);
		if ( null === self::$installed ) {
			/** @var list<array<string, string>> $rows */
			$rows            = $wpdb->get_results( "SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE {$where}", ARRAY_A ); // phpcs:ignore
			self::$installed = $rows;
			return;
		}
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE {$where}" ); // phpcs:ignore
		foreach ( self::$installed as $row ) {
			$wpdb->insert( $wpdb->options, $row ); // phpcs:ignore
		}
		wp_cache_flush();
	}

	/**
	 * Tear down.
	 */
	public function tear_down(): void {
		error_reporting( $this->errorLevel ); // phpcs:ignore
		$_SERVER = $this->server;
		foreach ( $this->taxonomies as $taxonomy ) {
			unregister_taxonomy( $taxonomy );
		}
		$this->taxonomies = array();
		parent::tear_down();
		// The test's server goes with it, and its routes with the server (#274, D-2603).
		$GLOBALS['wp_rest_server'] = null;
		$this->leftoversRemoved();
		LayerFiles::removeMade();
		LayerFiles::emptyRenditions();
		// WooCommerce's mark that a product's boxes were saved is a static, kept for the process: a save by a later test
		// would do nothing and say nothing (ALL-T-9, D-2968).
		if ( class_exists( \WC_Admin_Meta_Boxes::class, false ) ) {
			( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->setValue( null, false );
		}
		// Logs hold no names, emails or addresses (docs/AUDIT.md; the 1.6.0 audit's S9-3 and S13-2).
		self::assertSame( array(), LogCollector::personal(), 'A log line of the plugin\'s names a person.' );
	}


	/**
	 * Run a callback with the WordPress test suite's temporary-table rewrites off, so CREATE TABLE and DROP TABLE
	 * act on real tables (the plugin's schema and uninstall are what is under test). set_up() here runs the schema
	 * before parent::set_up(), so the tables are always real.
	 *
	 * @param callable $callback Work.
	 */
	protected function withRealTables( callable $callback ): void {
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );
		try {
			$callback();
		} finally {
			add_filter( 'query', array( $this, '_create_temporary_tables' ) );
			add_filter( 'query', array( $this, '_drop_temporary_tables' ) );
		}
	}

	/**
	 * WooCommerce's mailer built again, with no mail sent yet. It is built once a process, and each test puts back the
	 * hooks it began with, so a mailer an earlier test built has lost its header, footer and order details and its
	 * emails their actions; built again, each email reads its settings as they now are. Where the mailer before it kept
	 * its hooks, as one built before the suite saved them does (CI's HPOS sync leg), they are taken off first, so the
	 * order's details are not said twice (D-3415).
	 */
	protected static function freshMailer(): void {
		foreach ( iterator_to_array( HookedCallbacks::each(), false ) as $callback ) {
			$owner = is_array( $callback['function'] ) ? $callback['function'][0] : null;
			if ( $owner instanceof \WC_Emails || $owner instanceof \WC_Email ) {
				remove_filter( $callback['name'], $callback['function'], $callback['priority'] );
			}
		}
		( new \ReflectionProperty( \WC_Emails::class, 'instance' ) )->setValue( null, null );
		WC()->mailer();
		reset_phpmailer_instance();
	}

	/**
	 * Now, in seconds, from the Clock the plugin reads (UTC), not the wall clock's `time()` (the 1.11.0 audit's
	 * ALL-L3-14).
	 */
	protected function now(): int {
		return $this->service( \CreativeBranding\SkateboardBuilder\Port\Clock::class )->now()->getTimestamp();
	}

	/**
	 * Registers a taxonomy for this test alone: WordPress's test case takes back what core's tests register, not a
	 * plugin's, so a taxonomy taken back at the end of a test's body stayed for every later test once an assertion
	 * before it failed (the 1.11.0 audit's ALL-L2-6).
	 *
	 * @param string              $taxonomy The taxonomy.
	 * @param string|list<string> $types    The object types it is for.
	 */
	protected function registerTaxonomy( string $taxonomy, string|array $types ): void {
		register_taxonomy( $taxonomy, $types );
		$this->taxonomies[] = $taxonomy;
	}

	/**
	 * The plugin's container.
	 */
	protected function container(): Container {
		return Plugin::container();
	}

	/**
	 * Resolve a service.
	 *
	 * @template T of object
	 * @param class-string<T> $id Class.
	 * @return T
	 */
	protected function service( string $id ) {
		return $this->container()->get( $id );
	}
}
