<?php
/**
 * WooCommerce > Builder > Overview, its links, and WooCommerce Home's task.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskList;
use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskLists;
use CreativeBranding\SkateboardBuilder\Admin\BuilderRequest;
use CreativeBranding\SkateboardBuilder\Admin\Check\LastRun;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\Overview\HealthRows;
use CreativeBranding\SkateboardBuilder\Admin\Overview\HomeTask;
use CreativeBranding\SkateboardBuilder\Admin\Overview\Links;
use CreativeBranding\SkateboardBuilder\Admin\Overview\ListViews;
use CreativeBranding\SkateboardBuilder\Admin\Overview\SetupTask;
use CreativeBranding\SkateboardBuilder\Admin\OverviewScreen;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Admin\SiteTime;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Health\SiteHealth;
use CreativeBranding\SkateboardBuilder\Port\ApprovalMarks;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Scope;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\SetupKeys;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use CreativeBranding\SkateboardBuilder\Support\ToApproveKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\SendsSettings;
use CreativeBranding\SkateboardBuilder\Wiring\Hookables;
use DomainException;
use WC_Product_Simple;
use WP_REST_Request;

/**
 * #391 (D-4065, D-4066, D-4070, D-4072 to D-4075).
 */
final class OverviewScreenTest extends IntegrationTestCase {

