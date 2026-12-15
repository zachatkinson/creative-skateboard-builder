<?php
/**
 * The graphics route's answers: who reads a graphic, what an upload needs, and a failure.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\PhpSentFiles;
use CreativeBranding\SkateboardBuilder\Adapter\WpGraphicImages;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use RuntimeException;
use WP_REST_Request;

/**
 * Spec: Your own graphic, Uploads (A1). A graphic is read by its owner and staff and by no one else; an upload needs
 * its nonce, the kit's switch and a file PHP received; a sixth replaces the oldest; a failed save leaves nothing and
 * is logged by its code (D-2100, D-2102, D-2104).
 */
final class GraphicRouteTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\UploadsGraphics;

	public function test_its_owner_and_staff_read_it_and_anyone_else_is_told_it_is_not_there(): void {
		$taken = $this->upload( $this->copy( 'plain.png' ) );
		self::assertAnswered( 201, $taken );
		$token = (string) $taken->get_data()['token'];
		$owner = (string) WC()->session->get( GraphicKeys::SESSION );

		$read = $this->ask( 'GET', $token );
		self::assertAnswered( 200, $read );
		self::assertStringStartsWith( "\x89PNG", $this->streamed( $read, $token ) );
		$headers = $read->get_headers();
		self::assertSame( 'image/png', $headers['Content-Type'] ?? null );
		self::assertSame( 'nosniff', $headers['X-Content-Type-Options'] ?? null );
		self::assertSame( 'inline; filename="' . $token . '.png"', $headers['Content-Disposition'] ?? null );
		self::assertSame( 'private, no-store', $headers['Cache-Control'] ?? null );
		// A4's routes audit, F5 (D-2711): the file is the shopper's, so it is sent sandboxed with nothing it may load,
		// whichever size is asked for: an SVG or an HTML file passed off as an image runs nothing at the shop's origin.
		self::assertSame( "default-src 'none'; sandbox", $headers['Content-Security-Policy'] ?? null );
		$view = new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . $token );
		$view->set_param( 'size', 'view' );
		$viewed = self::dispatched( $view );
		self::assertAnswered( 200, $viewed, 'its display copy' );
		self::assertSame( "default-src 'none'; sandbox", $viewed->get_headers()['Content-Security-Policy'] ?? null, 'its display copy' );
		self::assertSame( 'nosniff', $viewed->get_headers()['X-Content-Type-Options'] ?? null, 'its display copy' );

		self::visitor( null );
		self::assertAnswered( 404, $this->ask( 'GET', $token ), 'another visitor' );
		WC()->session->set( GraphicKeys::SESSION, null );
		self::assertAnswered( 404, $this->ask( 'GET', $token ), 'a request with no session' );
		wp_set_current_user( self::factory()->user->create( array( 'user_email' => 'shopper+3@example.com' ) ) );
		self::assertAnswered( 404, $this->ask( 'GET', $token ), 'another account' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		self::assertAnswered( 200, $this->ask( 'GET', $token ), 'staff read it' );
		self::assertAnswered( 404, $this->ask( 'DELETE', $token ), 'staff do not delete it' );

		wp_set_current_user( 0 );
		self::visitor( $owner );
		self::assertAnswered( 403, $this->ask( 'DELETE', $token, '' ), 'no nonce' );
		self::assertAnswered( 204, $this->ask( 'DELETE', $token ) );
		self::assertAnswered( 404, $this->ask( 'GET', $token ) );
		self::assertFileDoesNotExist( self::stored( $token . '.png' ) );
		self::assertSame( 0, self::records() );
	}

	public function test_an_upload_without_the_nonce_is_refused_and_one_with_it_queues_the_retention(): void {
		self::assertSame( 'cbuild_graphic_nonce', $this->upload( $this->copy( 'plain.png' ), 'plain.png', '' )->get_data()['code'] ?? null );
		self::assertSame( 0, self::records() );
		self::assertFalse( as_has_scheduled_action( GraphicJobs::PURGE, null, Upkeep::GROUP ) );
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.jpg' ) ) );
		self::assertTrue( as_has_scheduled_action( GraphicJobs::PURGE, null, Upkeep::GROUP ), 'the daily retention, from the first upload' );
	}

	public function test_a_sixth_upload_replaces_the_oldest(): void {
		$tokens = array();
		for ( $upload = 1; $upload <= 6; ++$upload ) {
			$tokens[] = (string) $this->upload( $this->copy( 'plain.png' ) )->get_data()['token'];
		}
		self::assertSame( 5, self::records() );
		self::assertAnswered( 404, $this->ask( 'GET', $tokens[0] ), 'the oldest' );
		foreach ( array_slice( $tokens, 1 ) as $kept ) {
			self::assertAnswered( 200, $this->ask( 'GET', $kept ) );
		}
		self::assertFileDoesNotExist( self::stored( $tokens[0] . '.png' ) );
	}

	// Audit #12 (D-2230): with PHP's own record, a file the request's record names that PHP did not receive is no file.
	public function test_a_file_php_did_not_receive_with_the_request_is_refused_as_missing(): void {
		$this->container()->set( SentFiles::class, new PhpSentFiles() );
		$refused = $this->upload( $this->copy( 'plain.png' ) );
		self::assertAnswered( 400, $refused );
		self::assertSame( 'cbuild_graphic_missing', $refused->get_data()['code'] ?? null );
		self::assertSame( 0, self::records() );
	}

	// The release audit's UPD-6 (D-2277): a site with no image editor for the type is the site's fault, not the file's.
	// From 1.10.0 (#294, D-2731) it is said as the shop unable to take the graphic at all, with no Retry-After, since
	// trying again later would be refused the same.
	public function test_a_site_with_no_image_editor_leaves_no_file_and_no_record_and_says_it_is_the_shops(): void {
		add_filter( 'wp_image_editors', '__return_empty_array' );
		$refused = $this->upload( $this->copy( 'plain.png' ) );
		self::assertAnswered( 503, $refused );
		self::assertSame( 'cbuild_graphic_no_editor', $refused->get_data()['code'] ?? null );
		self::assertSame( 'This shop can\'t save this type of image right now. Try another type of image, or contact the shop.', $refused->get_data()['message'] ?? null );
		self::assertArrayNotHasKey( 'Retry-After', $refused->get_headers() );
		self::assertSame( 0, self::records() );
		// The folder's own files, with its key's mark from 1.10.0 (D-2705), and no graphic's.
		self::assertSame( array( '.htaccess', 'index.php', 'name-key.txt', 'web.config' ), self::files() );
	}

	// Audit #6 (D-2224): the editor's failure is said in the shop's log, by its code alone, never the file or who sent it.
	public function test_the_editors_failure_is_logged_by_its_code_alone(): void {
		add_filter( 'wp_image_editors', '__return_empty_array' );
		$logger = new FakeLogger();
		$from   = $this->copy( 'plain.png' );
		$to     = get_temp_dir() . 'cbuild-graphic-test.png';
		self::assertNull( ( new WpGraphicImages( $logger ) )->encode( $from, $to, GraphicType::Png, array() ) );
		self::assertFileDoesNotExist( $to );
		self::assertSame(
			array(
				array(
					'level'   => Logger::WARNING,
					'message' => 'The image editor could not save a shopper\'s graphic.',
					'context' => array( 'why' => 'image_no_editor' ),
				),
			),
			$logger->lines
		);
		self::assertSame( array( 'graphic_editor_image_no_editor' => true ), $logger->keys );
		remove_filter( 'wp_image_editors', '__return_empty_array' );
		// A4's routes audit, F3 (D-2709): an editor that throws as it saves is logged by the class it threw, never by what
		// it said, which may name a path, and once an hour however its message changes. GD's save asks this filter; it
		// throws only while `EditorSave` holds the quality, so from inside the save, as the graphics' list keeps no editor
		// but WordPress's own (D-2100) and the editor's load asks the filter too.
		$said   = '';
		$throws = static function ( mixed $formats ) use ( &$said ): mixed {
			if ( has_filter( 'wp_editor_set_quality' ) ) {
				throw new RuntimeException( $said ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- a test's message, never shown.
			}
			return $formats;
		};
		add_filter( 'image_editor_output_format', $throws );
		$logger = new FakeLogger();
		foreach ( array( '/tmp/x-secret', '/tmp/x-secret-2' ) as $said ) {
			self::assertNull( ( new WpGraphicImages( $logger ) )->encode( $this->copy( 'plain.png' ), $to, GraphicType::Png, array() ) );
			self::assertFileDoesNotExist( $to );
		}
		remove_filter( 'image_editor_output_format', $throws );
		self::assertCount( 1, $logger->lines, 'one line, however the message changes' );
		self::assertStringNotContainsString( 'x-secret', (string) wp_json_encode( $logger->lines ) . implode( ' ', array_keys( $logger->keys ) ) );
		self::assertSame( array( 'why' => 'threw_RuntimeException' ), $logger->lines[0]['context'] );
	}

	public function test_an_upload_for_a_kit_whose_switch_is_off_or_no_kit_is_not_there(): void {
		$hidden = self::graphicKit();
		wp_update_post(
			array(
				'ID'            => $hidden,
				'post_password' => 'secret',
			)
		);
		$plain = new \WC_Product_Simple();
		$plain->set_name( 'Not a kit' );
		$plain->set_status( 'publish' );
		$plain->update_meta_data( Options::META_KIT_SETTINGS, '{"schema_version":1,"own_graphic":true}' );
		// The DRY/SOLID audit's COH-B4-8 (D-2287): the kit is the route's argument, as the placement's is, so none, or one
		// that is no ID, is refused by its schema before anything is read.
		foreach ( array( 'none sent' => null, 'zero' => 0, 'not a number' => 'x' ) as $case => $kit ) {
			$refused = $this->upload( $this->copy( 'plain.png' ), 'graphic.png', null, $kit, null === $kit );
			self::assertAnswered( 400, $refused, $case );
			self::assertSame( null === $kit ? 'rest_missing_callback_param' : 'rest_invalid_param', $refused->get_data()['code'] ?? null, $case );
		}
		$cases = array(
			'switch off'                      => self::graphicKit( false ),
			'no such product'                 => 999999,
			// The release audit's SEC-6 (D-2282): a kit a visitor can't see takes no upload, as the state route says.
			'a draft kit'                     => self::graphicKit( true, 'draft' ),
			'a private kit'                   => self::graphicKit( true, 'private' ),
			'a kit behind a password'         => $hidden,
			'a product that is no kit'        => $plain->save(),
		);
		foreach ( $cases as $case => $kit ) {
			$refused = $this->upload( $this->copy( 'plain.png' ), 'graphic.png', null, $kit );
			self::assertAnswered( 404, $refused, $case );
			self::assertSame( 'cbuild_graphic_off', $refused->get_data()['code'] ?? null, $case );
		}
		self::assertNull( WC()->session->get( GraphicKeys::SESSION ), 'no session is given for it' );
		self::assertSame( 0, self::records() );
	}

	// The DRY/SOLID audit's COH-B4-17 (D-2284): a failure the graphics routes did not expect is answered as the state
	// route answers one, `cbuild_unavailable`, and logged once an hour by its class and code, never its message.
	public function test_a_failure_the_graphics_route_did_not_expect_is_answered_unavailable_and_logged_once(): void {
		$broken = static function (): never {
			throw new \RuntimeException( 'no row for shopper+1@example.com', 28 );
		};
		add_filter( 'cbuild_graphic_limits', $broken );
		\CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries = array();
		try {
			$first  = $this->upload( $this->copy( 'plain.png' ) );
			$second = $this->upload( $this->copy( 'plain.png' ) );
		} finally {
			remove_filter( 'cbuild_graphic_limits', $broken );
		}
		foreach ( array( $first, $second ) as $answer ) {
			self::assertAnswered( 500, $answer );
			self::assertSame( 'cbuild_unavailable', $answer->get_data()['code'] ?? null );
		}
		$entries = array_values( array_filter( \CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries, static fn( array $entry ): bool => 'The graphics route could not answer.' === $entry['message'] ) );
		self::assertCount( 1, $entries, 'logged once' );
		self::assertSame( array( \RuntimeException::class, 28 ), array( $entries[0]['context']['class'] ?? null, $entries[0]['context']['code'] ?? null ) );
		self::assertStringNotContainsString( 'example.com', (string) wp_json_encode( $entries[0] ), 'the message stays out of the log' );
		self::assertSame( 0, self::records() );
	}
}
