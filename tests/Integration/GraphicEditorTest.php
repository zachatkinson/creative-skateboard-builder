<?php
/**
 * The editor on the builder's deck step, its plain form, and the cart while a graphic is placed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\GraphicCartHooks;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use DomainException;

/**
 * Spec: The editor (A2): the editor shows on the deck step where the kit offers a graphic and the deck takes one; a new
 * width keeps the art's centre and scale and checks again; without JavaScript the upload is a plain form and the
 * graphic is placed with Fit to deck; and until A3 a build with a graphic placed is held out of the cart, with the
 * reason in words (D-2154 to D-2156).
 */
final class GraphicEditorTest extends CartTestCase {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic: an 8.5 by 32 in deck's art at 300 DPI. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	public function set_up(): void {
		parent::set_up();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, self::VISITOR );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		$this->graphic( self::TOKEN, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
	}

	public function tear_down(): void {
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		unset( $_GET[ GraphicView::SAID ] );
		$_POST  = array();
		$_FILES = array();
		parent::tear_down();
	}

	public function test_the_editor_shows_on_the_deck_step_where_the_kit_offers_it_and_the_deck_takes_it(): void {
		$editor = $this->editor( $this->parts['deck'] );
		self::assertTrue( $editor['shown'] );
		self::assertSame( $this->kit, $editor['kit'] );
		self::assertSame( $this->parts['deck'], $editor['deck'] );
		self::assertNotFalse( wp_verify_nonce( $editor['nonce'], GraphicAnswers::NONCE ) );
		self::assertFalse( $editor['art']['shown'], 'nothing placed yet' );
		self::assertSame( '', $editor['said'] );
		self::assertFalse( $this->editor( $this->parts['deck'], 'trucks' )['shown'], 'not on another step' );
		self::assertSame( '', $this->editor( $this->parts['deck'], 'trucks' )['nonce'] );
		// Off the deck step it asks the shop nothing, its addresses among them: the state route is held to its queries
		// on every step (D-2160).
		$off    = $this->editor( $this->parts['deck'], 'trucks' );
		self::assertSame( 0, $off['deck'] );
		self::assertSame( array( 'upload' => '', 'place' => '', 'remove' => '' ), $off['routes'] );
		self::assertSame( $this->editor( $this->parts['deck'] )['routes']['upload'], rest_url( 'cbuild/v1/graphics' ), 'on the deck step, its addresses' );
		$this->offer( false );
		self::assertFalse( $this->editor( $this->parts['deck'] )['shown'], 'not where the kit\'s switch is off' );
		$this->offer( true );
		$plain = $this->deck( '8.5000' );
		self::assertFalse( $this->editor( $plain )['shown'], 'not on a deck that takes none' );
	}

	public function test_a_placed_graphic_shows_checked_again_and_a_new_width_keeps_its_centre_and_scale(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Placement::read( '1000,-2000,215900,0' ) ?? self::fail( 'reads' ) );
		$art = $this->editor( $this->parts['deck'] )['art'];
		self::assertTrue( $art['shown'] );
		self::assertSame( '1000,-2000,215900,0', $art['at'] );
		self::assertSame( 300, $art['dpi'] );
		self::assertStringContainsString( '_wpnonce=', $art['src'], 'a signed-in shopper\'s image is read with the REST nonce' );
		$narrow = $this->deck( '7.7500' );
		$this->takes( $narrow );
		$moved = $this->editor( $narrow )['art'];
		self::assertSame( '1000,-2000,215900,0', $moved['at'], 'the centre and the printed width are kept' );
		self::assertSame( 300, $moved['dpi'], 'so the resolution holds' );
		self::assertSame( 196850, $moved['guides']['cut']['width'], 'the guides are the new deck\'s' );
		self::assertSame( array( 'nose', 'tail', 'left', 'right' ), $moved['edges'], 'and the safe area is checked again' );
	}

	public function test_a_placed_graphic_is_drawn_over_the_picture_s_deck_and_on_the_3d_deck_s_underside_on_every_step(): void {
		$deck = wc_get_product( $this->parts['deck'] );
		self::assertNotFalse( $deck );
		$deck->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
		$this->three();
		$plain = $this->view( $this->parts['deck'], 'trucks' );
		self::assertNotContains( 'graphic-1', array_column( $plain['picture']['board']['layers'], 'key' ), 'nothing placed, nothing drawn' );
		self::assertSame( array( '' ), array_values( array_unique( array_column( $plain['picture']['board']['layers'], 'inner' ) ) ), 'no layer\'s image has a place of its own' );
		self::assertNull( $plain['scene']['deck']['art'] );
		// On the deck step, where the editor is, the layer waits with no image for the editor's script to fill.
		$waiting = $this->view( $this->parts['deck'], 'deck' );
		$empty   = array_values( array_filter( $waiting['picture']['board']['layers'], static fn( array $layer ): bool => 'graphic-1' === $layer['key'] ) );
		self::assertSame( array( '', 0, 0, '' ), array( $empty[0]['src'] ?? null, $empty[0]['width'] ?? null, $empty[0]['height'] ?? null, $empty[0]['inner'] ?? null ) );
		self::assertNull( $waiting['scene']['deck']['art'], 'and the 3D deck keeps its own underside' );
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Placement::read( '1000,-2000,215900,90' ) ?? self::fail( 'reads' ) );
		$art = $this->editor( $this->parts['deck'] )['art'];
		$cut = $art['guides']['cut'];
		foreach ( array( 'deck', 'trucks', 'review' ) as $step ) {
			$view   = $this->view( $this->parts['deck'], $step );
			$layers = $view['picture']['board']['layers'];
			$keys   = array_column( $layers, 'key' );
			$at     = array_search( 'graphic-1', $keys, true );
			self::assertSame( array_search( 'deck-1', $keys, true ) + 1, $at, "over the deck's layer on the {$step} step" );
			$deck  = $layers[ $at - 1 ];
			$layer = $layers[ $at ];
			self::assertStringContainsString( 'cbuild-board__layer--graphic', $layer['classes'] );
			self::assertStringStartsWith( $deck['style'] . ';--cbuild-mask:url("', $layer['style'], 'in the deck\'s box, cut by its outline' );
			self::assertSame( array( $art['src'], 2550, 9600 ), array( $layer['src'], $layer['width'], $layer['height'] ) );
			self::assertSame( LayerPlace::of( 1000 - 107950 + intdiv( $cut['width'], 2 ), -2000 - intdiv( $art['place']['height'], 2 ) + intdiv( $cut['height'], 2 ), 215900, $art['place']['height'], $cut['width'], $cut['height'] ) . ';rotate:90deg', $layer['inner'], 'placed on the cut line as the server placed it' );
			self::assertSame( $art['src'], $view['scene']['deck']['texture']['bottom'], 'the 3D deck\'s underside' );
			self::assertSame( $art['place'], $view['scene']['deck']['art'] );
		}
		self::assertSame( $art['styles']['deck'], $layer['inner'], 'the editor\'s answer carries the same place' );
	}

	public function test_without_the_script_an_upload_is_placed_with_fit_to_deck_and_the_shopper_sent_back(): void {
		$back = home_url( '/build/?cbuild%5Bdeck%5D=' . $this->parts['deck'] );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( $back, $this->sent(), 'back to the build, 303' );
		$kept = WC()->session->get( GraphicKeys::PLACED );
		self::assertIsArray( $kept );
		self::assertSame( '0,0,215900,0', $kept[ $this->kit ]['at'] ?? null, 'fitted to the 8.5 by 32 in deck\'s cut line' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'remove' ) );
		self::assertSame( $back, $this->sent() );
		self::assertSame( array(), WC()->session->get( GraphicKeys::PLACED ), 'Remove graphic takes it off' );
	}

	public function test_a_refused_plain_upload_comes_back_with_its_code_and_the_editor_says_it(): void {
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_missing', $back ), $this->sent() );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), null, 'stale' );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_no_session', $back ), $this->sent(), 'a form whose nonce is stale does nothing' );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		$_GET[ GraphicView::SAID ] = 'cbuild_graphic_missing';
		self::assertNotSame( '', $this->editor( $this->parts['deck'] )['said'] );
		$_GET[ GraphicView::SAID ] = 'not_a_code';
		self::assertSame( '', $this->editor( $this->parts['deck'] )['said'] );
	}

	public function test_a_form_sent_elsewhere_is_left_alone(): void {
		$this->send( 'https://elsewhere.example/', array( 'cbuild_graphic_ask' => 'remove' ) );
		self::assertSame( home_url( '/' ), $this->sent(), 'never sent off the site' );
		$_POST = array();
		self::assertNull( $this->redirected(), 'no form, no redirect' );
	}

	public function test_a_build_with_a_graphic_placed_is_held_out_of_the_cart_in_words(): void {
		$this->service( GraphicCartHooks::class )->register();
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$answer = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertGreaterThanOrEqual( 400, $answer->get_status() );
		self::assertStringContainsString( 'This shop can\'t take orders for your own graphic yet.', html_entity_decode( (string) wp_json_encode( $answer->get_data() ), ENT_QUOTES ) );
		self::assertSame( array(), self::builds() );
		$this->service( ArtPlacing::class )->remove( $this->kit );
		$added = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertSame( 201, $added->get_status(), 'with the graphic removed it is added' );
		$this->offer( false );
		self::assertFalse( $this->service( ArtPlacing::class )->holds( $this->kit ), 'a kit that offers none holds nothing' );
	}

	/**
	 * The builder's view of a build with a deck, at a step.
	 *
	 * @param int    $deck The deck picked.
	 * @param string $step The step shown.
	 * @return array<string, mixed>
	 */
	private function view( int $deck, string $step ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( array( 'deck' => $deck ), null, $step ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		return $shown['view'];
	}

	/**
	 * Turn the kit's 3D view on.
	 */
	private function three(): void {
		$kit = wc_get_product( $this->kit );
		self::assertNotFalse( $kit );
		$settings            = json_decode( (string) $kit->get_meta( Options::META_KIT_SETTINGS ), true );
		$settings            = is_array( $settings ) ? $settings : array( 'schema_version' => 1 );
		$settings['view_3d'] = true;
		$kit->update_meta_data( Options::META_KIT_SETTINGS, (string) wp_json_encode( $settings ) );
		$kit->save();
	}

	/**
	 * The editor's part of the view, for a build with a deck at a step.
	 *
	 * @param int    $deck The deck picked.
	 * @param string $step The step shown.
	 * @return array<string, mixed>
	 */
	private function editor( int $deck, string $step = 'deck' ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( array( 'deck' => $deck ), null, $step ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		self::assertIsArray( $shown['view']['graphic'] ?? null );
		return $shown['view']['graphic'];
	}

	/**
	 * Send the plain form.
	 *
	 * @param string                $back   Where it comes back to.
	 * @param array<string, string> $fields Its other fields.
	 * @param string|null           $file   The file sent, or null for none.
	 * @param string|null           $nonce  The nonce, or null for a good one.
	 */
	private function send( string $back, array $fields, ?string $file = null, ?string $nonce = null ): void {
		$_POST  = $fields + array(
			'cbuild_graphic_back' => $back,
			'cbuild_graphic_kit'  => (string) $this->kit,
			'cbuild_graphic_deck' => (string) $this->parts['deck'],
			'_wpnonce'            => $nonce ?? wp_create_nonce( GraphicAnswers::NONCE ),
		);
		$_FILES = null === $file ? array() : array(
			GraphicForm::FILE => array(
				'name'     => 'deck.png',
				'type'     => 'image/png',
				'tmp_name' => $file,
				'error'    => UPLOAD_ERR_OK,
				'size'     => (int) filesize( $file ),
			),
		);
	}

	/**
	 * Where the form sent the shopper.
	 */
	private function sent(): string {
		$to = $this->redirected();
		self::assertNotNull( $to );
		return $to;
	}

	/**
	 * Where the form's answer redirects, caught before it exits; null where it does not.
	 */
	private function redirected(): ?string {
		$catch = static function ( string $location, int $status ): never {
			throw new DomainException( $status . ' ' . $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught by the test.
		};
		add_filter( 'wp_redirect', $catch, 10, 2 );
		try {
			$this->service( GraphicForm::class )->answer();
		} catch ( DomainException $redirect ) {
			[ $status, $location ] = explode( ' ', $redirect->getMessage(), 2 );
			self::assertSame( '303', $status );
			return $location;
		} finally {
			remove_filter( 'wp_redirect', $catch, 10 );
		}
		return null;
	}
}
