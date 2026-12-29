<?php
/**
 * Save build on the review: what it saves, for whom, and what it refuses.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\SaveBuildState;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\PostsSavedBuildForms;
use CreativeBranding\SkateboardBuilder\Tests\Support\RunsWpCli;

/**
 * Roadmap, milestone 8: "saved builds under My builds: save ... with nonces; owner-only" (D-217). Save build on the
 * review: the build saved, its nonce, a kit that saves none, and the page that holds a customer's nonce kept out of
 * page caches.
 */
final class SaveBuildTest extends CartTestCase {

	use RunsWpCli;
	use PostsSavedBuildForms;

	use PlacesGraphics;

	// #299 (D-2738): saving a build with the shopper's own graphic says until when the shop keeps the graphic, My builds
	// gives the same date beside the build, and once the graphic is gone says so in place of "With your own graphic".
	public function test_saving_a_build_with_a_graphic_says_until_when_it_is_kept_and_my_builds_says_once_it_is_gone(): void {
		update_option( 'date_format', 'j F Y' );
		$token = 'cdcdcdcdcdcdcdcdcdcdcdcdcdcdcdcd';
		wp_set_current_user( $this->ana );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		// Uploaded 6 December 2026 at noon, UTC: on the unordered clock's 7 days, kept until the 13th.
		$this->graphic( $token, GraphicOwner::signedIn( $this->ana )->key, 2550, 9600 );
		WC()->session->set( GraphicKeys::PLACED, array( $this->kit => array( 'token' => $token, 'at' => '0,0,150000,0' ) ) );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Mine' ) );
		self::assertSame( array( 'The build is saved. It is listed below.', 'Your graphic is kept until 13 December 2026 unless you order this build.' ), self::notices(), implode( ' | ', self::notices( 'error' ) ) );
		$view = $this->service( MyBuildsView::class );
		self::assertSame( array( 'Your graphic is kept until 13 December 2026 unless you order this build.' ), array_column( $view->rows( $this->ana ), 'graphic' ), 'beside the build' );
		$this->service( GraphicStore::class )->remove( $token );
		self::assertSame( array( 'The shop no longer keeps this build\'s graphic. Open the build to upload it again.' ), array_column( $view->rows( $this->ana ), 'graphic' ), 'once it is gone' );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Plain' ) );
		self::assertSame( array( 'The build is saved. It is listed below.' ), self::notices(), 'a build with no graphic says nothing of one' );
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
		self::assertInstanceOf( KitProduct::class, $product );
		KitDocuments::write( $product, Options::META_KIT_SETTINGS, array( 'schema_version' => 1, 'save_build' => false ) );
		$product->save();

		$link = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => 'review' ) );
		foreach ( array( 'signed in' => $this->ana, 'signed out' => 0 ) as $case => $user ) {
			wp_set_current_user( $user );
			$html = $this->builder()->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
			self::assertMatchesRegularExpression( '#<div hidden data-wp-bind--hidden="!state.view.review.saves">\s*<form\b[^>]*class="cbuild-save"#', $html, $case . ': the form and the way to sign in, hidden' );
		}

		wp_set_current_user( $this->ana );
		// Refused, it goes back to the review with the build (ROT-F-201, D-4139).
		self::assertStringStartsWith( (string) get_permalink( $this->kit ), (string) $this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'After' ) ) );
		self::assertSame( array( 'Builds of this kit are not saved.' ), self::notices( 'error' ) );
		self::assertSame( array( 'Before' ), array_map( static fn( $build ): string => $build->name, $this->service( SavedBuilds::class )->of( $this->ana ) ), 'My builds keeps the build saved before' );
	}

	public function test_a_form_without_its_nonce_or_from_no_one_changes_nothing(): void {
		wp_set_current_user( $this->ana );
		// Refused, it goes back to the review with the build (ROT-F-201, D-4139).
		self::assertStringStartsWith( (string) get_permalink( $this->kit ), (string) $this->post( $this->saveFields( 'stale' ) ) );
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );

		wp_set_current_user( 0 );
		self::assertNull( $this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ) ) ), 'signed out: no answer, so WooCommerce\'s page shows its sign-in form' );
		$_SERVER['REQUEST_METHOD'] = 'GET';
		self::assertNull( $this->service( SavedBuildHooks::class )->answer(), 'a GET is no form' );
	}

	// The 1.14.0 rotation's ROT-F-201: a save refused, the truck no longer fitting since the review was drawn or the
	// form's nonce expired, sent the customer to My builds, where nothing was saved, and the build they had made was
	// lost. It goes back to the kit's review with the picks it posted, where the review says what does not fit and Save
	// is there again with a fresh nonce. A kit no visitor may see still lands on My builds (S7-1, D-1104).
	public function test_a_save_refused_goes_back_to_the_kits_review_with_the_picks_it_posted(): void {
		wp_set_current_user( $this->ana );
		$trucks = wc_get_product( $this->parts['trucks'] );
		self::assertInstanceOf( \WC_Product::class, $trucks );
		$trucks->update_meta_data( Options::META_SPECS, array( 'axle_width' => '10.0000', 'deck_min' => '9.7500', 'deck_max' => '10.2500', 'baseplate' => 'new_school', 'max_wheel' => '60.0000', 'axle_diameter' => '8.0000', 'set_size' => '1' ) );
		$trucks->save();
		$this->service( SpecIndexer::class )->index( $trucks->get_id() );
		$cases = array(
			'the truck no longer fits' => array( wp_create_nonce( SavedBuildHooks::SAVE ), 'This build could not be saved: a part is missing or no longer fits. Open it in the builder to check it.' ),
			'the nonce expired'        => array( 'stale', 'That form has expired. Try again.' ),
		);
		foreach ( $cases as $case => [ $nonce, $said ] ) {
			$to = (string) $this->post( $this->saveFields( $nonce, 'Mine' ) );
			self::assertSame( array( $said ), self::notices( 'error' ), $case );
			self::assertNotSame( SavedBuildHooks::url(), $to, $case . ': not My builds' );
			self::assertStringStartsWith( (string) get_permalink( $this->kit ), $to, $case . ': the kit\'s builder' );
			parse_str( (string) wp_parse_url( $to, PHP_URL_QUERY ), $query );
			$link = BuildLink::read( $query[ BuildLink::PARAM ] ?? null );
			self::assertSame( 'review', $link->step, $case . ': at the review' );
			self::assertSame( $this->picks(), $link->picks, $case . ': with the picks it posted' );
			self::assertArrayNotHasKey( MyBuildsView::PARAM, $query, $case . ': no build of My builds to update' );
			self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ), $case . ': nothing saved' );
		}

		$kit = wc_get_product( $this->kit );
		self::assertInstanceOf( \WC_Product::class, $kit );
		$kit->set_status( 'private' );
		$kit->save();
		self::assertSame( SavedBuildHooks::url(), $this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ) ) ), 'a kit no visitor may see: My builds' );
		$kit->set_status( 'publish' );
		$kit->save();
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
			'$state = ( new \\' . SaveBuildState::class . '( \\' . Plugin::class . '::container()->get( \\' . SavedBuilds::class . '::class ) ) )->of();' .
			'echo wp_json_encode( array( $before, "" !== $state["nonce"], defined( "DONOTCACHEPAGE" ) && true === DONOTCACHEPAGE ) );',
			array( '--user=1' )
		);
		self::assertSame( 0, $said['code'], $said['err'] );
		self::assertSame( '[false,true,true]', $said['out'], 'not said before, a nonce held, said after' );
	}
}
