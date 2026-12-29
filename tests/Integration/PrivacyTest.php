<?php
/**
 * Saved builds in WordPress's privacy tools, a deleted account, and a network's deletions.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Install\Activator;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Install\Uninstaller;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Privacy\ExportTime;
use CreativeBranding\SkateboardBuilder\Privacy\PrivacyHooks;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Support\StoredNames;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnSessionHandler;
use WP_Privacy_Policy_Content;

/**
 * Roadmap, milestone 8: the exporter and eraser for saved builds, a deleted account's builds, the policy text, and
 * #8, a deleted network site's tables (D-220).
 */
final class PrivacyTest extends CartTestCase {

	private int $ana;

	private int $ben;

	public function set_up(): void {
		parent::set_up();
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Tables::builds() ) );
		// The network's test commits its users (a real table's CREATE does); an earlier run's are deleted first.
		require_once ABSPATH . 'wp-admin/includes/user.php';
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		foreach ( array( 'shopper+1@example.com', 'shopper+2@example.com' ) as $address ) {
			$left = get_user_by( 'email', $address );
			if ( $left instanceof \WP_User ) {
				is_multisite() ? wpmu_delete_user( $left->ID ) : wp_delete_user( $left->ID );
			}
		}
		$this->ana = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+1@example.com' ) );
		$this->ben = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+2@example.com' ) );
		$this->service( PrivacyHooks::class )->register();
	}

	private function save( int $user, string $name ): string {
		$saved = $this->service( SavedBuilds::class )->save( $user, $this->kit, $this->picks(), true, $name );
		self::assertSame( SavedBuilds::SAVED, $saved['code'] );
		return $saved['uuid'];
	}

	public function test_the_exporter_gives_each_of_the_accounts_builds_and_no_one_elses(): void {
		$uuid = $this->save( $this->ana, 'Street' );
		$this->save( $this->ben, 'Ben\'s' );
		// Saved first a week and a day ago, so a date the exporter wrote as it ran could not pass for it (TINT-20).
		$store = $this->service( SavedBuildStore::class );
		$found = $store->find( $this->ana, $uuid );
		self::assertNotNull( $found );
		$first = new \DateTimeImmutable( '@' . ( $found->created->getTimestamp() - 8 * DAY_IN_SECONDS ) );
		// Written again whole: a save over a build keeps the date it was first saved.
		self::assertTrue( $store->delete( $this->ana, $uuid ) );
		self::assertTrue( $store->put( new SavedBuild( $found->uuid, $found->user, $found->kit, $found->picks, $found->assembly, $found->name, $first, $found->updated, $found->prices, $found->art ) ) );
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		self::assertSame( 'Saved builds', $exporters['creative-skateboard-builder']['exporter_friendly_name'] ?? null );
		$export = call_user_func( $exporters['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 );
		self::assertTrue( $export['done'] );
		self::assertCount( 1, $export['data'] );
		$item = $export['data'][0];
		self::assertSame( 'cbuild-saved-builds', $item['group_id'] );
		self::assertSame( 'cbuild-build-' . $uuid, $item['item_id'] );
		$data = array_column( $item['data'], 'value', 'name' );
		self::assertSame( 'Street', $data['Name'] );
		self::assertSame( 'Complete', $data['Kit'] );
		self::assertStringContainsString( 'Deck', $data['Parts'] );
		self::assertStringEndsWith( ' and Grip', $data['Parts'], 'a list in the site\'s language, in the plugin\'s own words (D-460)' );
		self::assertStringNotContainsString( ', and ', $data['Parts'] );
		self::assertSame( 'Yes', $data['Assembly'] );
		// As the site writes dates and times, in its own time zone (audit, D-2231), not UTC.
		self::assertSame( ExportTime::of( $first ), $data['Saved first'] );
		self::assertMatchesRegularExpression( '/\A\w+ \d{1,2}, \d{4} at \d{1,2}:\d\d [ap]m\z/', $data['Saved first'], 'the site\'s default formats' );
		self::assertStringNotContainsString( 'Ben', (string) wp_json_encode( $export ) );

		self::assertSame( array( 'data' => array(), 'done' => true ), call_user_func( $exporters['creative-skateboard-builder']['callback'], 'shopper+9@example.com', 1 ), 'an address with no account' );
		self::assertSame( array(), call_user_func( $exporters['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 2 )['data'], 'all on the first page' );
	}

	// The 1.6.0 audit's S9-2: the export gives what the account's record holds, the prices a build was saved at too, in
	// the currency it was saved in, though the shop shows another now.
	public function test_the_exporter_gives_the_prices_a_build_was_saved_at_in_its_own_currency(): void {
		$euros = static fn(): string => 'EUR';
		add_filter( 'woocommerce_currency', $euros );
		try {
			$this->save( $this->ana, 'Street' );
		} finally {
			remove_filter( 'woocommerce_currency', $euros );
		}
		$build = $this->service( SavedBuilds::class )->of( $this->ana )[0];
		self::assertSame( 'EUR', $build->prices?->currency );
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$data      = array_column( call_user_func( $exporters['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 )['data'][0]['data'], 'value', 'name' );
		self::assertSame( html_entity_decode( wp_strip_all_tags( wc_price( $build->prices->total / 100, array( 'currency' => 'EUR' ) ) ), ENT_QUOTES, 'UTF-8' ), $data['Total when saved'] ?? null );
		self::assertStringContainsString( '€', $data['Total when saved'] );
		self::assertStringStartsWith( wc_get_product( $build->picks['deck'] )->get_name() . ': €', $data['Prices when saved'] ?? '', 'each part by name, at its price then' );
		self::assertSame( count( $build->prices->lines ), substr_count( $data['Prices when saved'], '€' ) );
		self::assertSame( array( 'Name', 'Kit', 'Parts', 'Assembly', 'Prices when saved', 'Total when saved', 'Saved first', 'Saved last' ), array_keys( $data ) );
	}

	// The release audit's SEC-13 (D-1771): saved under a currency of no decimals, a build's prices are exported with
	// those decimals, not the ones the shop shows now.
	public function test_the_exporter_scales_the_prices_by_the_decimals_they_were_saved_in(): void {
		$yen  = static fn(): string => 'JPY';
		$none = static fn(): int => 0;
		add_filter( 'woocommerce_currency', $yen );
		add_filter( 'wc_get_price_decimals', $none );
		try {
			$this->save( $this->ana, 'Street' );
		} finally {
			remove_filter( 'woocommerce_currency', $yen );
			remove_filter( 'wc_get_price_decimals', $none );
		}
		self::assertSame( 2, wc_get_price_decimals(), 'the shop shows two now' );
		$build = $this->service( SavedBuilds::class )->of( $this->ana )[0];
		self::assertNotNull( $build->prices );
		self::assertSame( 0, $build->prices->decimals, 'kept with the prices' );
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$data      = array_column( call_user_func( $exporters['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 )['data'][0]['data'], 'value', 'name' );
		self::assertSame(
			html_entity_decode( wp_strip_all_tags( wc_price( $build->prices->total, array( 'currency' => 'JPY', 'decimals' => 0 ) ) ), ENT_QUOTES, 'UTF-8' ),
			$data['Total when saved'] ?? null,
			'the whole yen amount'
		);
	}

	public function test_the_eraser_deletes_the_accounts_builds_and_keeps_no_one_elses(): void {
		$this->save( $this->ana, 'Street' );
		$this->save( $this->ana, 'Park' );
		$this->save( $this->ben, 'Ben\'s' );
		$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
		self::assertSame( 'Saved builds', $erasers['creative-skateboard-builder']['eraser_friendly_name'] ?? null );
		$erased = call_user_func( $erasers['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 );
		self::assertSame(
			array(
				'items_removed'  => true,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			),
			$erased
		);
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ben ) );
		self::assertFalse( call_user_func( $erasers['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 )['items_removed'], 'nothing left the second time' );
	}

	// The release audit's SEC-11 (D-1769): a build just deleted stays whole in the customer's stored session until it
	// is next read or the session ends. WordPress asks whether data is kept, so the eraser says so, and says why.
	public function test_the_eraser_reports_a_deleted_builds_copy_kept_in_the_customers_session(): void {
		global $wpdb;
		$this->save( $this->ana, 'Park' );
		$this->save( $this->ben, 'Ben\'s' );
		$sessions = $wpdb->prefix . 'woocommerce_sessions';
		// As WooCommerce writes a session: each value serialized, then the whole (class-wc-session-handler.php, set()
		// and save_data()), under the customer's user ID.
		$wpdb->replace( $sessions, array( 'session_key' => (string) $this->ana, 'session_value' => serialize( array( 'cart' => '', UndoStore::KEY => serialize( array( 'uuid' => 'c0ffee', 'deleted' => $this->now() ) ) ) ), 'session_expiry' => $this->now() + 3600 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- WooCommerce's own table and format, for the test.
		$wpdb->replace( $sessions, array( 'session_key' => (string) $this->ben, 'session_value' => serialize( array( 'cart' => '', UndoStore::KEY => null ) ), 'session_expiry' => $this->now() + 3600 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- As above; Undo's drop leaves the key null.
		wp_cache_flush();
		try {
			$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
			$erased  = call_user_func( $erasers['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 );
			self::assertTrue( $erased['items_removed'] );
			self::assertTrue( $erased['items_retained'], 'the copy in the session' );
			self::assertSame( array( 'A saved build this customer deleted recently stays in their shop session until the session ends. It can no longer be restored.' ), $erased['messages'] );

			$erased = call_user_func( $erasers['creative-skateboard-builder']['callback'], 'shopper+2@example.com', 1 );
			self::assertTrue( $erased['items_removed'] );
			self::assertFalse( $erased['items_retained'], 'a session with no copy' );
			self::assertSame( array(), $erased['messages'] );
		} finally {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE session_key IN ( %s, %s )', $sessions, (string) $this->ana, (string) $this->ben ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The test's rows.
		}
	}

	// The 1.14.0 rotation read's ROT-S-1: a site that puts its own session handler in WooCommerce's place keeps the
	// customer's session there, and the eraser reads it there, not from WooCommerce's table.
	public function test_the_eraser_reads_the_copy_kept_by_a_session_handler_the_site_put_in_place(): void {
		$this->save( $this->ana, 'Park' );
		OwnSessionHandler::$stored = array( (string) $this->ana => array( UndoStore::KEY => serialize( array( 'uuid' => 'c0ffee', 'deleted' => $this->now() ) ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- As WooCommerce stores a value.
		$handler                   = static fn(): string => OwnSessionHandler::class;
		add_filter( 'woocommerce_session_handler', $handler, 20 );
		try {
			$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
			$erased  = call_user_func( $erasers['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 );
			self::assertTrue( $erased['items_retained'], 'the copy in the site\'s own session store' );
			$erased = call_user_func( $erasers['creative-skateboard-builder']['callback'], 'shopper+2@example.com', 1 );
			self::assertFalse( $erased['items_retained'], 'a customer with no session there' );
		} finally {
			remove_filter( 'woocommerce_session_handler', $handler, 20 );
			OwnSessionHandler::$stored = array();
		}
	}

	/**
	 * Send one of My builds' forms as the signed-in customer, and give back its error notices.
	 *
	 * @param string $form  The form: delete or Undo.
	 * @param string $uuid  The build's UUID.
	 * @return list<string>
	 */
	private function send( string $form, string $uuid ): array {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST                     = array(
			SavedBuildHooks::FIELD => $form,
			SavedBuildHooks::UUID  => $uuid,
			SavedBuildHooks::NONCE => wp_create_nonce( $form . '_' . $uuid ),
		);
		wc_clear_notices();
		try {
			$this->service( SavedBuildHooks::class )->answer();
		} finally {
			$_POST = array();
			unset( $_SERVER['REQUEST_METHOD'] );
		}
		return array_map( static fn( array $notice ): string => wp_strip_all_tags( (string) $notice['notice'] ), wc_get_notices( 'error' ) );
	}

	// The 1.6.0 audit's S9-1 (with S14-11, O18): the eraser reaches the copy a Delete keeps for Undo (D-1105).
	public function test_an_erasure_stops_undo_bringing_back_a_build_deleted_before_it(): void {
		WC()->initialize_session();
		wp_set_current_user( $this->ana );
		try {
			$street = $this->save( $this->ana, 'Street' );
			$this->save( $this->ana, 'Park' );
			self::assertSame( array(), $this->send( SavedBuildHooks::DELETE, $street ) );
			self::assertNotNull( WC()->session->get( UndoStore::KEY ), 'kept for Undo' );

			$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
			$erased  = call_user_func( $erasers['creative-skateboard-builder']['callback'], 'shopper+1@example.com', 1 );
			self::assertTrue( $erased['items_removed'], 'Park' );
			self::assertFalse( $erased['items_retained'], 'nothing kept can be brought back' );

			self::assertSame( array( 'That build can no longer be brought back.' ), $this->send( SavedBuildHooks::RESTORE, $street ) );
			self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ), 'nothing comes back' );
			self::assertNull( WC()->session->get( UndoStore::KEY ), 'and the copy is out of the session' );

			// A build saved and deleted after the erasure, a minute on, comes back as before, and the erasure's time is
			// forgotten.
			update_user_option( $this->ana, StoredNames::ERASED, $this->now() - 60 );
			$later = $this->save( $this->ana, 'Later' );
			self::assertSame( array(), $this->send( SavedBuildHooks::DELETE, $later ) );
			self::assertSame( array(), $this->send( SavedBuildHooks::RESTORE, $later ) );
			self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ana ) );
			self::assertFalse( get_user_option( StoredNames::ERASED, $this->ana ), 'forgotten once no copy can predate it' );
		} finally {
			wp_set_current_user( 0 );
		}
	}

	public function test_a_deleted_account_takes_its_builds_with_it(): void {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$this->save( $this->ana, 'Street' );
		$this->save( $this->ben, 'Ben\'s' );
		wp_delete_user( $this->ana );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ben ) );
	}

	public function test_the_policy_text_says_what_is_kept_and_for_how_long(): void {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
		// In wp-admin, during admin_init, as the function asks (wp-admin/includes/plugin.php:2411, :2422).
		global $wp_current_filter;
		set_current_screen( 'dashboard' );
		$wp_current_filter[] = 'admin_init';
		try {
			$this->service( PrivacyHooks::class )->policy();
		} finally {
			array_pop( $wp_current_filter );
			set_current_screen( 'front' );
		}
		$text = (string) wp_json_encode( WP_Privacy_Policy_Content::get_suggested_policy_text() );
		self::assertStringContainsString( 'Creative Skateboard Builder', $text );
		self::assertStringContainsString( 'We keep each saved build with your account', $text );
		self::assertStringContainsString( 'kept until you delete them or your account is deleted', $text );
		// See it at real size (1.6.0, D-913): the camera's picture stays on the phone.
		self::assertStringContainsString( 'When you use See it at real size, your phone shows the board through its camera.', $text );
		self::assertStringContainsString( 'this site doesn', $text );
		self::assertStringContainsString( 't receive, keep or send it.', $text );
		// A shopper's own graphic (1.9.0, A1): what is kept, who sees it and for how long.
		self::assertStringContainsString( 'we keep each image you upload, saved again without its metadata', $text );
		self::assertStringContainsString( 'deleted 7 days after you upload it', $text );
		self::assertStringContainsString( 'deleted 90 days after the order is completed', $text );
		self::assertStringNotContainsString( 'The shop may set other periods.', $text, 'it says the shop\'s own (NEW-1, D-2278)' );
	}

	/**
	 * Issue #8: with the plugin active on one site of a network alone, deleting that site from the network's admin,
	 * where none of the plugin's code is loaded, drops its tables; and deleting an account there deletes its builds.
	 */
	public function test_a_network_drops_a_deleted_sites_tables_and_a_deleted_accounts_builds_without_the_plugin(): void {
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'The multisite leg (composer test:integration:multisite).' );
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		$site = (int) self::factory()->blog->create();
		NetworkFile::remove();
		self::assertTrue( NetworkFile::ensure(), 'the must-use folder is writable here' );
		self::assertTrue( NetworkFile::inPlace() );
		try {
			$this->withRealTables(
				function () use ( $site, $wpdb ): void {
					switch_to_blog( $site );
					Activator::activate( false );
					$builds = Tables::builds();
					$wpdb->insert(
						$builds,
						array(
							'uuid'       => '00000000-0000-4000-8000-000000000001',
							'user_id'    => $this->ana,
							'kit_id'     => 1,
							'picks'      => '{}',
							'assembly'   => 0,
							'name'       => '',
							'created_at' => '2026-11-17 00:00:00',
							'updated_at' => '2026-11-17 00:00:00',
						)
					);
					restore_current_blog();

					// The network's admin, where the plugin is not loaded: its own hooks are gone, the must-use file's stay.
					remove_filter( 'wpmu_drop_tables', array( Uninstaller::class, 'siteTables' ) );
					remove_all_actions( 'wpmu_delete_user' );
					require NetworkFile::path();

					wpmu_delete_user( $this->ana );
					self::assertSame( '0', (string) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $builds ) ), 'the account\'s builds on the other site' );

					// The release audit's UPD-4 (D-1770): an erasure's time is kept per site, under the site's prefix.
					update_user_meta( $this->ben, $wpdb->get_blog_prefix( $site ) . StoredNames::ERASED, 1_800_000_000 );
					update_user_meta( $this->ben, $wpdb->get_blog_prefix( 1 ) . StoredNames::ERASED, 1_800_000_000 );
					wp_delete_site( $site );
					foreach ( Tables::all() as $table ) {
						self::assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->get_blog_prefix( $site ) . Tables::PREFIX . $table ) ), $table . ' outlived its site' );
					}
					wp_cache_delete( $this->ben, 'user_meta' );
					self::assertSame( '', get_user_meta( $this->ben, $wpdb->get_blog_prefix( $site ) . StoredNames::ERASED, true ), 'the erasure\'s time outlived its site' );
					self::assertSame( '1800000000', (string) get_user_meta( $this->ben, $wpdb->get_blog_prefix( 1 ) . StoredNames::ERASED, true ), 'another site\'s stays' );
					delete_user_meta( $this->ben, $wpdb->get_blog_prefix( 1 ) . StoredNames::ERASED );
				}
			);
		} finally {
			// A real table's CREATE commits the test's users, so they are deleted here, not rolled back.
			wpmu_delete_user( $this->ben );
			add_filter( 'wpmu_drop_tables', array( Uninstaller::class, 'siteTables' ) );
			NetworkFile::remove();
		}
		self::assertFileDoesNotExist( NetworkFile::path() );
	}

	/**
	 * Audit 2 of milestone 8: deleting an account on a network costs one query to find the builds tables and one
	 * delete for each, however many sites the network has, and is done once, by the must-use file where it is in
	 * place.
	 */
	public function test_deleting_an_account_on_a_network_does_not_visit_every_site(): void {
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'The multisite leg (composer test:integration:multisite).' );
		}
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		for ( $i = 0; $i < 4; $i++ ) {
			self::factory()->blog->create();
		}
		$this->save( $this->ana, 'Street' );
		self::assertTrue( NetworkFile::ensure() );
		try {
			require NetworkFile::path();
			$ours = array();
			$seen = static function ( string $query ) use ( &$ours ): string {
				if ( str_contains( $query, Tables::PREFIX . Tables::BUILDS ) || str_contains( $query, 'SHOW TABLES' ) || str_contains( $query, 'information_schema' ) ) {
					$ours[] = $query;
				}
				return $query;
			};
			add_filter( 'query', $seen );
			wpmu_delete_user( $this->ana );
			remove_filter( 'query', $seen );
		} finally {
			NetworkFile::remove();
		}
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
		self::assertCount( 2, $ours, "one query finds the builds tables, one delete for this site's:\n" . implode( "\n", $ours ) );
	}

	public function test_a_single_site_needs_no_network_file(): void {
		if ( is_multisite() ) {
			self::markTestSkipped( 'A single site.' );
		}
		self::assertTrue( NetworkFile::inPlace() );
		self::assertTrue( NetworkFile::ensure() );
		self::assertFileDoesNotExist( NetworkFile::path() );
	}
}