	use SendsSettings;

	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
	}

	public function tear_down(): void {
		unset( $_GET['tab'], $_GET['table'], $_GET[ ToApproveKeys::PARAM ], $_GET[ Links::DECKS ], $_POST['cbuild_action'], $_POST['_wpnonce'], $_REQUEST['_wpnonce'] );
		$GLOBALS['current_screen'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The screen a test set, put back.
		parent::tear_down();
	}

	private function screen(): OverviewScreen {
		return $this->service( OverviewScreen::class );
	}

	private static function drawn( OverviewScreen $screen ): string {
		ob_start();
		$screen->render();
		return (string) ob_get_clean();
	}

	/**
	 * The screen the address asks for, as the page's hooks choose it.
	 */
	private function asked(): object {
		$request = new BuilderRequest(
			fn(): SpecTablesScreen => $this->service( SpecTablesScreen::class ),
			fn(): ImportScreen => $this->service( ImportScreen::class ),
			fn(): CheckScreen => $this->service( CheckScreen::class ),
			fn(): OverviewScreen => $this->screen()
		);
		return $request->screen();
	}

	/**
	 * Post the setup list's form, and answer where it leads.
	 *
	 * @param string $action `hide` or `show`.
	 */
	private function posted( string $action ): ?string {
		$_POST['cbuild_action'] = $action;
		$_POST['_wpnonce']      = wp_create_nonce( OverviewScreen::NONCE );
		$_REQUEST['_wpnonce']   = $_POST['_wpnonce'];
		return $this->screen()->handle();
	}

	public function test_the_page_opens_on_the_overview_and_an_address_kept_for_a_chart_still_opens_it(): void {
		self::assertInstanceOf( OverviewScreen::class, $this->asked() );
		$_GET['tab'] = 'tables';
		self::assertInstanceOf( SpecTablesScreen::class, $this->asked() );
		unset( $_GET['tab'] );
		$_GET['table'] = '7';
		self::assertInstanceOf( SpecTablesScreen::class, $this->asked(), 'admin.php?page=cbuild&table=7, as 1.13.0 wrote it' );
		$_GET['tab'] = 'check';
		self::assertInstanceOf( CheckScreen::class, $this->asked() );
		$old = new BuilderRequest(
			fn(): SpecTablesScreen => $this->service( SpecTablesScreen::class ),
			fn(): ImportScreen => $this->service( ImportScreen::class ),
			fn(): CheckScreen => $this->service( CheckScreen::class )
		);
		unset( $_GET['tab'], $_GET['table'] );
		self::assertInstanceOf( SpecTablesScreen::class, $old->screen(), 'hooks 1.13.0\'s container built open on Spec tables' );
	}

	public function test_with_no_kit_the_setup_list_has_every_step_left_and_the_tiles_count_nothing(): void {
		$page = self::drawn( $this->screen() );
		self::assertMatchesRegularExpression( '#<a\s+class="cbuild-tabs__tab"\s+href="[^"]*admin\.php\?page=cbuild"\s+aria-current="page"\s*>Overview</a>#', $page );
		self::assertStringContainsString( '<h2 id="cbuild-overview-setup">Set up the builder</h2>', $page );
		self::assertStringContainsString( '0 of 6 steps done', $page );
		self::assertSame( 6, substr_count( $page, '<span class="screen-reader-text">Not done yet</span>' ) );
		self::assertStringContainsString( '<a href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '">Add a product</a>', $page );
		// The 1.14.0 diff audit's A-12: a count with nothing to say has no number, and no kit is its own line.
		$tiles = array(
			'graphics' => '<span class="cbuild-overview__figure">0</span> orders wait for your review',
			'check'    => 'Not run yet',
			'kits'     => 'No kit yet',
			'decks'    => '<span class="cbuild-overview__figure">0</span> decks take a shopper&#039;s own graphic',
		);
		foreach ( $tiles as $tile => $line ) {
			self::assertMatchesRegularExpression( '#data-tile="' . $tile . '">\s*<h2>[^<]+</h2>\s*<p class="cbuild-overview__line">' . preg_quote( $line, '#' ) . '</p>\s*<a #', $page, $tile );
		}
		self::assertStringNotContainsString( 'Each follows the shop', $page, 'no kit follows anything' );
		self::assertStringContainsString( 'No graphic is waiting.', $page );
		self::assertStringContainsString( 'href="' . esc_url( Links::ordersUrl() ) . '"', $page );
		self::assertStringContainsString( 'href="' . esc_url( Links::decksUrl() ) . '"', $page );
		self::assertStringNotContainsString( '<script', $page, 'server markup alone' );
		self::assertFalse( $this->service( SetupState::class )->done() );
	}

	/**
	 * The 1.14.0 audit's TPHP-1 (D-4154): each tile's figure and line drawn from the shop's state, past nothing, so a tile
	 * that read another figure, or said a line in the singular for two, fails.
	 */
	public function test_each_tile_counts_the_shops_state_with_its_line(): void {
		$deck = DeckOrder::deck();
		foreach ( array( 1, 2 ) as $n ) {
			DeckOrder::waiting( $deck, 'shopper+' . $n . '@example.com', str_repeat( (string) $n, 32 ), $this->service( ApprovalMarks::class ) );
		}
		foreach ( array( $deck->get_id(), self::factory()->post->create( array( 'post_type' => 'product' ) ), self::factory()->post->create( array( 'post_type' => 'product' ) ) ) as $taking ) {
			wp_set_object_terms( $taking, 'simple', 'product_type' );
			update_post_meta( $taking, GraphicKeys::DECK, TakesGraphic::YES );
		}
		$document = ShopSwitches::set( ShopSwitches::owned( ShopSwitches::read( null )->fresh() ), 'guide', false );
		KitFactory::kit( 'Its own', array( Options::META_KIT_SETTINGS => $document ) );
		// Its settings follow the shop's: a kit with none stored reads `KitSettings`' defaults, which differ (D-4118).
		KitFactory::kit( 'The shop\'s', array( Options::META_KIT_SETTINGS => ShopSwitches::read( null )->fresh() ) );
		$ran = new \DateTimeImmutable( '2026-12-19 15:00:00', new \DateTimeZone( 'UTC' ) );
		( new LastRun( $this->service( CheckRuns::class ) ) )->keep(
			$ran,
			array(
				new CheckFinding( CatalogueCheck::SLOT_EMPTY, 0, 1, 'deck' ),
				new CheckFinding( CatalogueCheck::SLOT_EMPTY, 0, 1, 'wheels' ),
				new CheckFinding( CatalogueCheck::SLOT_EMPTY, 0, 1, 'trucks' ),
				new CheckFinding( CatalogueCheck::LOOK_SHARED, 3 ),
			)
		);

		$page  = self::drawn( $this->screen() );
		// The number inside its sentence (the 1.14.0 diff audit's A-12), and each link named for its list (ROT-A-203).
		$tiles = array(
			'graphics' => array( '2', ' orders wait for your review', '', 'Review them' ),
			'check'    => array( '3', ' things to fix', '<p class="cbuild-overview__note">Run on ' . SiteTime::said( $ran )[0] . '</p>', 'Open it' ),
			'kits'     => array( '2', ' kits', '<p class="cbuild-overview__note">1 sets its own features</p>', 'List the kits' ),
			'decks'    => array( '3', ' decks take a shopper&#039;s own graphic', '', 'List the decks' ),
		);
		foreach ( $tiles as $tile => [ $figure, $line, $note, $link ] ) {
			self::assertMatchesRegularExpression( '#data-tile="' . $tile . '">\s*<h2>[^<]+</h2>\s*<p class="cbuild-overview__line"><span class="cbuild-overview__figure">' . $figure . '</span>' . preg_quote( $line, '#' ) . '</p>\s*' . preg_quote( $note, '#' ) . '\s*<a class="cbuild-overview__link" href="[^"]+">' . $link . '</a>#', $page, $tile );
		}
		self::assertStringContainsString( '>Open it<', $page, 'a check that has run is opened, not run' );
		self::assertStringNotContainsString( 'Not run yet', $page );

		self::assertMatchesRegularExpression( '#data-step="check">\s*<span>\s*<span[^>]*>[^<]*</span>\s*Run the Catalogue check\s*<span class="screen-reader-text">Done</span>\s*</span>#', $page, 'a fresh run ticks the step, with no line on why' );

		$this->service( CheckRuns::class )->changed();
		self::assertStringContainsString( '<p class="cbuild-overview__note">From a run the shop has changed since</p>', self::drawn( $this->screen() ) );
	}

	/**
	 * #433: a run older than the shop's last change leaves the setup step to do, and its row says the check ran and why
	 * it is asked again, as the tile does, where "Run the Catalogue check" read as a check never run. Drawn once: the
	 * setup's facts are read once a request (`SetupState`).
	 */
	public function test_a_check_run_before_the_shop_changed_is_asked_for_again_with_why(): void {
		KitFactory::kit( 'Stale kit' );
		( new LastRun( $this->service( CheckRuns::class ) ) )->keep( new \DateTimeImmutable( '2026-12-19 15:00:00', new \DateTimeZone( 'UTC' ) ), array() );
		$this->service( CheckRuns::class )->changed();
		$stale = self::drawn( $this->screen() );
		self::assertStringContainsString( '<p class="cbuild-overview__note">From a run the shop has changed since</p>', $stale );
		self::assertMatchesRegularExpression( '#data-step="check">\s*<span>\s*<span[^>]*>[^<]*</span>\s*Run the Catalogue check again\s*<span class="screen-reader-text">Not done yet</span>\s*<span class="cbuild-overview__why">The shop has changed since its last run\.</span>\s*</span>\s*<a href="[^"]+">Open the check</a>#', $stale );
	}

	public function test_each_step_is_ticked_from_the_shops_state(): void {
		$kit  = KitFactory::kit( 'Ticked kit' );
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Deck to print' );
		$deck->set_status( 'draft' );
		$deck->update_meta_data( GraphicKeys::DECK, TakesGraphic::YES );
		$deck->save();
		$facts = $this->facts();
		self::assertTrue( $facts->kit, 'a kit, ' . $kit->get_id() );
		self::assertTrue( $facts->decks, 'a deck that takes a graphic, in any status but the bin' );
		self::assertFalse( $facts->lead, 'no settings saved' );
		self::assertFalse( $facts->checked );
		self::assertSame( 1, $this->service( ShopStanding::class )->decks() );
		$deck->delete();
		self::assertSame( 0, $this->service( ShopStanding::class )->decks(), 'binned' );
		update_option( Options::SETTINGS, array( 'graphic_lead_days' => 10 ) );
		self::assertTrue( $this->service( ShopStanding::class )->lead() );
	}

	/**
	 * The 1.14.0 audit's TPHP-9: whether a kit is shown and offers the shopper's graphic, and what the check's last run
	 * found and whether it is fresh, each read from the shop through its own port.
	 */
	public function test_the_kit_shown_the_graphic_offered_and_the_runs_findings_are_the_shops(): void {
		$kit = KitFactory::kit( 'Draft kit', array( Options::META_KIT_SETTINGS => ShopSwitches::set( ShopSwitches::owned( ShopSwitches::read( null )->fresh() ), GraphicSwitch::KEY, true ) ) );
		$kit->set_status( 'draft' );
		$kit->save();
		$facts = $this->facts();
		self::assertSame( array( true, false, false, false, false, false ), array( $facts->kit, $facts->shown, $facts->offered, $facts->checked, $facts->emptySlot, $facts->fresh ), 'a draft kit, no run' );

		$kit->set_status( 'publish' );
		$kit->save();
		( new LastRun( $this->service( CheckRuns::class ) ) )->keep( new \DateTimeImmutable( '2026-12-19 15:00:00', new \DateTimeZone( 'UTC' ) ), array( new CheckFinding( CatalogueCheck::SLOT_EMPTY, 0, $kit->get_id(), 'deck' ) ) );
		$facts = $this->facts();
		self::assertSame( array( true, true, true, true, true ), array( $facts->shown, $facts->offered, $facts->checked, $facts->emptySlot, $facts->fresh ), 'published, a run kept with an empty slot' );

		$this->service( CheckRuns::class )->changed();
		self::assertFalse( $this->facts()->fresh, 'the shop changed since' );
	}

	/**
	 * The setup's facts as a request reads them first.
	 */
	private function facts(): \CreativeBranding\SkateboardBuilder\Domain\Setup\SetupFacts {
		return ( new SetupState( $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicDecks::class ), $this->service( CheckRuns::class ), $this->service( ShopStanding::class ) ) )->facts();
	}

	public function test_the_shop_hides_the_list_for_the_site_and_shows_it_again(): void {
		self::assertSame( OverviewScreen::url(), $this->posted( 'hide' ) );
		self::assertSame( '1', get_option( SetupKeys::HIDDEN ) );
		$page = self::drawn( $this->screen() );
		self::assertStringNotContainsString( 'Set up the builder', $page );
		self::assertStringContainsString( 'Show the setup list', $page );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		self::assertStringContainsString( 'Show the setup list', self::drawn( $this->screen() ), 'hidden for the site, not the user' );
		self::assertSame( OverviewScreen::url(), $this->posted( 'show' ) );
		self::assertFalse( get_option( SetupKeys::HIDDEN ) );
		self::assertStringContainsString( 'Set up the builder', self::drawn( $this->screen() ) );
		self::assertContains( SetupKeys::HIDDEN, Options::names(), 'uninstall deletes it' );
	}

	public function test_a_customer_or_a_stale_nonce_changes_nothing(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
		self::assertNull( $this->posted( 'hide' ) );
		self::assertFalse( get_option( SetupKeys::HIDDEN ) );
		self::assertSame( '', self::drawn( $this->screen() ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$_POST['cbuild_action'] = 'hide';
		$_POST['_wpnonce']      = 'stale';
		$_REQUEST['_wpnonce']   = 'stale';
		add_filter( 'wp_die_handler', static fn(): callable => static function (): never {
			throw new DomainException( 'refused' );
		} );
		try {
			$this->screen()->handle();
			self::fail( 'a stale nonce is refused' );
		} catch ( DomainException $refused ) {
			self::assertSame( 'refused', $refused->getMessage() );
		}
		self::assertFalse( get_option( SetupKeys::HIDDEN ) );
	}

	public function test_the_plugins_site_health_results_are_listed_the_ones_that_need_the_shop_first(): void {
		$this->service( SiteHealth::class )->register();
		$rows = HealthRows::of();
		self::assertNotSame( array(), $rows );
		$order = array_map( static fn( array $row ): int => array_search( $row['status'], array( 'critical', 'recommended', 'good' ), true ), $rows );
		$sorted = $order;
		sort( $sorted );
		self::assertSame( $sorted, $order );
		self::assertContainsOnly( 'string', array_column( $rows, 'label' ) );
	}

	/**
	 * The 1.14.0 audit's TPHP-2: only the plugin's own tests are listed, each said in words, and its tests over REST,
	 * which Site Health runs from the browser, are not run as the Overview loads.
	 */
	public function test_only_the_plugins_direct_tests_are_listed_each_said_in_words(): void {
		$this->service( SiteHealth::class )->register();
		$rest  = 0;
		$probe = static function ( mixed $tests ) use ( &$rest ): mixed {
			if ( is_array( $tests ) ) {
				$tests['direct']['other_probe']  = array(
					'label' => 'Another plugin',
					'test'  => static fn(): array => array(
						'status' => 'critical',
						'label'  => 'Another plugin\'s result',
					),
				);
				$tests['direct']['cbuild_probe'] = array(
					'label' => 'Probe',
					'test'  => static fn(): array => array(
						'status' => 'critical',
						'label'  => 'The <em>probe</em> failed',
					),
				);
				$tests['async']['cbuild_rest']   = array(
					'label' => 'Over REST',
					'test'  => 'cbuild_rest_probe',
				);
			}
			return $tests;
		};
		add_filter( 'site_status_tests', $probe );
		add_action( 'cbuild_rest_probe', static function () use ( &$rest ): void {
			++$rest;
		} );
		try {
			$rows = HealthRows::of();
		} finally {
			remove_filter( 'site_status_tests', $probe );
			remove_all_actions( 'cbuild_rest_probe' );
		}
		self::assertSame(
			array(
				'status' => 'critical',
				'said'   => 'Critical',
				'label'  => 'The probe failed',
			),
			$rows[0]
		);
		self::assertNotContains( 'Another plugin\'s result', array_column( $rows, 'label' ) );
		self::assertSame( 0, $rest, 'a test over REST is not run' );
		$words = array(
			'critical'    => 'Critical',
			'recommended' => 'Should be improved',
			'good'        => 'Good',
		);
		foreach ( $rows as $row ) {
			self::assertSame( $words[ $row['status'] ], $row['said'], $row['label'] );
		}
	}

	/**
	 * The 1.14.0 audit's A-1 (D-4144): the Site Health section, its results and its link, for who may view Site Health
	 * alone (`view_site_health_checks`, wp-includes/capabilities.php:1356 in WordPress 7.2), and no test run for anyone
	 * else.
	 */
	public function test_the_site_health_section_is_for_who_may_view_site_health_alone(): void {
		$runs  = 0;
		$probe = static function ( mixed $tests ) use ( &$runs ): mixed {
			if ( is_array( $tests ) ) {
				$tests['direct']['cbuild_probe'] = array(
					'label' => 'Probe',
					'test'  => static function () use ( &$runs ): array {
						++$runs;
						return array(
							'label'  => 'Probe',
							'status' => 'good',
						);
					},
				);
			}
			return $tests;
		};
		add_filter( 'site_status_tests', $probe );
		try {
			$page = self::drawn( $this->screen() );
			self::assertStringNotContainsString( 'cbuild-overview-health', $page, 'a shop manager' );
			self::assertStringNotContainsString( 'site-health.php', $page );
			self::assertSame( 0, $runs, 'no test run' );

			$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
			if ( is_multisite() ) {
				grant_super_admin( $admin );
			}
			wp_set_current_user( $admin );
			$page = self::drawn( $this->screen() );
			self::assertStringContainsString( '<h2 id="cbuild-overview-health">Site Health</h2>', $page );
			self::assertStringContainsString( 'href="' . esc_url( admin_url( 'site-health.php' ) ) . '"', $page );
			self::assertSame( 1, $runs, 'its tests run once' );
		} finally {
			remove_filter( 'site_status_tests', $probe );
		}
	}

	// The list is told by its query's post type, which `edit.php` passes to `wp()`, and not by WordPress's `$typenow`
	// global, which this test leaves unset (the rotation read's ROT-A-102).
	public function test_the_products_list_keeps_to_the_decks_that_take_a_graphic_where_asked(): void {
		set_current_screen( 'edit-product' );
		$links   = $this->service( ListViews::class );
		$vars    = array( 'post_type' => 'product' );
		self::assertSame( $vars, $links->request( $vars ), 'not asked' );
		$_GET[ Links::DECKS ] = '1';
		$vars['meta_query']   = array( array( 'key' => '_other' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A test's own query.
		$held                 = $links->request( $vars );
		self::assertSame(
			array(
				array( 'key' => '_other' ),
				array(
					'key'   => GraphicKeys::DECK,
					'value' => TakesGraphic::YES,
				),
			),
			$held['meta_query'] ?? null,
			'another plugin\'s kept beside it'
		);
		$page = array( 'post_type' => 'page' ) + $vars;
		self::assertSame( $page, $links->request( $page ), 'another list is left alone' );
		// The Orders list with HPOS off: held to the flag, and to the statuses the tile counts unless one was asked.
		self::assertSame( array( 'post_type' => 'shop_order' ), $links->request( array( 'post_type' => 'shop_order' ) ), 'not asked' );
		$_GET[ ToApproveKeys::PARAM ] = '1';
		$held                         = $links->request(
			array(
				'post_type'   => 'shop_order',
				'post_status' => 'all',
			)
		);
		self::assertSame( array( array( 'key' => ToApproveKeys::META, 'value' => '1' ) ), $held['meta_query'] ?? null ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One pair.
		self::assertNotContains( 'wc-pending', $held['post_status'] ?? array() );
		self::assertContains( 'wc-processing', $held['post_status'] ?? array() );
		$asked = array(
			'post_type'   => 'shop_order',
			'post_status' => 'wc-on-hold',
		);
		self::assertSame( 'wc-on-hold', $links->request( $asked )['post_status'] ?? null, 'a status asked for is kept' );
	}

	public function test_the_products_list_names_its_view_of_the_decks_that_take_a_graphic_current_where_asked(): void {
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Deck that takes a graphic' );
		$deck->update_meta_data( GraphicKeys::DECK, TakesGraphic::YES );
		$deck->save();
		$this->service( ListViews::class )->register();
		$all   = '<a href="edit.php?post_type=product" class="current" aria-current="page">All <span class="count">(2)</span></a>';
		$views = apply_filters( 'views_edit-product', array( 'all' => $all ) );
		self::assertIsArray( $views );
		self::assertSame( $all, $views['all'] ?? null, 'not asked: All stays current' );
		self::assertSame( '<a href="' . esc_url( Links::decksUrl() ) . '">Decks that take a graphic <span class="count">(1)</span></a>', $views[ Links::DECKS ] ?? null );

		$_GET[ Links::DECKS ] = '1';
		$views                = apply_filters( 'views_edit-product', array( 'all' => $all ) );
		self::assertIsArray( $views );
		self::assertSame( '<a href="edit.php?post_type=product">All <span class="count">(2)</span></a>', $views['all'] ?? null );
		self::assertSame( '<a href="' . esc_url( Links::decksUrl() ) . '" class="current" aria-current="page">Decks that take a graphic <span class="count">(1)</span></a>', $views[ Links::DECKS ] ?? null, 'the filter named, and current' );
	}

	public function test_woocommerce_homes_task_is_added_once_opens_the_overview_and_is_done_as_the_list_is(): void {
		if ( null === TaskLists::get_list( 'extended' ) ) {
			TaskLists::init();
		}
		$list = TaskLists::get_list( 'extended' );
		self::assertInstanceOf( TaskList::class, $list, 'TaskLists.php:140 in WooCommerce 11.4.0' );
		$links = $this->service( HomeTask::class );
		$links->task();
		$links->task();
		$task = TaskLists::get_task( SetupTask::ID );
		self::assertInstanceOf( SetupTask::class, $task );
		self::assertSame( 1, count( array_filter( $list->tasks, static fn( object $one ): bool => $one instanceof SetupTask ) ), 'once' );
		self::assertSame( 'Set up the skateboard builder', $task->get_title() );
		self::assertSame( OverviewScreen::url(), $task->get_action_url() );
		self::assertFalse( $task->is_complete(), 'as the Overview\'s list' );
		self::assertSame( $this->service( SetupState::class )->done(), $task->is_complete() );

		// The list the shop hid: nothing is added, and nothing fails.
		$list->tasks = array_values( array_filter( $list->tasks, static fn( object $one ): bool => ! $one instanceof SetupTask ) );
		update_option( TaskList::HIDDEN_OPTION, array( 'extended' ) );
		$links->task();
		self::assertNull( TaskLists::get_task( SetupTask::ID ) );
	}

	public function test_on_a_rest_request_the_tasks_route_that_woocommerce_home_reads_lists_the_builders_task(): void {
		self::extended();
		// A REST request builds the page's hooks at `rest_api_init` (Plugin.php:175), once `init` has run, as here.
		self::assertGreaterThan( 0, did_action( 'init' ) );
		$this->service( HomeTask::class )->register();
		$answer = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wc-admin/onboarding/tasks' ) );
		self::assertSame( 200, $answer->get_status() );
		$ids = array();
		foreach ( (array) $answer->get_data() as $one ) {
			if ( is_array( $one ) && 'extended' === ( $one['id'] ?? null ) ) {
				$ids = array_column( (array) ( $one['tasks'] ?? array() ), 'id' );
			}
		}
		self::assertContains( SetupTask::ID, $ids, 'WooCommerce Home\'s "Things to do next", over REST' );
	}

	/**
	 * The 1.14.0 audit's A-6 and A-2 (D-4142): on a REST request the builder's admin hookables add none of the lists'
	 * filters, which only wp-admin's lists read, and add the Home task only for the tasks route WooCommerce Home reads,
	 * not on every other REST request.
	 */
	public function test_on_a_rest_request_only_the_tasks_route_gains_the_task_and_no_list_filter_is_added(): void {
		self::extended();
		foreach ( Hookables::of() as $class => $scopes ) {
			if ( in_array( Scope::Rest, $scopes, true ) && str_starts_with( $class, 'CreativeBranding\\SkateboardBuilder\\Admin\\' ) ) {
				$this->service( $class )->register();
			}
		}
		foreach ( array( 'views_edit-product', 'views_edit-shop_order', 'request', 'woocommerce_shop_order_list_table_prepare_items_query_args' ) as $hook ) {
			self::assertSame( array(), self::ours( $hook ), $hook );
		}
		rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/types' ) );
		self::assertNull( TaskLists::get_task( SetupTask::ID ), 'another route' );
		$answer = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wc-admin/onboarding/tasks' ) );
		self::assertSame( 200, $answer->get_status() );
		self::assertNotNull( TaskLists::get_task( SetupTask::ID ), 'the tasks route WooCommerce Home reads (D-4111)' );
	}

	/**
	 * The plugin's own callbacks on a hook, by their class.
	 *
	 * @param string $hook The hook.
	 * @return list<string>
	 */
	private static function ours( string $hook ): array {
		global $wp_filter;
		$found = array();
		$added = $wp_filter[ $hook ] ?? null;
		foreach ( $added instanceof \WP_Hook ? $added->callbacks : array() as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'] ?? null;
				$owner    = is_array( $function ) && is_object( $function[0] ?? null ) ? get_class( $function[0] ) : '';
				if ( str_starts_with( $owner, 'CreativeBranding\\' ) ) {
					$found[] = $owner;
				}
			}
		}
		return $found;
	}

	public function test_the_settings_card_lists_only_how_each_kit_differs_from_the_shops_defaults(): void {
		$document = ShopSwitches::owned( ShopSwitches::read( null )->fresh() );
		$document = ShopSwitches::set( $document, 'guide', false );
		$own      = KitFactory::kit( 'Kit & its own', array( Options::META_KIT_SETTINGS => $document ) );
		KitFactory::kit( 'Same as the shop', array( Options::META_KIT_SETTINGS => ShopSwitches::owned( ShopSwitches::read( null )->fresh() ) ) );
		// The 1.14.0 audit's SRV-3 (D-4163): a kit never set up, its own settings stored but no slots, is left out of
		// both lists, the Overview's and the settings' 1.13.0 one, as SetUpKits reads them.
		$never = KitFactory::kit( 'Never set up', array( Options::META_KIT_SETTINGS => $document ) );
		delete_post_meta( $never->get_id(), Options::META_KIT_SLOTS );
		$differs = $this->service( ShopStanding::class )->differing();
		self::assertSame( array( $own->get_id() ), array_keys( $differs ), 'a kit that sets each feature at the shop\'s value differs in nothing' );
		$overriding = array_keys( $this->service( ShopDefaults::class )->overriding() );
		self::assertContains( $own->get_id(), $overriding );
		self::assertNotContains( $never->get_id(), $overriding, 'the settings\' 1.13.0 list leaves out a kit never set up too' );
		self::assertSame( array( 'guide' => false ), $differs[ $own->get_id() ]['differs'] );

		$page = $this->service( SettingsPage::class );
		self::assertInstanceOf( SettingsPage::class, $page );
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();
		self::assertStringContainsString( '<details class="cbuild-kits-own card">', $html );
		self::assertStringContainsString( '1 kit differs from the shop&#039;s defaults', $html );
		$link = '<a href="' . esc_url( get_edit_post_link( $own->get_id(), 'raw' ) . '#cbuild-kit-settings-guide' ) . '">Kit &amp; its own</a>';
		self::assertMatchesRegularExpression( '#' . preg_quote( $link, '#' ) . '</th>\s*<td>Help me choose: Off</td>#', $html );
	}

	/**
	 * WooCommerce Home's "Things to do next" list, without the builder's task.
	 */
	private static function extended(): void {
		if ( null === TaskLists::get_list( 'extended' ) ) {
			TaskLists::init();
		}
		$list = TaskLists::get_list( 'extended' );
		self::assertInstanceOf( TaskList::class, $list );
		$list->tasks = array_values( array_filter( $list->tasks, static fn( object $one ): bool => ! $one instanceof SetupTask ) );
	}
}
