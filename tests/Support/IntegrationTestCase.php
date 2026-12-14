<?php
/**
 * Base class for integration tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRegistry;
use CreativeBranding\SkateboardBuilder\Install\QueueGroups;
use CreativeBranding\SkateboardBuilder\Install\Schema;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use WP_UnitTestCase;

/**
 * Makes sure the schema exists and is current, empties the plugin's tables and queue before each test, and hands out
 * the container. PHPUnit 9.6: set_up()/tear_down(), no attributes (docs/STANDARDS.md: Testing).
 */
abstract class IntegrationTestCase extends WP_UnitTestCase {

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
		// WooCommerce's mark that a product's boxes were saved is a static, kept for the process: a save by a later test
		// would do nothing and say nothing (ALL-T-9, D-2968).
		if ( class_exists( \WC_Admin_Meta_Boxes::class, false ) ) {
			( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->setValue( null, false );
		}
		// Logs hold no names, emails or addresses (docs/AUDIT.md; the 1.6.0 audit's S9-3 and S13-2).
		self::assertSame( array(), LogCollector::personal(), 'A log line of the plugin\'s names a person.' );
	}

	/**
	 * On the multisite leg: remove every site but the first, with its tables. A test that makes real tables commits
	 * the test's transaction (DDL does), so a site it created would otherwise outlive it as a row with no tables,
	 * and the next walk over the network would read tables that are not there.
	 */
	private static function dropLeftoverSites(): void {
		global $wpdb;
		if ( ! is_multisite() ) {
			return;
		}
		$ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs} WHERE blog_id > 1" ); // phpcs:ignore
		foreach ( $ids as $id ) {
			$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->base_prefix . (int) $id . '_' ) . '%' ) ); // phpcs:ignore
			foreach ( $tables as $table ) {
				$wpdb->query( 'DROP TABLE IF EXISTS `' . $table . '`' ); // phpcs:ignore
			}
			$wpdb->delete( $wpdb->blogs, array( 'blog_id' => (int) $id ) ); // phpcs:ignore
			clean_blog_cache( (int) $id );
		}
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
		foreach ( $GLOBALS['wp_filter'] as $name => $hook ) {
			foreach ( $hook->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$owner = is_array( $callback['function'] ) ? $callback['function'][0] : null;
					if ( $owner instanceof \WC_Emails || $owner instanceof \WC_Email ) {
						remove_filter( $name, $callback['function'], $priority );
					}
				}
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
	 * A new user with this role, signed in (the 1.11.0 audit's ALL-L-2: eleven tests each wrote it).
	 *
	 * @param string $role The role.
	 * @return int The user's ID.
	 */
	protected function signedInAs( string $role ): int {
		$user = (int) self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user );
		return $user;
	}

	/**
	 * Dispatch a request as the server would, its headers added (ALL-L-2: written in five tests).
	 *
	 * @param \WP_REST_Request<array<string, mixed>> $request The request.
	 */
	protected static function dispatched( \WP_REST_Request $request ): \WP_REST_Response {
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( \WP_REST_Response::class, $response );
		return $response;
	}

	/**
	 * A form's summary notice in this markup, at its opening tag, or a failure where there is none. Its attributes are
	 * read, not matched as text: WordPress 7.2's `wp_get_admin_notice()` writes them through the HTML API, in another
	 * order than 7.1's (wp-includes/functions.php:9403, D-2400).
	 *
	 * @param string $html The markup.
	 */
	protected static function summary( string $html ): \WP_HTML_Tag_Processor {
		$tag = new \WP_HTML_Tag_Processor( $html );
		self::assertTrue( $tag->next_tag( array( 'class_name' => 'cbuild-form__summary' ) ), 'a form summary' );
		return $tag;
	}

	/**
	 * The arguments of the plugin's waiting actions with this hook.
	 *
	 * @param string $hook The action.
	 * @return list<array<mixed>>
	 */
	protected static function waiting( string $hook ): array {
		$actions = as_get_scheduled_actions(
			array(
				'hook'     => $hook,
				'group'    => self::queueGroup( $hook ),
				'status'   => \ActionScheduler_Store::STATUS_PENDING,
				'per_page' => -1,
				'orderby'  => 'action_id',
				'order'    => 'ASC',
			)
		);
		return array_values( array_map( static fn( \ActionScheduler_Action $action ): array => $action->get_args(), $actions ) );
	}

	/**
	 * WooCommerce's Action Scheduler tables are not among the core tables the suite reinstalls, so an action a test
	 * leaves behind would survive into the next run. Each of the plugin's groups is cleared, outside the transaction, so
	 * every test starts with an empty queue (Creative Search, reviews/M1.md): the upkeep jobs' group too, which was left
	 * (the 1.9.0 audit's ALL-H4-3, D-2437).
	 */
	protected static function clearQueues(): void {
		global $wpdb;
		if ( ! isset( $wpdb->actionscheduler_actions, $wpdb->actionscheduler_groups ) ) {
			return;
		}
		foreach ( QueueGroups::all() as $group ) {
			$wpdb->query( $wpdb->prepare( 'DELETE a FROM %i a INNER JOIN %i g ON g.group_id = a.group_id WHERE g.slug = %s', $wpdb->actionscheduler_actions, $wpdb->actionscheduler_groups, $group ) ); // phpcs:ignore
		}
	}

	/**
	 * Run the plugin's due actions as the queue's runner does, until none is due.
	 *
	 * @return int How many ran.
	 */
	protected static function work(): int {
		$ran = 0;
		do {
			$due = as_get_scheduled_actions(
				array(
					'group'        => Options::QUEUE_GROUP,
					'status'       => \ActionScheduler_Store::STATUS_PENDING,
					'date'         => as_get_datetime_object(),
					'date_compare' => '<=',
					'per_page'     => 50,
				),
				'ids'
			);
			foreach ( $due as $id ) {
				\ActionScheduler::runner()->process_action( (int) $id, 'tests' );
				++$ran;
			}
			self::assertLessThan( 200, $ran, 'the queue does not empty' );
		} while ( array() !== $due );
		return $ran;
	}

	/**
	 * Run the plugin's waiting actions, those due later too, as the queue's runner does once they are due.
	 *
	 * @return int How many ran.
	 */
	protected static function workAll(): int {
		$ran = 0;
		do {
			$waiting = as_get_scheduled_actions(
				array(
					'group'    => Options::QUEUE_GROUP,
					'status'   => \ActionScheduler_Store::STATUS_PENDING,
					'per_page' => 50,
				),
				'ids'
			);
			foreach ( $waiting as $id ) {
				\ActionScheduler::runner()->process_action( (int) $id, 'tests' );
				++$ran;
			}
			self::assertLessThan( 200, $ran, 'the queue does not empty' );
		} while ( array() !== $waiting );
		return $ran;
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

	/**
	 * Registers the REST routes this test reaches, once each, on its own server (#274, D-2603). The plugin adds its
	 * routes once a process, at the first `rest_api_init`, and WordPress takes the hooks back after each test, so a
	 * test registers what it asks for. A server not yet built is built here, which fires `rest_api_init` once; one the
	 * test already built is given the routes by firing it again.
	 *
	 * @param class-string<\CreativeBranding\SkateboardBuilder\Hookable> ...$hookables The routes' classes.
	 */
	protected function restRoutes( string ...$hookables ): \WP_REST_Server {
		foreach ( $hookables as $hookable ) {
			$this->service( $hookable )->register();
		}
		if ( null === ( $GLOBALS['wp_rest_server'] ?? null ) ) {
			return rest_get_server();
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, to build the routes.
		do_action( 'rest_api_init', rest_get_server() );
		return rest_get_server();
	}

	/**
	 * Whether the second site is ready, once it has been checked.
	 *
	 * @var bool|null
	 */
	private static ?bool $secondSite = null;

	/**
	 * Sets the network's upload limit on the multisite leg: its Max upload file size, in KB, with no check of the
	 * site's space left. WordPress holds `wp_max_upload_size()` to it there (`upload_size_limit_filter()`, 1,500 KB by
	 * default), and so the plugin holds a shopper's graphic to it (D-2485). A test of the shop's own sizes first gives
	 * the network room for the largest the setting takes, 50 MB, so it holds on a single site and a network alike
	 * (D-2487). A single site has no network: nothing is set. The test's rollback takes the options back.
	 *
	 * @param int $kilobytes The network's Max upload file size, in KB.
	 */
	protected static function networkTakes( int $kilobytes = UploadLimits::MEGABYTES_MAX * 1024 ): void {
		if ( ! is_multisite() ) {
			return;
		}
		update_site_option( 'fileupload_maxk', $kilobytes );
		update_site_option( 'upload_space_check_disabled', 1 );
	}

	/**
	 * Whether a second PHP process can run against a real site: the tests that need one (the lock, uninstall without
	 * WooCommerce, boot without WooCommerce) spawn WP-CLI on the integration site, whose tables (`wp_`) are not this
	 * suite's (`wptests_`, set by tools/integration.sh; D-031). False only where there is no `wp` on the path. On a
	 * matrix leg's empty database server the site is installed first, so the race runs on that server too.
	 */
	protected static function hasWpCli(): bool {
		if ( null !== self::$secondSite ) {
			return self::$secondSite;
		}
		$found = shell_exec( 'command -v wp 2>/dev/null' ); // phpcs:ignore
		if ( ! is_string( $found ) || '' === trim( $found ) ) {
			// In wp-env and in CI there is always a `wp`: a missing one there means these tests would be skipped
			// without anyone seeing, so it is an error. Only a bare PHPUnit run outside wp-env may skip them.
			if ( false !== getenv( 'CI' ) || is_dir( '/var/www/html/wp-content' ) ) {
				throw new \RuntimeException( 'WP-CLI is not on the path, so the tests that need a second process cannot run.' );
			}
			self::$secondSite = false;
			return false;
		}
		self::readySecondSite();
		self::$secondSite = true;
		return true;
	}

	/**
	 * Bring the second site to a shop's settled state: installed, with WooCommerce and the plugin active.
	 */
	protected static function readySecondSite(): void {
		if ( 0 !== self::wp( 'core', 'is-installed' )['code'] ) {
			// The integration site's own address: tools/integration.sh passes its port in (8899 unless a lane sets it).
			$port    = getenv( 'CBUILD_TESTS_PORT' );
			$install = self::wp( 'core', 'install', '--url=http://localhost:' . ( is_string( $port ) && '' !== $port ? $port : '8899' ), '--title=Tests', '--admin_user=admin', '--admin_password=password', '--admin_email=shopper+1@example.com', '--skip-email' );
			if ( 0 !== $install['code'] ) {
				throw new \RuntimeException( 'The second site could not be installed: ' . $install['err'] );
			}
		}
		$active = self::wp( 'plugin', 'activate', 'woocommerce', 'creative-skateboard-builder' );
		if ( 0 !== $active['code'] ) {
			throw new \RuntimeException( 'The second site could not activate the plugins: ' . $active['err'] );
		}
		// WooCommerce's first install on a site arms a redirect to its setup wizard for 30 seconds. Armed, it sends the
		// next WP-CLI command that loads wp-admin (every `wp plugin` command) to the wizard, which exits 0 before the
		// command runs: on a matrix leg's empty server a deactivate left the plugin active (#249, D-2090). A shop's
		// redirect is spent the first time it opens wp-admin; the test's is spent here.
		$spent = self::wp( 'transient', 'delete', '_wc_activation_redirect' );
		if ( 0 !== $spent['code'] ) {
			throw new \RuntimeException( 'The second site kept WooCommerce\'s redirect to its wizard: ' . $spent['err'] );
		}
	}

	/**
	 * The table prefix of a throwaway site WP-CLI runs on in place of the second site, while onFreshSite() runs.
	 *
	 * @var string|null
	 */
	private static ?string $thirdSite = null;

	/**
	 * Run WP-CLI on an empty site of its own (tables under `$prefix`, in the second site's database), as a matrix
	 * leg's empty database server is, and drop its tables after.
	 *
	 * @param string   $prefix Table prefix, not the second site's or this suite's.
	 * @param callable $run    What to run there: every wp(), wpEval() and readySecondSite() call in it goes to that site.
	 */
	protected static function onFreshSite( string $prefix, callable $run ): void {
		self::$thirdSite = $prefix;
		try {
			self::dropSite();
			$run();
		} finally {
			self::dropSite();
			self::$thirdSite = null;
		}
	}

	/**
	 * Drop every table of the site WP-CLI runs on, when it is installed.
	 */
	private static function dropSite(): void {
		if ( null === self::$thirdSite ) {
			throw new \LogicException( 'Only a throwaway site is dropped, never the second site.' );
		}
		if ( 0 === self::wp( 'core', 'is-installed' )['code'] ) {
			self::wp( 'db', 'clean', '--yes' );
		}
	}

	/**
	 * Start a `wp` command without waiting for it.
	 *
	 * @param string[] $args Arguments after `wp`.
	 * @return array{0: resource, 1: array<int, resource>} The process and its pipes.
	 */
	protected static function startWp( array $args ): array {
		$command = 'wp ' . implode( ' ', array_map( 'escapeshellarg', $args ) );
		$pipes   = array();
		// The child reads wp-config.php's own prefix and is a single site, whatever this suite runs as.
		$env = getenv();
		unset( $env['WORDPRESS_TABLE_PREFIX'], $env['WP_MULTISITE'] );
		if ( null !== self::$thirdSite ) {
			$env['WORDPRESS_TABLE_PREFIX'] = self::$thirdSite;
		}
		$process = proc_open( $command, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, null, $env ); // phpcs:ignore
		if ( ! is_resource( $process ) ) {
			throw new \RuntimeException( 'Could not start ' . $command );
		}
		return array( $process, $pipes );
	}

	/**
	 * Wait for a started `wp` command.
	 *
	 * @param array{0: resource, 1: array<int, resource>} $started From startWp().
	 * @return array{code: int, out: string, err: string}
	 */
	protected static function finishWp( array $started ): array {
		[ $process, $pipes ] = $started;
		$out                 = (string) stream_get_contents( $pipes[1] );
		$err                 = (string) stream_get_contents( $pipes[2] );
		fclose( $pipes[1] );
		fclose( $pipes[2] );
		return array(
			'code' => proc_close( $process ),
			'out'  => trim( $out ),
			'err'  => trim( $err ),
		);
	}

	/**
	 * Run a `wp` command and wait.
	 *
	 * @param string ...$args Arguments after `wp`.
	 * @return array{code: int, out: string, err: string}
	 */
	protected static function wp( string ...$args ): array {
		return self::finishWp( self::startWp( $args ) );
	}

	/**
	 * Run PHP in a fresh WordPress process on the integration site, with the plugin loaded as an active plugin.
	 *
	 * @param string   $code  PHP, without the opening tag.
	 * @param string[] $flags Extra `wp` flags, such as --skip-plugins=woocommerce.
	 * @return array{code: int, out: string, err: string}
	 */
	protected static function wpEval( string $code, array $flags = array() ): array {
		$file = tempnam( sys_get_temp_dir(), 'cbuild-eval-' );
		file_put_contents( $file, "<?php\n" . $code ); // phpcs:ignore
		try {
			return self::wp( ...array_merge( array( 'eval-file', $file ), $flags ) );
		} finally {
			unlink( $file ); // phpcs:ignore
		}
	}

	/**
	 * Pending actions of one hook in the group the queue files it under.
	 *
	 * @param string $hook Hook.
	 * @return int[]
	 */
	protected static function pendingJobs( string $hook ): array {
		return array_map(
			'intval',
			as_get_scheduled_actions(
				array(
					'hook'     => $hook,
					'group'    => self::queueGroup( $hook ),
					'status'   => \ActionScheduler_Store::STATUS_PENDING,
					'per_page' => 50,
				),
				'ids'
			)
		);
	}

	/**
	 * The group `ActionSchedulerQueue` files a hook under: the print file's jobs in theirs, the upkeep's in its own,
	 * every other in the plugin's. The helpers that ask for one hook read it from here, where each wrote the plugin's
	 * group and could not see an upkeep job (the 1.11.0 release audit's ALL-K2-1, ALL-K2-30);
	 * `QueueGroupHelperTest` holds it to the queue's own. `work()` and `workAll()` run the plugin's group alone, as a
	 * test that runs the upkeep or a print file asks for that job by its hook.
	 *
	 * @param string $hook The action.
	 */
	protected static function queueGroup( string $hook ): string {
		if ( in_array( $hook, array( GraphicLineKeys::JOB, GraphicLineKeys::OWED ), true ) ) {
			return GraphicLineKeys::PRINT_GROUP;
		}
		return in_array( $hook, Upkeep::jobs(), true ) ? Upkeep::GROUP : Options::QUEUE_GROUP;
	}
}
