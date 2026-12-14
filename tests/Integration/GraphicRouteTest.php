<?php
/**
 * The graphics' route, on WordPress and WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\FolderDiskSpace;
use CreativeBranding\SkateboardBuilder\Adapter\PhpSentFiles;
use CreativeBranding\SkateboardBuilder\Adapter\WpGraphicImages;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\GraphicBody;
use CreativeBranding\SkateboardBuilder\Rest\GraphicRoute;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\SrgbFile;
use CreativeBranding\SkateboardBuilder\Support\SrgbProfile;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\ReceivedFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\InOneWindow;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnGdEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnImagickEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\ServesGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\StoredGraphics;
use RuntimeException;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Spec: Your own graphic, Uploads (A1). The hostile files are each refused or neutralised, with GD alone and with
 * Imagick alone; a graphic is read by its owner and staff and by no one else; a sixth replaces the oldest; a failed
 * save leaves nothing (D-2100, D-2102, D-2104).
 */
final class GraphicRouteTest extends IntegrationTestCase {

	use GraphicKit;
	use StoredGraphics;
	use ServesGraphics;
	use InOneWindow;

	/**
	 * The kit the uploads are for, its switch on.
	 */
	private int $kit = 0;

	private const FIXTURES = __DIR__ . '/../Fixtures/graphics/';

	/**
	 * The files this test made, deleted after it.
	 *
	 * @var list<string>
	 */
	private array $made = array();

	public function set_up(): void {
		parent::set_up();
		// A test's copy of a fixture is never in PHP's record of the request's uploads: it is counted as sent (D-2230).
		$this->container()->set( SentFiles::class, new ReceivedFiles() );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
		// A REST server of the test's own: WordPress's test case keeps one for the run, and each test that fires
		// `rest_api_init` registers every route on it again. In one random order a route held some 24 copies of its
		// handlers and one get_routes() took 96 MB, past the 36 MB the memory test leaves (D-2443). This class registers
		// the route it reaches itself.
		$GLOBALS['wp_rest_server'] = null;
		rest_get_server();
		$this->service( GraphicRoute::class )->register();
		// Every route's answers kept out of caches by one filter (D-2287).
		$this->service( \CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers::class )->register();
		$this->restRoutes();
		// The test's output has begun, so WooCommerce's cookie cannot be sent; the session is kept all the same.
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->initialize_session();
		self::visitor( null );
		self::empty();
		$this->kit = self::graphicKit();
		// The capture `streamed()` opens is kept (PERF-9, D-2301).
		$this->keepBuffers();
	}

	public function tear_down(): void {
		$this->releaseBuffers();
		$this->container()->set( SentFiles::class, new PhpSentFiles() );
		foreach ( $this->made as $file ) {
			wp_delete_file( $file );
		}
		wp_set_current_user( 0 );
		self::empty();
		parent::tear_down();
	}

