<?php
/**
 * My builds and Save build: the forms, their nonces and their owner.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\MyBuildsField;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\SaveBuildState;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;

/**
 * Roadmap, milestone 8: "saved builds under My builds: save, rename, delete and open, with nonces; owner-only;
 * re-checked on opening", and "IDOR tests, with another customer's ID and a guessed UUID" (D-217).
 */
final class SavedBuildsPageTest extends CartTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;

	private int $ana;

	private int $ben;

	public function set_up(): void {
		parent::set_up();
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Tables::builds() ) );
		$this->ana = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+1@example.com' ) );
		$this->ben = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+2@example.com' ) );
		$this->service( SavedBuildHooks::class )->register();
	}

	public function tear_down(): void {
		$_POST = array();
		$_GET  = array();
		unset( $_SERVER['REQUEST_METHOD'] );
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * Post a form of the plugin's, as the signed-in customer, and answer it.
	 *
	 * @param array<string, mixed> $fields The form's fields.
	 */
	private function post( array $fields ): ?string {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST                     = $fields;
		wc_clear_notices();
		return $this->service( SavedBuildHooks::class )->answer();
	}

	/**
	 * The review's Save build fields for the usual build.
	 *
	 * @return array<string, mixed>
	 */
	private function saveFields( string $nonce, string $name = '', string $uuid = '' ): array {
		return array(
			SavedBuildHooks::FIELD => SavedBuildHooks::SAVE,
			SavedBuildHooks::NONCE => $nonce,
			SavedBuildHooks::NAME  => $name,
			SavedBuildHooks::UUID  => $uuid,
			SavedBuildHooks::KIT   => (string) $this->kit,
			BuildLink::PARAM       => array(
				'picks'    => array_map( 'strval', $this->picks() ),
				'assembly' => '1',
			),
		);
	}

	/**
	 * The notices of a type, as text.
	 *
	 * @return list<string>
	 */
	private static function notices( string $type = 'success' ): array {
		return array_map( static fn( array $notice ): string => wp_strip_all_tags( (string) $notice['notice'] ), wc_get_notices( $type ) );
	}

	// #299 (D-2738): saving a build with the shopper's own graphic says until when the shop keeps the graphic, My builds
	// gives the same date beside the build, and once the graphic is gone says so in place of "With your own graphic".
	public function test_saving_a_build_with_a_graphic_says_until_when_it_is_kept_and_my_builds_says_once_it_is_gone(): void {
		update_option( 'date_format', 'j F Y' );
		$token = 'cdcdcdcdcdcdcdcdcdcdcdcdcdcdcdcd';
		wp_set_current_user( $this->ana );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		// Uploaded 6 December 2026 at noon, UTC: on the unordered clock's 7 days, kept until the 13th.
		$this->graphic( $token, \CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner::signedIn( $this->ana )->key, 2550, 9600 );
		WC()->session->set( \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::PLACED, array( $this->kit => array( 'token' => $token, 'at' => '0,0,150000,0' ) ) );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Mine' ) );
		self::assertSame( array( 'The build is saved. It is listed below.', 'Your graphic is kept until 13 December 2026 unless you order this build.' ), self::notices(), implode( ' | ', self::notices( 'error' ) ) );
		$view = $this->service( \CreativeBranding\SkateboardBuilder\Front\MyBuildsView::class );
		self::assertSame( array( 'Your graphic is kept until 13 December 2026 unless you order this build.' ), array_column( $view->rows( $this->ana ), 'graphic' ), 'beside the build' );
		$this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicStore::class )->remove( $token );
		self::assertSame( array( 'The shop no longer keeps this build\'s graphic. Open the build to upload it again.' ), array_column( $view->rows( $this->ana ), 'graphic' ), 'once it is gone' );
		WC()->session->set( \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::PLACED, null );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Plain' ) );
		self::assertSame( array( 'The build is saved. It is listed below.' ), self::notices(), 'a build with no graphic says nothing of one' );
	}

	/**
	 * The 1.10.0 audit's ALL-I-9: My builds' template says each key of a row it reads. A row as 1.9.0's caller passes
	 * it, with no graphic, as a request begun before the update includes this template (D-1611), draws without one.
	 */
	public function test_a_row_as_the_previous_release_passes_it_draws_with_no_graphic(): void {
		$rows    = array(
			array(
				'uuid'    => '5f0c6a5e-0000-4000-8000-000000000001',
				'name'    => 'Street setup',
				'picture' => null,
				'photo'   => '',
				'total'   => '',
				'ready'   => false,
				'saved'   => 'Saved today',
				'open'    => null,
			),
		);
		$action  = 'https://example.org/my-account/my-builds/';
		$undo    = null;
		$compare = null;
		$said    = null;
		$start   = null;
		ob_start();
		require CBUILD_PATH . 'templates/account/my-builds.php';
		$page = (string) ob_get_clean();
		self::assertStringContainsString( 'Street setup', $page );
		self::assertStringNotContainsString( 'cbuild-my-builds__graphic', $page );
	}

	public function test_my_builds_is_an_account_endpoint_with_its_menu_item_before_log_out(): void {
		self::assertSame( SavedBuildHooks::ENDPOINT, WC()->query->get_query_vars()['my-builds'] ?? null );
		$items = wc_get_account_menu_items();
		$keys  = array_keys( $items );
		self::assertSame( 'My builds', $items['my-builds'] ?? null );
		self::assertSame( array_search( 'customer-logout', $keys, true ) - 1, array_search( 'my-builds', $keys, true ) );
		self::assertStringContainsString( 'my-builds', SavedBuildHooks::url() );
	}

	// #208 (options audit A4, D-2192): the address is a field in WooCommerce > Settings > Advanced > Account endpoints,
	// saved as WooCommerce saves its own, a slug, and read as the endpoint; the key, and so the hooks, stay `my-builds`.
	public function test_my_builds_address_is_the_shops_field_in_account_endpoints(): void {
		include_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-page.php';
		include_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-advanced.php';
		include_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		self::assertSame( 10, has_filter( 'woocommerce_settings_pages', array( MyBuildsField::class, 'fields' ) ), 'added with My builds\' hooks' );
		$settings = ( new \WC_Settings_Advanced() )->get_settings_for_section( '' );
		$ids      = array_column( $settings, 'id' );
		$at       = array_search( MyBuildsAddress::OPTION, $ids, true );
		self::assertIsInt( $at, 'a field of Advanced' );
		self::assertSame( array( 'woocommerce_logout_endpoint', 'account_endpoint_options' ), array( $ids[ $at - 1 ], $ids[ $at + 1 ] ), 'the last of the account endpoints' );

		$_POST[ MyBuildsAddress::OPTION ] = 'Mes Montages';
		\WC_Admin_Settings::save_fields( $settings );
		unset( $_POST[ MyBuildsAddress::OPTION ] );
		self::assertSame( 'mes-montages', get_option( MyBuildsAddress::OPTION ), 'saved as a slug' );
		WC()->query->init_query_vars();
		self::assertSame( 'mes-montages', WC()->query->get_query_vars()['my-builds'] ?? null );
		self::assertStringContainsString( 'mes-montages', SavedBuildHooks::url() );
		self::assertSame( 'My builds', wc_get_account_menu_items()['my-builds'] ?? null );

		// The rules are made again once for the new address.
		$this->set_permalink_structure( '/%postname%/' );
		WC()->query->add_endpoints();
		update_option( Options::ENDPOINTS, 'my-builds' );
		$this->service( SavedBuildHooks::class )->rewrite();
		self::assertSame( 'mes-montages', get_option( Options::ENDPOINTS ) );
		self::assertArrayHasKey( '(.?.+?)/mes-montages(/(.*))?/?$', (array) get_option( 'rewrite_rules' ) );

		$_POST[ MyBuildsAddress::OPTION ] = '';
		\WC_Admin_Settings::save_fields( $settings );
		unset( $_POST[ MyBuildsAddress::OPTION ] );
		self::assertSame( 'my-builds', get_option( MyBuildsAddress::OPTION ), 'left blank, my-builds' );
		WC()->query->init_query_vars();
		self::assertSame( 'my-builds', WC()->query->get_query_vars()['my-builds'] ?? null );
	}

	public function test_a_shop_that_never_saved_the_field_keeps_its_address_and_its_rules(): void {
		// An update from 1.8.0: no option, and the rules made with my-builds, which are not made again.
		delete_option( MyBuildsAddress::OPTION );
		update_option( Options::ENDPOINTS, 'my-builds' );
		update_option( 'rewrite_rules', array( 'kept' => 'index.php' ) );
		$this->service( SavedBuildHooks::class )->rewrite();
		self::assertSame( array( 'kept' => 'index.php' ), get_option( 'rewrite_rules' ) );
		WC()->query->init_query_vars();
		self::assertSame( 'my-builds', WC()->query->get_query_vars()['my-builds'] ?? null );
		self::assertStringContainsString( 'my-builds', SavedBuildHooks::url() );
	}

	// The 1.6.0 audit's S7-1 (D-1104): a kit no visitor may see takes no saved build, and says no more than a build
	// that is not ready does. A build saved while the kit was public stays listed after.
	public function test_a_draft_private_or_password_kit_saves_nothing_and_its_earlier_builds_stay_listed(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Before' ) );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ana ) );
		$kit = wc_get_product( $this->kit );
		self::assertInstanceOf( \WC_Product::class, $kit );
		foreach ( array( 'draft' => array( 'draft', '' ), 'private' => array( 'private', '' ), 'password' => array( 'publish', 'secret' ) ) as $case => [ $status, $password ] ) {
			$kit->set_status( $status );
			$kit->set_post_password( $password );
			$kit->save();
			$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'After' ) );
			self::assertSame( array( 'This build could not be saved: a part is missing or no longer fits. Open it in the builder to check it.' ), self::notices( 'error' ), $case );
			self::assertSame( array( 'Before' ), array_map( static fn( $build ): string => $build->name, $this->service( SavedBuilds::class )->of( $this->ana ) ), $case . ': nothing saved, the earlier build kept' );
		}
		self::assertStringContainsString( 'Before', wp_strip_all_tags( $this->page() ), 'listed under My builds' );
		$kit->set_status( 'publish' );
		$kit->set_post_password( '' );
		$kit->save();
	}

	public function test_a_signed_in_customer_saves_the_review_with_its_nonce_and_lands_on_my_builds(): void {
		wp_set_current_user( $this->ana );
		$to = $this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Street <b>board</b>' ) );
		self::assertSame( SavedBuildHooks::url(), $to );
		self::assertSame( array( 'The build is saved. It is listed below.' ), self::notices(), implode( ' | ', self::notices( 'error' ) ) );
		$saved = $this->service( SavedBuilds::class )->of( $this->ana );
		self::assertCount( 1, $saved );
		self::assertSame( 'Street board', $saved[0]->name, 'the name sanitised as text' );
		self::assertSame( $this->picks(), $saved[0]->picks );
		self::assertTrue( $saved[0]->assembly );
	}

	/**
	 * A renderer of its own, as a request has: the container's draws once.
	 */
	private function builder(): BuilderPage {
		return new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) );
	}

	// Spec (configurator): A saved build that has changed (D-254): "Any of these opens a 'Your build has changed'
	// panel before the review, with focus on its heading", and "Without JavaScript, the panel is a step of its own".
	public function test_a_saved_build_whose_price_changed_opens_on_your_build_has_changed_with_focus_on_it(): void {
		wp_set_current_user( $this->ana );
		$saved = $this->service( SavedBuilds::class )->save( $this->ana, $this->kit, $this->picks(), true, '' );
		$uuid  = $saved['uuid'];
		self::assertNotSame( '', $uuid );
		$link = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => 'review', '_saved' => $uuid ) );
		$base = (string) get_permalink( $this->kit );
		self::assertStringNotContainsString( 'Your build has changed', $this->builder()->render( $this->kit, $link, $base ), 'nothing has changed yet' );

		$deck = wc_get_product( $this->picks()['deck'] );
		self::assertInstanceOf( \WC_Product::class, $deck );
		$deck->set_regular_price( '99' );
		$deck->save();
		$html = $this->builder()->render( $this->kit, $link, $base );
		self::assertMatchesRegularExpression( '/<h3 autofocus class="cbuild-changes__heading"[^>]*>Your build has changed<\/h3>/', $html );
		self::assertStringContainsString( ' when you saved, ', $html, 'the new price, then and now' );
		self::assertStringContainsString( '>Choose myself</button>', $html );

		wp_set_current_user( $this->ben );
		self::assertStringNotContainsString( 'Your build has changed', $this->builder()->render( $this->kit, $link, $base ), 'checked only for its own customer' );
	}

	/**
	 * CI run 44119225891: each Save build in the browser test put the build in the cart as well, seven lines a save. The
	 * review's Save build fields carried the kit as `add-to-cart`, which WooCommerce's form handler adds to the cart on
	 * any request (includes/class-wc-form-handler.php, add_to_cart_action on `wp_loaded`).
	 */
	public function test_save_build_sends_the_review_as_the_page_draws_it_and_leaves_the_cart_alone(): void {
		wp_set_current_user( $this->ana );
		$_GET[ BuildLink::PARAM ] = array_map( 'strval', $this->picks() ) + array( 'step' => 'review' );
		$this->service( BuilderPage::class )->render( $this->kit, BuildLink::read( $_GET[ BuildLink::PARAM ] ), (string) get_permalink( $this->kit ) );
		$fields = array();
		foreach ( wp_interactivity_state( BuilderPage::STORE )['view']['review']['saveFields'] as $field ) {
			$fields[] = array( $field['name'], $field['value'] );
		}
		self::assertNotContains( 'add-to-cart', array_column( $fields, 0 ), 'Save build carries nothing of the cart\'s (D-217).' );
		parse_str( implode( '&', array_map( static fn( array $field ): string => rawurlencode( $field[0] ) . '=' . rawurlencode( $field[1] ), $fields ) ), $sent );
		$sent += array(
			SavedBuildHooks::FIELD => SavedBuildHooks::SAVE,
			SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::SAVE ),
			SavedBuildHooks::NAME  => 'Kept, not bought',
		);
		WC()->cart->empty_cart();
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST                     = $sent;
		$_REQUEST                  = $sent;
		\WC_Form_Handler::add_to_cart_action();
		self::assertSame( 0, WC()->cart->get_cart_contents_count(), 'WooCommerce added nothing to the cart' );
		self::assertSame( SavedBuildHooks::url(), $this->post( $sent ) );
		self::assertSame( array( 'The build is saved. It is listed below.' ), self::notices(), implode( ' | ', self::notices( 'error' ) ) );
		$saved = $this->service( SavedBuilds::class )->of( $this->ana );
		self::assertCount( 1, $saved );
		self::assertSame( $this->kit, $saved[0]->kit );
		self::assertSame( $this->picks(), $saved[0]->picks );
		$_REQUEST = array();
	}

	// The options audit's S1 (D-650): with the kit's Save build off, the review draws neither the form nor the way to
	// sign in, a save sent all the same is refused with its notice, and the build saved before stays in My builds.
	public function test_a_kit_whose_save_build_is_off_draws_no_save_and_refuses_one_sent_and_my_builds_keeps_its_builds(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Before' ) );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ana ) );
		$product = wc_get_product( $this->kit );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Adapter\KitProduct::class, $product );
		KitDocuments::write( $product, \CreativeBranding\SkateboardBuilder\Support\Options::META_KIT_SETTINGS, array( 'schema_version' => 1, 'save_build' => false ) );
		$product->save();

		$link = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => 'review' ) );
		foreach ( array( 'signed in' => $this->ana, 'signed out' => 0 ) as $case => $user ) {
			wp_set_current_user( $user );
			$html = $this->builder()->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
			self::assertMatchesRegularExpression( '#<div hidden data-wp-bind--hidden="!state.view.review.saves">\s*<form\b[^>]*class="cbuild-save"#', $html, $case . ': the form and the way to sign in, hidden' );
		}

		wp_set_current_user( $this->ana );
		self::assertSame( SavedBuildHooks::url(), $this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'After' ) ) );
		self::assertSame( array( 'Builds of this kit are not saved.' ), self::notices( 'error' ) );
		self::assertSame( array( 'Before' ), array_map( static fn( $build ): string => $build->name, $this->service( SavedBuilds::class )->of( $this->ana ) ), 'My builds keeps the build saved before' );
	}

	public function test_a_form_without_its_nonce_or_from_no_one_changes_nothing(): void {
		wp_set_current_user( $this->ana );
		self::assertSame( SavedBuildHooks::url(), $this->post( $this->saveFields( 'stale' ) ) );
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );

		wp_set_current_user( 0 );
		self::assertNull( $this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ) ) ), 'signed out: no answer, so WooCommerce\'s page shows its sign-in form' );
		$_SERVER['REQUEST_METHOD'] = 'GET';
		self::assertNull( $this->service( SavedBuildHooks::class )->answer(), 'a GET is no form' );
	}

	public function test_another_customer_cannot_rename_or_delete_a_build_by_its_uuid_or_a_guessed_one(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Ana\'s' ) );
		$hers = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;

		wp_set_current_user( $this->ben );
		foreach ( array( SavedBuildHooks::RENAME, SavedBuildHooks::DELETE ) as $action ) {
			foreach ( array( $hers, '00000000-0000-4000-8000-000000000000' ) as $uuid ) {
				// His own valid nonce for her UUID: the nonce passes, the owner check does not.
				$this->post(
					array(
						SavedBuildHooks::FIELD => $action,
						SavedBuildHooks::UUID  => $uuid,
						SavedBuildHooks::NAME  => 'Taken',
						SavedBuildHooks::NONCE => wp_create_nonce( $action . '_' . $uuid ),
					)
				);
				self::assertSame( array( 'That build is not among your saved builds.' ), self::notices( 'error' ), $action . ' ' . $uuid );
			}
		}
		// Saved from a page opened with her UUID: a new build of his.
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Ben\'s', $hers ) );
		self::assertSame( array( 'The build is saved. It is listed below.' ), self::notices() );
		self::assertSame( 'Ana\'s', $this->service( SavedBuilds::class )->find( $this->ana, $hers )?->name );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ben ) );
		self::assertNotSame( $hers, $this->service( SavedBuilds::class )->of( $this->ben )[0]->uuid );
	}

	// The M17 second pass's FRONT-7 (D-1635): a Rename or Delete the table refused said the build could not be saved.
	public function test_a_change_the_table_refuses_is_said_as_a_change(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ) ) );
		$uuid = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;
		wc_clear_notices();
		// The table refuses each change: an empty query is one wpdb does not run.
		$refuse = static fn( string $query ): string => str_starts_with( $query, 'DELETE FROM' ) || str_starts_with( $query, 'UPDATE' ) ? '' : $query;
		add_filter( 'query', $refuse );
		try {
			foreach ( array( SavedBuildHooks::RENAME, SavedBuildHooks::DELETE ) as $action ) {
				$this->post(
					array(
						SavedBuildHooks::FIELD => $action,
						SavedBuildHooks::UUID  => $uuid,
						SavedBuildHooks::NAME  => 'Renamed',
						SavedBuildHooks::NONCE => wp_create_nonce( $action . '_' . $uuid ),
					)
				);
				self::assertSame( array( 'The shop could not change this build. It is as it was. Try again in a moment.' ), self::notices( 'error' ), $action );
				wc_clear_notices();
			}
		} finally {
			remove_filter( 'query', $refuse );
		}
		self::assertNotNull( $this->service( SavedBuilds::class )->find( $this->ana, $uuid ), 'kept' );
	}

	public function test_the_owner_renames_and_deletes_with_each_builds_own_nonce(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ) ) );
		$uuid = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::RENAME,
				SavedBuildHooks::UUID  => $uuid,
				SavedBuildHooks::NAME  => 'Cruiser',
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::DELETE . '_' . $uuid ),
			)
		);
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ), 'Delete\'s nonce does not rename' );
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::RENAME,
				SavedBuildHooks::UUID  => $uuid,
				SavedBuildHooks::NAME  => 'Cruiser',
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::RENAME . '_' . $uuid ),
			)
		);
		self::assertSame( array( 'The build is renamed.' ), self::notices() );
		self::assertSame( 'Cruiser', $this->service( SavedBuilds::class )->find( $this->ana, $uuid )?->name );
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::DELETE,
				SavedBuildHooks::UUID  => $uuid,
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::DELETE . '_' . $uuid ),
			)
		);
		self::assertSame( array( 'The build is deleted.' ), self::notices() );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
	}

	/**
	 * Delete Ana's one build and give back the Undo form's fields, as the page after the delete draws them.
	 *
	 * @param string $name The build's name.
	 * @return array{0: \CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild, 1: array<string, mixed>, 2: string}
	 */
	private function deleteAndOfferUndo( string $name ): array {
		WC()->initialize_session();
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), $name ) );
		$build = $this->service( SavedBuilds::class )->of( $this->ana )[0];
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::DELETE,
				SavedBuildHooks::UUID  => $build->uuid,
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::DELETE . '_' . $build->uuid ),
			)
		);
		self::assertSame( array( 'The build is deleted.' ), self::notices() );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ), 'gone from the table' );
		$page = $this->page();
		self::assertSame( 1, preg_match( '#<form class="cbuild-my-builds__undo"[^>]*>(.*?)</form>#s', $page, $form ), 'Undo offered' );
		preg_match_all( '#<input type="hidden" name="([^"]+)" value="([^"]*)">#', $form[1], $inputs, PREG_SET_ORDER );
		$fields = array();
		foreach ( $inputs as $input ) {
			$fields[ html_entity_decode( $input[1] ) ] = html_entity_decode( $input[2] );
		}
		return array( $build, $fields, $page );
	}

	/**
	 * Cowork's 0.8.0 review, F3 (#55; D-231): Delete has an Undo, a form under its notice that saves the build back,
	 * with its name, picks and assembly, checked and priced again as any save. It is offered once, the session keeps
	 * the build only until then, and its nonce is the deleted build's.
	 */
	public function test_a_deleted_build_comes_back_with_undo_as_it_was_once_and_by_its_own_nonce(): void {
		[ $build, $fields, $page ] = $this->deleteAndOfferUndo( 'Street setup' );
		self::assertStringContainsString( 'aria-label="Undo deleting Street setup">Undo</button>', $page );
		self::assertSame( array( SavedBuildHooks::FIELD, SavedBuildHooks::UUID, SavedBuildHooks::NONCE ), array_keys( $fields ), 'the form names the build; the build itself is the server\'s copy' );

		// Another customer, with the form as it was: their nonce is not the deleted build's.
		wp_set_current_user( $this->ben );
		$this->post( $fields );
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ben ) );
		// His own valid nonce for her UUID, as Rename and Delete are tried: the nonce passes, the owner check does not
		// (the 1.11.0 audit's ALL-L-9).
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::RESTORE,
				SavedBuildHooks::UUID  => $build->uuid,
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::RESTORE . '_' . $build->uuid ),
			)
		);
		self::assertSame( array( 'That build can no longer be brought back.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ben ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
		// No nonce at all.
		wp_set_current_user( $this->ana );
		$this->post( array( SavedBuildHooks::NONCE => '' ) + $fields );
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );

		$to = $this->post( $fields );
		self::assertSame( array( 'The build is back in My builds.' ), self::notices() );
		self::assertSame( SavedBuildHooks::url(), $to );
		$back = $this->service( SavedBuilds::class )->of( $this->ana );
		self::assertCount( 1, $back );
		self::assertEquals( $build, $back[0], 'the same build: its UUID, name, picks, assembly and dates' );

		// Sent again, by Back or a second press: nothing more is made.
		$this->post( $fields );
		self::assertSame( array( 'The build is back in My builds.' ), self::notices() );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ana ) );
		self::assertStringNotContainsString( 'cbuild-my-builds__undo', $this->page(), 'offered once' );
	}

	// Cowork's review of 0.9.0, F1 (#66): a theme can move WooCommerce's notice far from Undo, so the form says what it
	// undoes. F2 (#67): the copy is kept 15 minutes from the Delete, not until the session ends (D-275).
	public function test_undo_says_which_build_it_brings_back_and_is_offered_for_fifteen_minutes(): void {
		$clock = new FakeClock();
		$hooks = $this->service( SavedBuildHooks::class );
		$this->container()->set(
			SavedBuildHooks::class,
			( new SavedBuildHooks(
				fn(): SavedBuilds => $this->service( SavedBuilds::class ),
				fn(): MyBuildsView => $this->service( MyBuildsView::class ),
				$clock,
				fn(): ErasedBuilds => $this->service( ErasedBuilds::class ),
				fn(): \CreativeBranding\SkateboardBuilder\Front\StartAddress => $this->service( \CreativeBranding\SkateboardBuilder\Front\StartAddress::class )
			) )->withSession( fn(): \CreativeBranding\SkateboardBuilder\Port\ShopperSession => $this->service( \CreativeBranding\SkateboardBuilder\Port\ShopperSession::class ) )
		);
		try {
			[ , $fields, $page ] = $this->deleteAndOfferUndo( 'Street setup' );
			self::assertStringContainsString( 'Street setup is deleted. You can undo this for 15 minutes.', wp_strip_all_tags( $page ) );
			self::assertStringContainsString( 'aria-label="Undo deleting Street setup">Undo</button>', $page, 'the button keeps its name' );
			$clock->advance( 15 * 60 - 1 );
			$this->post( $fields );
			self::assertSame( array( 'The build is back in My builds.' ), self::notices(), 'within the 15 minutes' );

			$this->service( SavedBuilds::class )->delete( $this->ana, $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid );
			[ , $fields ] = $this->deleteAndOfferUndo( 'Late setup' );
			$clock->advance( 15 * 60 + 1 );
			$this->post( $fields );
			self::assertSame( array( 'That build can no longer be brought back.' ), self::notices( 'error' ), 'not after them' );
			self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
			// The auditor's 1.0.0 should-fix P2: and the copy is out of the session, read past its 15 minutes.
			self::assertNull( WC()->session->get( 'cbuild_deleted' ), 'the build is not kept past its Undo' );
		} finally {
			$this->container()->set( SavedBuildHooks::class, $hooks );
		}
	}

	public function test_undo_brings_back_a_build_whose_part_went_since_as_it_was(): void {
		[ $build, $fields ] = $this->deleteAndOfferUndo( 'Old wheels' );
		wp_trash_post( $this->parts['wheels'] );
		$this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->forget();
		$this->post( $fields );
		self::assertSame( array( 'The build is back in My builds.' ), self::notices() );
		self::assertSame( array(), self::notices( 'error' ) );
		$back = $this->service( SavedBuilds::class )->of( $this->ana );
		self::assertCount( 1, $back );
		self::assertSame( $build->picks, $back[0]->picks, 'the gone part kept, for Open to name' );
		self::assertStringContainsString( 'A part has changed since you saved it. Open the build to see which.', $this->page() );
	}

	// Issue #116, the auditor's M12 should-fix 4: a saved build's part kept out of the builder since is a part that
	// changed: My builds says so, and the build opened names the part.
	public function test_a_saved_builds_part_kept_out_since_is_said_on_my_builds_and_named_when_opened(): void {
		wp_set_current_user( $this->ana );
		$uuid = $this->service( SavedBuilds::class )->save( $this->ana, $this->kit, $this->picks(), true, '' )['uuid'];
		self::assertStringNotContainsString( 'A part has changed since you saved it.', $this->page(), 'nothing has changed yet' );

		$deck = wc_get_product( $this->picks()['deck'] );
		self::assertInstanceOf( \WC_Product::class, $deck );
		$deck->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$deck->save();
		$this->service( Kits::class )->forget();
		self::assertStringContainsString( 'A part has changed since you saved it. Open the build to see which.', $this->page() );

		$link = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => 'review', '_saved' => $uuid ) );
		$html = $this->builder()->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		self::assertMatchesRegularExpression( '/<h3 autofocus class="cbuild-changes__heading"[^>]*>Your build has changed<\/h3>/', $html );
		self::assertStringContainsString( (string) $deck->get_name(), $html, 'the part named' );
	}

	public function test_undo_names_an_unnamed_build_as_the_list_did_and_is_offered_on_the_next_view_alone(): void {
		[ , $fields, $page ] = $this->deleteAndOfferUndo( '' );
		self::assertSame( 1, preg_match( '#aria-label="Undo deleting ([^"]+)">Undo</button>#', $page, $label ) );
		self::assertNotSame( '', trim( html_entity_decode( $label[1] ) ), 'named as My builds named it' );
		// A later view: the offer has passed, and the form sent from the old page says so.
		self::assertStringNotContainsString( 'cbuild-my-builds__undo', $this->page() );
		$this->post( $fields );
		self::assertSame( array( 'That build can no longer be brought back.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
	}

	public function test_undo_on_a_full_account_says_so_and_keeps_nothing_over_the_most(): void {
		[ , $fields ] = $this->deleteAndOfferUndo( 'One too many' );
		$store = $this->service( \CreativeBranding\SkateboardBuilder\Port\SavedBuildStore::class );
		$now   = new \DateTimeImmutable( '2026-11-18 03:00:00', new \DateTimeZone( 'UTC' ) );
		for ( $i = 0; $i < SavedBuilds::MOST; $i++ ) {
			$store->put( new \CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild( sprintf( '00000000-0000-4000-8000-%012d', $i ), $this->ana, $this->kit, $this->picks(), true, 'Full ' . $i, $now, $now ) );
		}
		$this->post( $fields );
		self::assertSame( array( 'You have 100 saved builds, the most you can keep. Delete one to save another.' ), self::notices( 'error' ) );
		self::assertCount( SavedBuilds::MOST, $this->service( SavedBuilds::class )->of( $this->ana ) );
	}

	public function test_my_builds_lists_each_build_with_its_total_today_and_open_carries_its_uuid_for_its_owner_alone(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Mine' ) );
		$uuid = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;

		ob_start();
		$this->service( SavedBuildHooks::class )->page();
		$html = (string) ob_get_clean();
		$dom  = new \DOMXPath( self::html( $html ) );
		self::assertSame( 'Mine', trim( (string) $dom->query( '//*[contains(@class,"cbuild-my-builds__name")]' )->item( 0 )?->textContent ) );
		$open = html_entity_decode( (string) $dom->query( '//a[contains(@class,"cbuild-my-builds__open")]/@href' )->item( 0 )?->nodeValue );
		self::assertStringContainsString( MyBuildsView::PARAM . '=' . $uuid, $open );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=review', $open );
		self::assertSame( 2, $dom->query( '//form[@method="post"]' )->length, 'Rename and Delete' );
		$ids = array_map( static fn( \DOMNode $node ): string => (string) $node->nodeValue, iterator_to_array( $dom->query( '//@id' ) ) );
		self::assertSame( $ids, array_values( array_unique( $ids ) ), 'no id twice' );
		self::assertStringNotContainsString( 'A part has changed', $html );

		// Opened: the page's Save build updates it, for her alone.
		$_GET[ MyBuildsView::PARAM ] = $uuid;
		self::assertSame( $uuid, ( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of()['saved'] );
		wp_set_current_user( $this->ben );
		self::assertSame( '', ( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of()['saved'], 'another customer\'s page ignores it' );
		wp_set_current_user( 0 );
		self::assertSame(
			array(
				'signedIn' => false,
				'action'   => '',
				'nonce'    => '',
				'saved'    => '',
			),
			( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of(),
			'nothing of a customer\'s on a page a cache may keep'
		);

		// A part gone since: listed, and said to have changed (re-checked on opening, by the builder).
		wp_set_current_user( $this->ana );
		wp_trash_post( $this->parts['wheels'] );
		$this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->forget();
		ob_start();
		$this->service( SavedBuildHooks::class )->page();
		self::assertStringContainsString( 'A part has changed since you saved it. Open the build to see which.', (string) ob_get_clean() );
	}

	// The 1.8.0 release audit's SEC-8: the saved build named in the address was looked up whatever string it was, a
	// query for each. It is read as a UUID first, as SavedBuildForms, CompareView and BuildLink read one, and anything
	// else asks the database nothing.
	public function test_a_saved_build_in_the_address_that_is_no_uuid_asks_the_database_nothing(): void {
		wp_set_current_user( $this->ana );
		$asked = array();
		$count = static function ( string $query ) use ( &$asked ): string {
			if ( str_contains( $query, Tables::builds() ) ) {
				$asked[] = $query;
			}
			return $query;
		};
		add_filter( 'query', $count );
		try {
			foreach ( array( 'not a uuid', str_repeat( 'a', 200 ), '00000000-0000-4000-8000-00000000000G' ) as $sent ) {
				$_GET[ MyBuildsView::PARAM ] = $sent;
				self::assertSame( '', ( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of()['saved'], $sent );
			}
		} finally {
			remove_filter( 'query', $count );
			unset( $_GET[ MyBuildsView::PARAM ] );
		}
		self::assertSame( array(), $asked, 'no saved build is looked up' );
	}

	/**
	 * The milestone 8 walkthrough: a build's picture sat inline with its name, so a two-word name wrapped around it. On
	 * My builds, and there alone, the picture takes its own line above the name, on the plugin's own handle (D-450).
	 */
	public function test_my_builds_sets_each_picture_above_its_name_and_no_other_page_gets_the_rule(): void {
		$styles = static function (): string {
			$after = wp_styles()->get_data( 'cbuild-my-builds', 'after' );
			return is_array( $after ) ? implode( '', $after ) : '';
		};
		// Each page gets styles of its own, and the site's are put back for the tests after this one.
		$kept = $GLOBALS['wp_styles'] ?? null;
		try {
			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A fresh set of styles for the test, restored below.
			$this->go_to( wc_get_account_endpoint_url( SavedBuildHooks::ENDPOINT ) );
			self::assertTrue( is_wc_endpoint_url( SavedBuildHooks::ENDPOINT ), 'on My builds' );
			do_action( 'wp_enqueue_scripts' );
			self::assertStringContainsString( '.cbuild-my-builds__build th img{display:block', $styles() );

			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- As above.
			$this->go_to( wc_get_account_endpoint_url( 'orders' ) );
			do_action( 'wp_enqueue_scripts' );
			self::assertStringNotContainsString( 'cbuild-my-builds', $styles(), 'not on another account page' );
		} finally {
			$GLOBALS['wp_styles'] = $kept; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored.
		}
	}

	/**
	 * Milestone 13's walkthrough: Kadence and Storefront dequeue `woocommerce-general`, and My builds' rules went with
	 * it, so the compare's table lost its scroll region on a phone. The rules print on the plugin's own handle, whatever
	 * a theme does with WooCommerce's (D-450).
	 */
	public function test_my_builds_rules_print_when_the_theme_dequeues_woocommerce_general(): void {
		$dequeue = static function (): void {
			wp_dequeue_style( 'woocommerce-general' );
		};
		add_action( 'wp_enqueue_scripts', $dequeue, 100 );
		$kept = $GLOBALS['wp_styles'] ?? null;
		try {
			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A fresh set of styles for the test, restored below.
			$this->go_to( wc_get_account_endpoint_url( SavedBuildHooks::ENDPOINT ) );
			do_action( 'wp_enqueue_scripts' );
			self::assertFalse( wp_style_is( 'woocommerce-general', 'enqueued' ), 'the theme has dequeued WooCommerce\'s styles' );
			ob_start();
			wp_print_styles();
			$printed = (string) ob_get_clean();
			self::assertStringContainsString( '.cbuild-compare{overflow-x:auto', $printed, 'the compare\'s scroll region' );
			self::assertStringContainsString( '.cbuild-compare__mark{', $printed, 'the Differs mark' );
			self::assertStringContainsString( 'tbody tr th[scope="row"]{display:block', $printed, 'each row\'s name on a phone (D-412)' );

			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- As above.
			$this->go_to( wc_get_account_endpoint_url( 'orders' ) );
			do_action( 'wp_enqueue_scripts' );
			ob_start();
			wp_print_styles();
			self::assertStringNotContainsString( 'cbuild-compare', (string) ob_get_clean(), 'not on another account page' );
		} finally {
			remove_action( 'wp_enqueue_scripts', $dequeue, 100 );
			$GLOBALS['wp_styles'] = $kept; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored.
		}
	}

	/**
	 * The 1.6.0 audit's S11-21: My builds with nothing saved says what to do next, with a link to the builder, the first
	 * a visitor may see by menu order; with no such kit, it says so with no link.
	 */
	public function test_my_builds_with_none_saved_links_to_a_builder_a_visitor_may_see(): void {
		wp_set_current_user( $this->ana );
		$dom  = new \DOMXPath( self::html( $this->page() ) );
		$link = $dom->query( '//p[contains(@class,"cbuild-my-builds__none")]//a/@href' );
		self::assertSame( 1, $link->length, 'one link in the empty state' );
		self::assertSame( $this->service( BuilderAddress::class )->of( $this->kit ), html_entity_decode( (string) $link->item( 0 )?->nodeValue ) );

		wp_update_post(
			array(
				'ID'          => $this->kit,
				'post_status' => 'draft',
			)
		);
		$dom = new \DOMXPath( self::html( $this->page() ) );
		self::assertSame( 1, $dom->query( '//p[contains(@class,"cbuild-my-builds__none")]' )->length );
		self::assertSame( 0, $dom->query( '//p[contains(@class,"cbuild-my-builds__none")]//a' )->length, 'no kit, no link' );
	}

	/**
	 * The page's markup, for the signed-in customer.
	 */
	private function page(): string {
		ob_start();
		$this->service( SavedBuildHooks::class )->page();
		return (string) ob_get_clean();
	}

	/**
	 * Spec, Security: "Signed-in pages aren't served from a page cache, so those nonces stay fresh." WordPress sends a
	 * signed-in visitor no-cache headers itself (wp-includes/class-wp.php:443); a page cache that reads only
	 * DONOTCACHEPAGE is told too, once the page holds a customer's nonce.
	 */
	public function test_a_signed_in_builder_page_holding_a_nonce_is_kept_out_of_page_caches(): void {
		wp_set_current_user( $this->ana );
		self::assertNotSame( '', ( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of()['nonce'] );
		self::assertTrue( defined( 'DONOTCACHEPAGE' ) && true === constant( 'DONOTCACHEPAGE' ) );
	}

	/**
	 * ALL-Q-5 (a), D-2962: a constant can't be taken back, and `ShareHooks` defines the same one, so in the suite's
	 * process the test above passes with `SaveBuildState`'s own define removed once a share card's test has run. Here
	 * the page's state is read in a process of its own, where nothing has said it before.
	 */
	public function test_the_page_itself_says_it_in_a_process_where_nothing_else_has(): void {
		if ( ! self::hasWpCli() ) {
			self::markTestSkipped( 'Needs wp on the path (wp-env).' );
		}
		$said = self::wpEval(
			'$before = defined( "DONOTCACHEPAGE" );' .
			'$state = ( new \\' . SaveBuildState::class . '( \\' . \CreativeBranding\SkateboardBuilder\Plugin::class . '::container()->get( \\' . SavedBuilds::class . '::class ) ) )->of();' .
			'echo wp_json_encode( array( $before, "" !== $state["nonce"], defined( "DONOTCACHEPAGE" ) && true === DONOTCACHEPAGE ) );',
			array( '--user=1' )
		);
		self::assertSame( 0, $said['code'], $said['err'] );
		self::assertSame( '[false,true,true]', $said['out'], 'not said before, a nonce held, said after' );
	}

	/**
	 * Audit 5: "distinct accessible names on every control". Each row's Open, Rename, Delete and name field are named
	 * for their build, so a list of the page's buttons is not twenty "Delete"s.
	 */
	public function test_each_rows_controls_are_named_for_their_build(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Street' ) );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Park' ) );
		$dom   = new \DOMXPath( self::html( $this->page() ) );
		$names = array();
		// The row's controls, its Compare box among them from 1.3.0 (#136); the one Compare button under the table is
		// named by its own words.
		foreach ( $dom->query( '//a[contains(@class,"cbuild-my-builds__open")] | //tbody//button | //input[@type="text"] | //input[@type="checkbox"]' ) as $control ) {
			self::assertInstanceOf( \DOMElement::class, $control );
			$names[] = $control->getAttribute( 'aria-label' );
		}
		sort( $names );
		self::assertSame( array( 'Compare Park', 'Compare Street', 'Delete Park', 'Delete Street', 'Name of Park', 'Name of Street', 'Open Park', 'Open Street', 'Rename Park', 'Rename Street' ), $names );
	}

	/**
	 * D-205: a page's requests for pictures have 10 of the queue's 50 places, so carts always have room. My builds is
	 * a page: with a page's share taken, it asks for none.
	 */
	public function test_my_builds_asks_for_pictures_as_a_page_does(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Street' ) );
		as_unschedule_all_actions( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB, array(), Options::QUEUE_GROUP );
		for ( $i = 1; $i <= \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::PAGE_MOST; $i++ ) {
			as_enqueue_async_action( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB, array( array( 'kit' => 9000 + $i, 'picks' => array( 'deck' => $i ) ) ), Options::QUEUE_GROUP );
		}
		try {
			$this->page();
			self::assertCount( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::PAGE_MOST, self::waiting( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB ) );
		} finally {
			as_unschedule_all_actions( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB, array(), Options::QUEUE_GROUP );
		}
	}

	/**
	 * The site as a cold request to My builds meets it, the same before each count (D-3070): the page drawn once, for
	 * what a PHP process does only the first time, then nothing cached. Two things outlive `wp_cache_flush()` unevenly
	 * and are put right here. WooCommerce's term counts are a transient, `wc_term_counts`, which the flush empties
	 * under a persistent object cache and leaves in the options table without one, so one count paid for making them
	 * again and the next did not. And the terms whose meta WordPress has yet to read wait in a queue the process keeps,
	 * so the first count read every term's meta in one query and the next read them a part's categories at a time, as a
	 * request in a process of its own does.
	 */
	private function cold(): void {
		$this->page();
		wp_cache_flush();
		delete_transient( 'wc_term_counts' );
		wp_metadata_lazyloader()->reset_queue( 'term' );
		$this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->forget();
	}

	/**
	 * Audit 2 and 8: My builds' queries do not grow with the builds on it.
	 */
	public function test_my_builds_makes_as_many_queries_for_twenty_builds_as_for_one(): void {
		// The test site has no placeholder image, which WordPress cannot cache and reads for each photo; a shop has one.
		update_option( 'woocommerce_placeholder_image', 0 );
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Build 1' ) );
		$this->cold();
		$before = get_num_queries();
		$this->page();
		$one = get_num_queries() - $before;
		for ( $i = 2; $i <= 20; $i++ ) {
			$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Build ' . $i ) );
		}
		$this->cold();
		$before = get_num_queries();
		$this->page();
		$twenty = get_num_queries() - $before;
		self::assertLessThanOrEqual( $one + 2, $twenty, sprintf( '%d queries for one build, %d for twenty', $one, $twenty ) );
	}

	/**
	 * A fragment as a document.
	 */
	private static function html( string $html ): \DOMDocument {
		$document = new \DOMDocument();
		libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>' );
		libxml_clear_errors();
		return $document;
	}

	// The release audit's ALL-D-1 (D-2978): each build with the shopper's graphic found the graphic by its token, twice,
	// and read its orders, a query or more a build. The page's graphics and their orders are read together now.
	public function test_my_builds_makes_as_many_queries_for_twenty_builds_with_a_graphic_as_for_one(): void {
		update_option( 'woocommerce_placeholder_image', 0 );
		wp_set_current_user( $this->ana );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		$owner = \CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner::signedIn( $this->ana )->key;
		$save  = function ( int $n ) use ( $owner ): void {
			$token = sprintf( '%032x', 0xab00 + $n );
			$this->graphic( $token, $owner, 2550, 9600 );
			WC()->session->set( \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::PLACED, array( $this->kit => array( 'token' => $token, 'at' => '0,0,150000,0' ) ) );
			$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Build ' . $n ) );
		};
		$count = function (): int {
			$this->cold();
			$before = get_num_queries();
			$html   = $this->page();
			self::assertStringContainsString( 'Your graphic is kept until', $html );
			return get_num_queries() - $before;
		};
		$save( 1 );
		$one = $count();
		for ( $n = 2; $n <= 20; $n++ ) {
			$save( $n );
		}
		$twenty = $count();
		WC()->session->set( \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::PLACED, null );
		self::assertSame( 20, substr_count( $this->page(), 'Your graphic is kept until' ), 'each build says until when' );
		self::assertLessThanOrEqual( $one + 2, $twenty, sprintf( '%d queries for one build with a graphic, %d for twenty', $one, $twenty ) );
	}

	// Cowork's review of 1.0.0, F19 (#105; D-309): a deck another plugin blurs in the cart's picture, which My builds
	// shows, is not shown by its photo while that picture is made.
	public function test_my_builds_shows_no_photo_of_a_deck_another_plugin_blurs_while_its_picture_is_made(): void {
		$photo = \CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles::attachment( 400, 400, false, 'jpeg' );
		$deck  = wc_get_product( $this->parts['deck'] );
		$deck->set_image_id( $photo );
		$deck->save();
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Mine' ) );
		$file = (string) wp_basename( (string) get_attached_file( $photo ), '.jpeg' );
		self::assertStringContainsString( $file, $this->page(), 'the deck\'s photo, while the picture is made' );

		$flag = fn ( string $answer, int $part, string $slot, int $kit, string $use ): string => $part === $this->parts['deck'] && 'cart' === $use ? 'blurred' : $answer;
		add_filter( 'cbuild_composed_layer', $flag, 10, 5 );
		try {
			self::assertStringNotContainsString( $file, $this->page(), 'none of a deck flagged in the cart\'s picture' );
		} finally {
			remove_filter( 'cbuild_composed_layer', $flag, 10 );
		}
	}
}
