<?php
/**
 * The editor's plain form: an upload without the script, and each way it is refused.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\FolderDiskSpace;
use CreativeBranding\SkateboardBuilder\Adapter\PhpSentFiles;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Front\OverflowedUpload;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;
use DomainException;
use RuntimeException;

/**
 * Spec: The editor (A2): without JavaScript the upload is a plain form and the graphic is placed with Fit to deck, the
 * shopper sent back to the editor; a refused upload comes back with its code, and a form from another site, past the
 * rate limit, over the host's limits or for a kit or deck that takes none keeps nothing (D-2155, D-2230).
 */
final class GraphicPlainFormTest extends CartTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\EditsAGraphic;

	public function test_without_the_script_an_upload_is_placed_with_fit_to_deck_and_the_shopper_sent_back(): void {
		$back = home_url( '/build/?cbuild%5Bdeck%5D=' . $this->parts['deck'] );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( $back . '#cbuild-graphic', $this->sent(), 'back to the build\'s editor, 303 (UX-5, D-2257)' );
		$kept = WC()->session->get( GraphicKeys::PLACED );
		self::assertIsArray( $kept );
		self::assertSame( '0,0,215900,0', $kept[ $this->kit ]['at'] ?? null, 'fitted to the 8.5 by 32 in deck\'s cut line' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'remove' ) );
		self::assertSame( $back . '#cbuild-graphic', $this->sent() );
		self::assertSame( array(), WC()->session->get( GraphicKeys::PLACED ), 'Remove graphic takes it off' );
	}

	public function test_a_refused_plain_upload_comes_back_with_its_code_and_the_editor_says_it(): void {
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_missing', $back ) . '#cbuild-graphic', $this->sent() );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), null, 'stale' );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_nonce', $back ) . '#cbuild-graphic', $this->sent(), 'a form whose nonce is stale does nothing, and says to reload (D-2229)' );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		$_GET[ GraphicView::SAID ] = 'cbuild_graphic_missing';
		self::assertNotSame( '', $this->editor( $this->parts['deck'] )['said'] );
		$_GET[ GraphicView::SAID ] = 'not_a_code';
		self::assertSame( '', $this->editor( $this->parts['deck'] )['said'] );
	}

	// Spec review S5: the plain form goes through the builder's rate limit too; past it the shopper comes back with
	// its code, nothing is done, and the editor says to wait.
	public function test_a_plain_form_past_the_builders_rate_limit_comes_back_saying_so_and_does_nothing(): void {
		update_option( Options::SETTINGS, array( 'rate_limit' => BuildTerms::RATE_MIN ) );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.20'; // Put back by the test case's tear_down (ALL-L2-6).
		$back                   = home_url( '/build/' );
		$this->inOneWindow();
		for ( $sent = 1; $sent <= BuildTerms::RATE_MIN; ++$sent ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'remove' ) );
			self::assertSame( $back . '#cbuild-graphic', $this->sent(), 'form ' . $sent );
		}
		// The removes before it found nothing placed and wrote nothing, which the refused upload must leave as it is.
		$placed = WC()->session->get( GraphicKeys::PLACED );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		// The wait the limit gives, carried in the address as the route's 429 carries it (COH-B-7, D-2275).
		$to = $this->sent();
		parse_str( (string) wp_parse_url( $to, PHP_URL_QUERY ), $query );
		$wait = (int) ( $query[ GraphicView::WAIT ] ?? 0 );
		self::assertGreaterThan( 0, $wait );
		self::assertLessThanOrEqual( MINUTE_IN_SECONDS, $wait );
		self::assertSame( add_query_arg( array( GraphicView::SAID => GraphicForm::LIMITED, GraphicView::WAIT => $wait ), $back ) . '#cbuild-graphic', $to );
		self::assertNull( $placed );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ), 'nothing placed' );
		self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), 'the set-up graphic alone' );
		$_GET[ GraphicView::SAID ] = GraphicForm::LIMITED;
		$_GET[ GraphicView::WAIT ] = '17';
		self::assertSame( BuildArguments::tooMany( 17 ), $this->editor( $this->parts['deck'] )['said'], 'the wait it was given' );
		$_GET[ GraphicView::WAIT ] = '0';
		self::assertSame( BuildArguments::tooMany( MINUTE_IN_SECONDS ), $this->editor( $this->parts['deck'] )['said'], 'a minute where none is given' );
		$_GET[ GraphicView::WAIT ] = '999999';
		self::assertSame( BuildArguments::tooMany( HOUR_IN_SECONDS ), $this->editor( $this->parts['deck'] )['said'], 'an hour at most, whatever the address says' );
		unset( $_GET[ GraphicView::WAIT ] );
	}

	// D-2493, D-2547: the plain form comes back with the free space's own code, and the editor says it.
	public function test_a_plain_upload_the_disk_has_no_room_for_comes_back_saying_so_and_keeps_nothing(): void {
		$uploads = $this->service( GraphicUploads::class );
		$back    = home_url( '/build/' );
		try {
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'strlen' ) ) );
			$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
			$sent = $this->sent();
		} finally {
			$this->container()->set( GraphicUploads::class, $uploads );
		}
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_space', $back ) . '#cbuild-graphic', $sent );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), 'the set-up graphic alone' );
		$_GET[ GraphicView::SAID ] = 'cbuild_graphic_space';
		self::assertSame( SpaceWords::refused(), $this->editor( $this->parts['deck'] )['said'] );
	}

	// #294 (D-2731): without the script too, a site with no editor that saves the type sends the shopper back told the
	// shop can't take the graphic, not to try again later.
	public function test_a_plain_upload_no_editor_can_save_comes_back_saying_the_shop_cant_take_it(): void {
		add_filter( 'wp_image_editors', '__return_empty_array' );
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_no_editor', $back ) . '#cbuild-graphic', $this->sent() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		$_GET[ GraphicView::SAID ] = 'cbuild_graphic_no_editor';
		self::assertSame( EditorWords::refused(), $this->editor( $this->parts['deck'] )['said'] );
	}

	// The 1.11.0 release audit's P-5 (D-3556): a failure the shopper can't help, here WordPress refusing to keep the
	// graphic's record, is logged and sends the shopper back to the editor told to try again, not to an error page.
	public function test_a_plain_upload_that_fails_is_logged_and_comes_back_saying_try_again(): void {
		LogCollector::$entries = array();
		$fail = static function (): never {
			throw new RuntimeException( 'The database went away.' );
		};
		add_filter( 'wp_insert_post_data', $fail );
		$back = home_url( '/build/' );
		try {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
			$sent = $this->sent();
		} finally {
			remove_filter( 'wp_insert_post_data', $fail );
		}
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_unavailable', $back ) . '#cbuild-graphic', $sent );
		$logged = array_values( array_filter( LogCollector::$entries, static fn( array $entry ): bool => 'The graphic form could not answer.' === $entry['message'] ) );
		self::assertCount( 1, $logged );
		self::assertSame( RuntimeException::class, $logged[0]['context']['class'] ?? null );
		$_GET[ GraphicView::SAID ] = 'cbuild_unavailable';
		self::assertSame( 'The builder could not answer just now. Try again in a moment.', $this->editor( $this->parts['deck'] )['said'] );
	}

	public function test_a_plain_upload_for_a_kit_whose_switch_is_off_is_refused_and_keeps_nothing(): void {
		$this->offer( false );
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_off', $back ) . '#cbuild-graphic', $this->sent() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), 'the set-up graphic alone' );
	}

	// ALL-C-1 (D-2391): a deck that can't take the graphic, one that no longer takes one, or a stale ID the form names,
	// is refused before the file is kept or counted against the hour, and the editor says why, where the shopper was
	// sent back with nothing placed and nothing said.
	public function test_a_plain_upload_for_a_deck_that_cannot_take_it_keeps_and_counts_nothing_and_says_so(): void {
		update_option( Options::SETTINGS, array( 'graphic_hourly' => 1 ) );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.31'; // Put back by the test case's tear_down (ALL-L2-6).
		$back                   = home_url( '/build/' );
		$plain                  = $this->deck( '8.5000' );
		foreach ( array( 'a deck that takes none' => $plain, 'an ID that is no deck' => $this->parts['trucks'] ) as $case => $deck ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'upload', 'cbuild_graphic_deck' => (string) $deck ), LayerFiles::draw( 255, 960, false ) );
			self::assertSame( add_query_arg( GraphicView::SAID, GraphicForm::NO_DECK, $back ) . '#' . BuilderAnchors::GRAPHIC, $this->sent(), $case );
			self::assertNull( WC()->session->get( GraphicKeys::PLACED ), $case . ': nothing placed' );
			self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), $case . ': the set-up graphic alone' );
		}
		$_GET[ GraphicView::SAID ] = GraphicForm::NO_DECK;
		self::assertSame( 'This deck can\'t take your own graphic now. Choose another deck, then upload your image again.', $this->editor( $this->parts['deck'] )['said'] );
		// Neither refusal was counted: the hour's one upload is still the shopper's.
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( $back . '#' . BuilderAnchors::GRAPHIC, $this->sent(), 'the one upload the hour allows is placed' );
	}

	// Audit #12 (D-2230): the plain form reads only a file PHP received with the request.
	public function test_a_plain_upload_php_did_not_receive_is_refused_as_missing(): void {
		$this->container()->set( SentFiles::class, new PhpSentFiles() );
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_missing', $back ) . '#cbuild-graphic', $this->sent() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
	}

	// Audit SEC-1 (D-2270): a visitor's nonce is the same for every visitor, so the form is taken only from the shop's
	// own pages. Another site's form, with a good nonce and the shopper's cookie, keeps nothing and places nothing.
	public function test_a_plain_form_from_another_site_keeps_nothing_whatever_its_nonce(): void {
		$back = home_url( '/build/' );
		$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$from = array(
			'a cross-site fetch'                   => array( 'HTTP_SEC_FETCH_SITE' => 'cross-site' ),
			'a same-site fetch'                    => array( 'HTTP_SEC_FETCH_SITE' => 'same-site' ),
			'another origin'                       => array( 'HTTP_ORIGIN' => 'https://attacker.example' ),
			'another origin with the shop referer' => array( 'HTTP_ORIGIN' => 'https://attacker.example', 'HTTP_REFERER' => home_url( '/build/' ) ),
			'the shop\'s host on another port'     => array( 'HTTP_ORIGIN' => 'http://' . $host . ':1' ),
			'a null origin from elsewhere'         => array( 'HTTP_ORIGIN' => 'null', 'HTTP_REFERER' => 'https://attacker.example/page' ),
			'nothing to say where'                 => array(),
		);
		foreach ( $from as $case => $headers ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
			unset( $_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER'] );
			foreach ( $headers as $name => $value ) {
				$_SERVER[ $name ] = $value;
			}
			self::assertSame( add_query_arg( GraphicView::SAID, GraphicAnswers::STALE, $back ) . '#cbuild-graphic', $this->sent(), $case );
			self::assertNull( WC()->session->get( GraphicKeys::PLACED ), $case . ': nothing placed' );
			self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), $case . ': the set-up graphic alone' );
		}
		// The shop's own page, said by its origin or, where a browser sends no origin, its referer, is taken.
		foreach ( array( array( 'HTTP_ORIGIN' => untrailingslashit( home_url( '/' ) ) ), array( 'HTTP_ORIGIN' => 'null', 'HTTP_REFERER' => home_url( '/build/' ) ) ) as $headers ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'remove' ) );
			unset( $_SERVER['HTTP_SEC_FETCH_SITE'] );
			foreach ( $headers as $name => $value ) {
				$_SERVER[ $name ] = $value;
			}
			self::assertSame( $back . '#cbuild-graphic', $this->sent() );
		}
	}

	public function test_a_form_sent_elsewhere_is_left_alone(): void {
		$this->send( 'https://elsewhere.example/', array( 'cbuild_graphic_ask' => 'remove' ) );
		self::assertSame( home_url( '/' ) . '#cbuild-graphic', $this->sent(), 'never sent off the site' );
		$_POST = array();
		self::assertNull( $this->redirected(), 'no form, no redirect' );
	}

	// Audit #4, spec review S2 (D-2222): the host's limit is the shop's where it is lower, and a file over it is said to
	// be too large, not missing: over upload_max_filesize PHP records UPLOAD_ERR_INI_SIZE, and over post_max_size it
	// empties the request, which the form's marked address still names.
	public function test_a_file_over_the_hosts_limits_is_said_to_be_too_large_in_the_hosts_size(): void {
		$host = static fn(): int => 2097152;
		add_filter( 'upload_size_limit', $host );
		try {
			self::assertSame( 2097152, $this->service( GraphicTerms::class )->limits()->bytes );
			$back = (string) get_permalink( $this->kit );
			$this->send( $back, array( GraphicForm::ASK => 'upload' ) );
			$_FILES = array(
				GraphicForm::FILE => array(
					'name'     => 'deck.png',
					'type'     => '',
					'tmp_name' => '',
					'error'    => UPLOAD_ERR_INI_SIZE,
					'size'     => 0,
				),
			);
			self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_bytes', $back ) . '#cbuild-graphic', $this->sent() );

			$_POST                     = array();
			$_FILES                    = array();
			$_GET[ OverflowedUpload::SENT ] = '1';
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$_SERVER['CONTENT_LENGTH'] = '52428800';
			$_SERVER['REQUEST_URI']    = '/kit/?cbuild%5Bdeck%5D=' . $this->parts['deck'] . '&' . OverflowedUpload::SENT . '=1';
			$to                        = $this->sent();
			self::assertStringContainsString( GraphicView::SAID . '=cbuild_graphic_bytes', $to );
			self::assertStringNotContainsString( OverflowedUpload::SENT, $to, 'the mark is not carried back' );
			$_GET[ GraphicView::SAID ] = 'cbuild_graphic_bytes';
			self::assertSame( 'This file is over 2 MB. Save a smaller copy and upload that.', $this->editor( $this->parts['deck'] )['said'], 'in the host\'s size' );

			unset( $_GET[ OverflowedUpload::SENT ] );
			self::assertNull( $this->redirected(), 'an emptied POST to any other address is not the form\'s' );
		} finally {
			remove_filter( 'upload_size_limit', $host );
			unset( $_GET[ OverflowedUpload::SENT ], $_SERVER['CONTENT_LENGTH'] );
			$_SERVER['REQUEST_METHOD'] = 'GET';
		}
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
		// Sent from the shop's own page, as a browser says (D-2270).
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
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