	/**
	 * Delete the graphics' folder, which the database's rollback does not reach.
	 */
	private static function empty(): void {
		foreach ( glob( self::folder() . '/{,.}[!.]*', GLOB_BRACE ) ?: array() as $file ) {
			wp_delete_file( $file );
		}
		if ( is_dir( self::folder() ) ) {
			rmdir( self::folder() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- The test's own folder, emptied.
		}
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function editors(): iterable {
		yield 'GD alone' => array( 'WP_Image_Editor_GD' );
		yield 'Imagick alone' => array( 'WP_Image_Editor_Imagick' );
		// #294 (D-2730): an image plugin's own editor in the place of WordPress's, as on the demo.
		yield 'a plugin\'s GD in its place' => array( OwnGdEditor::class );
		yield 'a plugin\'s Imagick in its place' => array( OwnImagickEditor::class );
	}

	/**
	 * @dataProvider editors
	 *
	 * @param string $editor The one editor offered.
	 */
	public function test_each_hostile_file_is_refused_or_saved_again_without_what_it_hid( string $editor ): void {
		add_filter( 'wp_image_editors', static fn(): array => array( $editor ) );

		// Each sent as graphic.png, so its type is read from its content (SPEC: Uploads (A1), Types). The PDF and the
		// animated WebP are spec review M3's.
		$hostile = array(
			'svg.png'       => 'cbuild_graphic_type',
			'image.gif'     => 'cbuild_graphic_type',
			'document.pdf'  => 'cbuild_graphic_type',
			'animated.webp' => 'cbuild_graphic_type',
			'bomb.png'      => 'cbuild_graphic_pixels',
		);
		foreach ( $hostile as $file => $code ) {
			$refused = $this->upload( $this->copy( $file ) );
			self::assertSame( $code, $refused->get_data()['code'] ?? null, $file );
		}
		$big = $this->copy( 'plain.png' );
		file_put_contents( $big, str_repeat( "\0", 25 * 1048576 ), FILE_APPEND ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A file over 25 MB, the default (D-3080), made for the test.
		self::assertAnswered( 413, $this->upload( $big ) );
		self::assertSame( 'cbuild_graphic_bytes', $this->upload( $big )->get_data()['code'] ?? null, 'over 25 MB' );
		self::assertSame( 0, self::records(), 'nothing refused is kept' );

		foreach ( array( 'payload.png' => 'cbuild-payload', 'polyglot.jpg' => 'cbuild-polyglot', 'exif.jpg' => 'cbuild-camera-secret' ) as $file => $hidden ) {
			$taken = $this->upload( $this->copy( $file ) );
			self::assertAnswered( 201, $taken, $file );
			$saved = (string) file_get_contents( self::stored( $taken->get_data()['token'] . '.' . pathinfo( $file, PATHINFO_EXTENSION ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The saved file, read back.
			self::assertStringNotContainsString( $hidden, $saved, $file . ' kept what it hid' );
			self::assertStringNotContainsString( '<?php', $saved, $file );
			self::assertSame( array( 40, 30 ), array( $taken->get_data()['width'], $taken->get_data()['height'] ), $file );
		}
		$exif = $this->upload( $this->copy( 'exif.jpg' ) )->get_data();
		self::assertStringNotContainsString( 'Exif', (string) file_get_contents( self::stored( $exif['token'] . '.jpg' ) ), 'no Exif segment is left' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The saved file, read back.
	}

	// Spec review S4 (D-2237): a Display P3 photo of rgb(180, 120, 80) is turned to sRGB through its profile under
	// Imagick, (190, 117, 72) as macOS's own sRGB profile gives it within a level, and its profile goes. GD cannot read a
	// profile: it keeps the numbers, read as sRGB's, which D-2237 records.
	public function test_a_wide_gamut_photo_keeps_its_colours_under_imagick_and_its_numbers_under_gd(): void {
		$expected = array(
			'WP_Image_Editor_Imagick' => array( 190, 117, 72 ),
			'WP_Image_Editor_GD'      => array( 180, 120, 80 ),
		);
		foreach ( $expected as $editor => $colour ) {
			$only = static fn(): array => array( $editor );
			add_filter( 'wp_image_editors', $only );
			$taken = $this->upload( $this->copy( 'p3.png' ) );
			remove_filter( 'wp_image_editors', $only );
			self::assertAnswered( 201, $taken, $editor );
			$saved = self::stored( $taken->get_data()['token'] . '.png' );
			self::assertStringNotContainsString( 'iCCP', (string) file_get_contents( $saved ), $editor . ' kept a profile' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The saved file, read back.
			$image = imagecreatefrompng( $saved );
			self::assertNotFalse( $image );
			// An editor may save a one-colour image with a palette, whose pixel is an index: read its colour.
			$pixel = imagecolorsforindex( $image, (int) imagecolorat( $image, 20, 15 ) );
			$read  = array( $pixel['red'], $pixel['green'], $pixel['blue'] );
			foreach ( $colour as $channel => $value ) {
				self::assertEqualsWithDelta( $value, $read[ $channel ], 1, $editor . ': ' . implode( ', ', $read ) );
			}
		}
	}

	// A4's audit, Routes F6 (D-2696): a CMYK JPEG with no profile, as print shops are often sent, is turned to sRGB under
	// Imagick by its numbers, (180, 120, 80) from cmyk(0, 33.3, 55.6, 29.4) %, and saved with three channels.
	public function test_a_cmyk_jpeg_with_no_profile_is_saved_as_srgb_under_imagick(): void {
		$only = static fn(): array => array( 'WP_Image_Editor_Imagick' );
		add_filter( 'wp_image_editors', $only );
		$taken = $this->upload( $this->copy( 'cmyk.jpg' ) );
		remove_filter( 'wp_image_editors', $only );
		self::assertAnswered( 201, $taken );
		$saved = self::stored( $taken->get_data()['token'] . '.jpg' );
		$size  = getimagesize( $saved );
		self::assertIsArray( $size );
		self::assertSame( 3, $size['channels'] ?? null, 'sRGB, not CMYK' );
		$image = imagecreatefromjpeg( $saved );
		self::assertNotFalse( $image );
		$pixel = imagecolorsforindex( $image, (int) imagecolorat( $image, 20, 15 ) );
		$read  = array( $pixel['red'], $pixel['green'], $pixel['blue'] );
		foreach ( array( 180, 120, 80 ) as $channel => $value ) {
			self::assertEqualsWithDelta( $value, $read[ $channel ], 3, implode( ', ', $read ) );
		}
	}

	// A4's audit, Routes F6 (D-2696, D-2224): a graphic with a profile, where the plugin's own sRGB profile is missing
	// from the install, is not saved: its colours can't be turned, and nothing is left of it. #294's lane audit, 4
	// (D-2735): the images are given a profile's path that isn't there, as their constructor takes it, not the tracked
	// file moved in the mounted checkout, which a killed run left moved; the shipped one, given no path, is read.
	public function test_a_graphic_with_a_profile_is_refused_where_the_shipped_srgb_profile_is_missing(): void {
		$only = static fn(): array => array( 'WP_Image_Editor_Imagick' );
		add_filter( 'wp_image_editors', $only );
		$to = get_temp_dir() . 'cbuild-graphic-test.png';
		try {
			$missing = new SrgbFile( CBUILD_PATH . 'data/no-such-profile.icc' );
			self::assertNull( $missing->bytes() );
			self::assertNull( ( new WpGraphicImages( new FakeLogger(), $missing ) )->encode( $this->copy( 'p3.png' ), $to, GraphicType::Png, array() ) );
			self::assertFileDoesNotExist( $to, 'nothing left of it' );
			self::assertFileExists( CBUILD_PATH . SrgbProfile::FILE, 'the shipped profile was not touched' );
			self::assertNotNull( ( new WpGraphicImages( new FakeLogger() ) )->encode( $this->copy( 'p3.png' ), $to, GraphicType::Png, array() ), 'with the shipped profile, given no path, it is saved' );
		} finally {
			remove_filter( 'wp_image_editors', $only );
			wp_delete_file( $to );
		}
	}

	public function test_a_name_sent_is_never_the_files_name(): void {
		$taken = $this->upload( $this->copy( 'plain.png' ), '../../../../wp-config.php' );
		self::assertAnswered( 201, $taken );
		$token = (string) $taken->get_data()['token'];
		self::assertMatchesRegularExpression( '/\A[0-9a-f]{32}\z/', $token );
		self::assertFileExists( self::stored( $token . '.png' ) );
		$stem  = substr( basename( self::stored( $token . '.png' ) ), 0, 32 );
		$files = array( '.htaccess', $stem . '-view.webp', $stem . '.png', 'index.php', 'name-key.txt', 'web.config' );
		sort( $files );
		self::assertSame( $files, self::files() );
	}

	public function test_the_folder_refuses_the_web_on_apache_and_iis(): void {
		$this->upload( $this->copy( 'plain.png' ) );
		$folder = self::folder();
		self::assertStringContainsString( 'Require all denied', (string) file_get_contents( $folder . '/.htaccess' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The folder's rules.
		self::assertStringContainsString( 'Deny from all', (string) file_get_contents( $folder . '/.htaccess' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The folder's rules.
		self::assertStringContainsString( '<deny users="*"', (string) file_get_contents( $folder . '/web.config' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The folder's rules.
		self::assertFileExists( $folder . '/index.php' );
		self::assertStringStartsWith( Options::UPLOADS_FOLDER, substr( $folder, strlen( wp_get_upload_dir()['basedir'] ) + 1 ) );
	}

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
		$viewed = self::dispatch( $view );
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

	// Spec review S5: an upload counts against the builder's rate limit, as the state route's requests do; past it the
	// route answers 429 with its code and when to try again, and keeps nothing.
	public function test_uploads_past_the_builders_rate_limit_are_refused_with_its_code_and_nothing_kept(): void {
		update_option( Options::SETTINGS, array( 'rate_limit' => BuildTerms::RATE_MIN ) );
		$this->inOneWindow();
		for ( $upload = 1; $upload <= BuildTerms::RATE_MIN; ++$upload ) {
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'upload ' . $upload );
		}
		$kept    = self::records();
		$refused = $this->upload( $this->copy( 'plain.png' ) );
		self::assertAnswered( 429, $refused );
		self::assertSame( 'cbuild_rate_limited', $refused->get_data()['code'] ?? null );
		self::assertGreaterThan( 0, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		self::assertSame( $kept, self::records(), 'nothing kept past the limit' );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.11';
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'another address is counted apart' );
	}

	// The whole pass's ALL-O-15 (D-2839): docs/ASSURANCE.md says every public route has a rate limit per address, and
	// the image's read and delete took none: a loop over guessed tokens was an uncounted lookup each time.
	public function test_reads_past_their_own_count_and_deletes_past_the_builders_are_answered_429(): void {
		update_option( Options::SETTINGS, array( 'rate_limit' => BuildTerms::RATE_MIN ) );
		$this->inOneWindow();
		$guess = str_repeat( 'ab', 16 );
		for ( $read = 1; $read <= \CreativeBranding\SkateboardBuilder\Service\PlacementRate::LEAST; ++$read ) {
			self::assertSame( 404, $this->ask( 'GET', $guess )->get_status(), 'read ' . $read );
		}
		$refused = $this->ask( 'GET', $guess );
		self::assertSame( 429, $refused->get_status() );
		self::assertSame( 'cbuild_rate_limited', $refused->get_data()['code'] ?? null );
		self::assertGreaterThan( 0, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		for ( $delete = 1; $delete <= BuildTerms::RATE_MIN; ++$delete ) {
			self::assertSame( 404, $this->ask( 'DELETE', $guess )->get_status(), 'delete ' . $delete );
		}
		self::assertSame( 429, $this->ask( 'DELETE', $guess )->get_status(), 'the builder\'s own count, apart from the reads\'' );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.11';
		self::assertSame( 404, $this->ask( 'GET', $guess )->get_status(), 'another address is counted apart' );
	}

	public function test_cookieless_uploads_from_one_address_are_refused_past_the_hourly_count(): void {
		update_option( Options::SETTINGS, array( 'graphic_hourly' => 3 ) );
		for ( $upload = 1; $upload <= 3; ++$upload ) {
			// No cookie: each request is a new visitor, so a session's count alone would never bind.
			self::visitor( null );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'upload ' . $upload );
		}
		self::visitor( null );
		$refused = $this->upload( $this->copy( 'plain.png' ) );
		self::assertAnswered( 429, $refused );
		self::assertSame( 'cbuild_graphic_hourly', $refused->get_data()['code'] ?? null );
		self::assertSame( 'You can upload 3 graphics an hour. Try again later.', $refused->get_data()['message'] ?? null );
		self::assertGreaterThan( 0, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		self::assertLessThanOrEqual( 3600, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		self::assertSame( 3, self::records() );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'another address is counted apart' );
	}

	// D-2238: under GD the most pixels are held to what the request's memory leaves room for, the limit WordPress gives
	// image work less what the request uses, and a larger image is refused before it is read with the size the shop
	// takes. Imagick, and GD given the memory, take it within the setting.
	public function test_under_gd_an_image_past_the_memorys_room_is_refused_before_it_is_read(): void {
		$wide = (string) wp_tempnam( 'wide.png' );
		$made = imagecreatetruecolor( 4000, 3000 );
		imagepng( $made, $wide, 9 );
		$this->made[] = $wide;
		unset( $made );
		$before = (string) ini_get( 'memory_limit' );
		$gd     = static fn(): array => array( 'WP_Image_Editor_GD' );
		$given  = static fn(): string => '64M';
		add_filter( 'image_memory_limit', $given );
		ini_set( 'memory_limit', (string) ( memory_get_usage( true ) + 64 * 1048576 ) ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the test.
		try {
			add_filter( 'wp_image_editors', $gd );
			$refused = $this->upload( $this->copy_of( $wide ) );
			self::assertAnswered( 413, $refused );
			self::assertSame( 'cbuild_graphic_memory', $refused->get_data()['code'] ?? null );
			self::assertMatchesRegularExpression( '/^This shop takes images of up to [0-3]\.\d megapixels\. Save a smaller copy and upload that\.$/', (string) ( $refused->get_data()['message'] ?? '' ) );
			self::assertSame( 0, self::records() );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'a small one is taken' );
			remove_filter( 'wp_image_editors', $gd );
			$imagick = static fn(): array => array( 'WP_Image_Editor_Imagick' );
			add_filter( 'wp_image_editors', $imagick );
			self::assertAnswered( 201, $this->upload( $this->copy_of( $wide ) ), 'Imagick\'s memory is not PHP\'s' );
			remove_filter( 'wp_image_editors', $imagick );
			remove_filter( 'image_memory_limit', $given );
			$more = static fn(): string => '1G';
			add_filter( 'image_memory_limit', $more );
			add_filter( 'wp_image_editors', $gd );
			self::assertAnswered( 201, $this->upload( $this->copy_of( $wide ) ), 'GD given the memory' );
			remove_filter( 'image_memory_limit', $more );
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'wp_image_editors', $gd );
			remove_filter( 'image_memory_limit', $given );
		}
	}

	// D-2240: where the memory left holds less than a megapixel, a larger image is refused with its own code and no
	// size named: try again later, or with a smaller image.
	public function test_under_gd_with_the_memory_nearly_used_up_an_image_is_refused_naming_no_size(): void {
		$wide = (string) wp_tempnam( 'wide.png' );
		$made = imagecreatetruecolor( 4000, 3000 );
		imagepng( $made, $wide, 9 );
		$this->made[] = $wide;
		unset( $made );
		$before = (string) ini_get( 'memory_limit' );
		$gd     = static fn(): array => array( 'WP_Image_Editor_GD' );
		$given  = static fn(): string => '1M';
		add_filter( 'image_memory_limit', $given );
		add_filter( 'wp_image_editors', $gd );
		// 36 MB past what the request has taken: 4 MB past the margin, some 0.47 megapixels.
		ini_set( 'memory_limit', (string) ( memory_get_usage( true ) + 36 * 1048576 ) ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the test.
		try {
			$refused = $this->upload( $this->copy_of( $wide ) );
			self::assertAnswered( 503, $refused );
			self::assertSame( 'cbuild_graphic_memory_short', $refused->get_data()['code'] ?? null );
			self::assertSame( 'This shop can\'t take this image just now. Try again later, or upload a smaller image.', $refused->get_data()['message'] ?? null );
			self::assertSame( 0, self::records() );
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'wp_image_editors', $gd );
			remove_filter( 'image_memory_limit', $given );
		}
	}

	public function test_a_full_site_refuses_an_upload_that_replaces_none(): void {
		update_option( Options::SETTINGS, array( 'graphic_site_count' => 10 ) );
		for ( $upload = 1; $upload <= 10; ++$upload ) {
			self::visitor( null );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'upload ' . $upload );
		}
		self::visitor( null );
		$refused = $this->upload( $this->copy( 'plain.png' ) );
		self::assertAnswered( 503, $refused );
		self::assertSame( 'cbuild_graphic_site_full', $refused->get_data()['code'] ?? null );
		self::assertSame( 10, self::records() );
		$held = get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
		wp_update_post( array( 'ID' => (int) $held[0], 'post_parent' => 42 ) );
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'one an order holds takes no room' );
	}

	// D-2493, D-2547: under the shop's margin the upload is refused with its own code, words and 507, before anything
	// is written; where the free space can't be read, it is taken. The service is given the disk as the container's
	// additions give it.
	public function test_an_upload_the_disk_has_no_room_for_is_refused_and_one_it_cant_read_is_taken(): void {
		$uploads = $this->service( GraphicUploads::class );
		try {
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'strlen' ) ) );
			$refused = $this->upload( $this->copy( 'plain.png' ) );
			self::assertAnswered( 507, $refused );
			self::assertSame( array( 'cbuild_graphic_space', SpaceWords::refused(), array( 'status' => 507 ) ), array( $refused->get_data()['code'] ?? null, $refused->get_data()['message'] ?? null, $refused->get_data()['data'] ?? null ) );
			self::assertSame( 0, self::records() );
			self::assertSame( array(), glob( self::folder() . '/*' ) ?: array(), 'nothing written' );
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'cbuild_no_such_reader' ) ) );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'disk_free_space() disabled' );
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'is_file' ) ) );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'disk_free_space() answering false' );
		} finally {
			$this->container()->set( GraphicUploads::class, $uploads );
		}
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'the disk as it is' );
	}

	/**
	 * Be a visitor: the one whose graphics' token this is, or a new one.
	 *
	 * @param string|null $token The visitor's token, or null for a new visitor.
	 */
	private static function visitor( ?string $token ): void {
		WC()->session->set( GraphicKeys::SESSION, $token );
	}

	/**
	 * A fixture's copy, as PHP would leave an upload.
	 *
	 * @param string $fixture The fixture's name.
	 */
	private function copy( string $fixture ): string {
		$copy = (string) wp_tempnam( $fixture );
		copy( self::FIXTURES . $fixture, $copy );
		$this->made[] = $copy;
		return $copy;
	}

	/**
	 * A copy of a file made in the test, as PHP would leave an upload.
	 *
	 * @param string $file The file.
	 */
	private function copy_of( string $file ): string {
		$copy = (string) wp_tempnam( 'upload.png' );
		copy( $file, $copy );
		$this->made[] = $copy;
		return $copy;
	}

	/**
	 * Upload a file through the route.
	 *
	 * @param string          $path  The file.
	 * @param string          $name  The name sent with it.
	 * @param string|null     $nonce The nonce sent, a fresh one by default.
	 * @param int|string|null $kit   The kit named, the test's own by default.
	 * @param bool            $noKit Whether the request names no kit at all.
	 */
	private function upload( string $path, string $name = 'graphic.png', ?string $nonce = null, int|string|null $kit = null, bool $noKit = false ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/cbuild/v1/graphics' );
		$request->set_header( 'X-CBuild-Nonce', $nonce ?? wp_create_nonce( GraphicAnswers::NONCE ) );
		$request->set_body_params( $noKit ? array() : array( 'kit' => (string) ( $kit ?? $this->kit ) ) );
		$request->set_file_params(
			array(
				GraphicRoute::FIELD => array(
					'name'     => $name,
					'type'     => 'image/png',
					'tmp_name' => $path,
					'error'    => UPLOAD_ERR_OK,
					'size'     => (int) filesize( $path ),
				),
			)
		);
		return self::dispatch( $request );
	}

	/**
	 * Read or delete a graphic.
	 *
	 * @param string      $method GET or DELETE.
	 * @param string      $token  The graphic's token.
	 * @param string|null $nonce  The nonce sent, a fresh one by default.
	 */
	private function ask( string $method, string $token, ?string $nonce = null ): WP_REST_Response {
		$request = new WP_REST_Request( $method, '/cbuild/v1/graphics/' . $token );
		$request->set_header( 'X-CBuild-Nonce', $nonce ?? wp_create_nonce( GraphicAnswers::NONCE ) );
		return self::dispatch( $request );
	}

	/**
	 * What the REST server writes for a read's answer, through the route's own `serve()` (audit #18, D-2235): the
	 * file's bytes, streamed, and its length as the answer said it.
	 *
	 * @param WP_REST_Response $read  The read's answer.
	 * @param string           $token The graphic's token.
	 */
	private function streamed( WP_REST_Response $read, string $token ): string {
		self::assertInstanceOf( GraphicBody::class, $read->get_data(), 'the answer holds the graphic, not its bytes' );
		self::assertSame( 'null', wp_json_encode( $read->get_data() ), 'and as JSON it is nothing' );
		ob_start();
		$served = $this->service( GraphicRoute::class )->serve( false, $read, new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . $token ), rest_get_server() );
		$bytes  = (string) ob_get_clean();
		self::assertTrue( $served );
		self::assertSame( (string) strlen( $bytes ), $read->get_headers()['Content-Length'] ?? null );
		return $bytes;
	}

	/**
	 * Dispatch a request as the server would, its headers added.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	/**
	 * Hold an answer to its status, and say what it answered where it is another: a refusal's code and words name
	 * which refusal it was (ALL-L-6, #318, D-2956).
	 *
	 * @param int              $status   The status expected.
	 * @param WP_REST_Response $response The answer.
	 * @param string           $message  What the case is.
	 */
	private static function assertAnswered( int $status, WP_REST_Response $response, string $message = '' ): void {
		self::assertSame( $status, $response->get_status(), trim( $message . ' It answered: ' . wp_json_encode( $response->get_data() ) ) );
	}

	private static function dispatch( WP_REST_Request $request ): WP_REST_Response {
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( WP_REST_Response::class, $response );
		return $response;
	}


	/**
	 * The folder's files, by name.
	 *
	 * @return list<string>
	 */
	private static function files(): array {
		$files = array_values( array_diff( (array) scandir( self::folder() ), array( '.', '..' ) ) );
		sort( $files );
		return array_map( 'strval', $files );
	}

	/**
	 * How many graphics' records there are.
	 */
	private static function records(): int {
		return count( get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) );
	}
}
