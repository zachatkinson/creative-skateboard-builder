<?php
/**
 * A shopper's graphic as the builder shows it, and what an upload keeps on the disk.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\EditorSave;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\GraphicBody;
use CreativeBranding\SkateboardBuilder\Rest\GraphicRoute;
use CreativeBranding\SkateboardBuilder\Rest\PlacementRoute;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\ServesGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\StoredGraphics;
use Imagick;
use WP_Image_Editor_GD;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The 1.9.0 release audit's PERF-3 (the display copy, D-2297), SEC-4 (the bytes kept, D-2298), COH-B5-7 (one save,
 * D-2299) and PERF-9 (a graphic sent past the output buffers, D-2301); and the quality a JPEG is saved at (D-3081).
 */
final class GraphicDisplayTest extends CartTestCase {

	use PlacesGraphics;
	use StoredGraphics;
	use ServesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** The most bytes the display copy of a large photo may have. */
	private const VIEW_CEILING = 600000;

	/**
	 * The files this test made, deleted after it.
	 *
	 * @var list<string>
	 */
	private array $made = array();

	public function set_up(): void {
		parent::set_up();
		// The shop's own sizes, not a network's 1,500 KB on the multisite leg (D-2487).
		self::networkTakes();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.21';
		rest_get_server();
		$this->service( GraphicRoute::class )->register();
		$this->service( PlacementRoute::class )->register();
		$this->restRoutes();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, self::VISITOR );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		// The runner's own output buffer, and the one `streamed()` captures with, are kept (PERF-9, D-2301).
		$this->keepBuffers();
		self::empty();
	}

	public function tear_down(): void {
		$this->releaseBuffers();
		foreach ( $this->made as $file ) {
			wp_delete_file( $file );
		}
		unset( $_SERVER['REMOTE_ADDR'] );
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		self::empty();
		parent::tear_down();
	}

	// PERF-3 (D-2297): a large photo is kept at full size for print, and shown everywhere from a WebP copy no more than
	// 1,600 px on its longest side, whose bytes are a small part of the print file's.
	public function test_the_builder_shows_a_small_webp_copy_and_keeps_the_full_file_for_print(): void {
		$graphic = $this->uploaded( $this->photo( 5000, 4000 ) );
		$copy    = self::stored( $graphic->token . '-view.webp' );
		self::assertFileExists( $copy );
		$size = wp_getimagesize( $copy );
		self::assertIsArray( $size );
		self::assertSame( array( GraphicFile::VIEW_SIDE, 1280, 'image/webp' ), array( $size[0], $size[1], $size['mime'] ) );
		self::assertSame( array( 5000, 4000 ), array( $graphic->width, $graphic->height ), 'the print file at full size' );
		$view = $this->placed( $graphic->token );
		self::assertStringContainsString( 'graphics%2F' . $graphic->token . '&size=view&', (string) $view['src'], 'the editor, the layer and the 3D underside all show it' );
		$read = $this->read( $graphic->token, true );
		self::assertSame( 'image/webp', $read->get_headers()['Content-Type'] ?? null );
		$bytes = $this->streamed( $read );
		self::assertLessThan( self::VIEW_CEILING, strlen( $bytes ) );
		self::assertSame( (string) file_get_contents( $copy ), $bytes ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The test's own file.
		$print = $this->read( $graphic->token, false );
		self::assertSame( 'image/jpeg', $print->get_headers()['Content-Type'] ?? null, 'the plain address is the print file' );
		self::assertGreaterThan( 10 * strlen( $bytes ), (int) ( $print->get_headers()['Content-Length'] ?? 0 ) );
	}

	// PERF-3 (D-2297): the copy goes with the print file, however the graphic is deleted.
	public function test_the_copy_is_deleted_with_the_graphic(): void {
		$graphic = $this->uploaded( $this->photo( 400, 300 ) );
		self::assertSame( array( basename( self::stored( $graphic->token . '-view.webp' ) ), basename( self::stored( $graphic->fileName() ) ) ), self::kept() );
		$this->service( GraphicRemoval::class )->remove( $graphic );
		self::assertSame( array(), self::kept() );
	}

	// SEC-4 (D-2298): a JPEG sent under the shop's byte limit whose save at print quality is past it is refused, and
	// nothing is kept. Under GD, which saves every JPEG at 92: under Imagick one sent at 50 is saved at 70 from 1.10.0
	// (D-3081), under the limit.
	public function test_a_photo_whose_print_file_is_past_the_byte_limit_is_refused(): void {
		update_option( Options::SETTINGS, array( 'graphic_megabytes' => 1 ) );
		$noisy = $this->noise( 1500, 1240, 50 );
		self::assertLessThan( 1048576, (int) filesize( $noisy ), 'sent under the limit' );
		$gd = static fn(): array => array( WP_Image_Editor_GD::class );
		add_filter( 'wp_image_editors', $gd );
		try {
			$this->uploaded( $noisy );
			self::fail( 'The upload was taken.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Saved, $refused->reason );
		} finally {
			remove_filter( 'wp_image_editors', $gd );
		}
		self::assertSame( array(), self::kept() );
		self::assertSame( 0, $this->service( GraphicStore::class )->unordered() );
	}

	// COH-B5-7 (D-2299): an editor that writes another file than the one asked leaves none behind.
	public function test_a_save_that_writes_another_file_leaves_no_stray_file(): void {
		require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
		require_once ABSPATH . WPINC . '/class-wp-image-editor-gd.php';
		$stray  = get_temp_dir() . 'cbuild-stray-' . wp_generate_password( 8, false ) . '.png';
		$editor = new class( $this->photo( 40, 30 ), $stray ) extends WP_Image_Editor_GD {

			public function __construct( string $file, private string $stray ) {
				parent::__construct( $file );
			}

			/**
			 * Write the file elsewhere, as an editor of a host's own might.
			 *
			 * @param string|null $destfilename Where it was asked to go.
			 * @param string|null $mime_type    The type asked.
			 * @return array<string, mixed>
			 */
			public function save( $destfilename = null, $mime_type = null ) {
				unset( $destfilename );
				return parent::save( $this->stray, $mime_type );
			}
		};
		self::assertTrue( $editor->load() );
		$to = get_temp_dir() . 'cbuild-asked.png';
		self::assertSame( array( 'type', '', '' ), EditorSave::to( $editor, $to, 'image/png', 90, static fn(): bool => false ) );
		self::assertFileDoesNotExist( $stray, 'the other file is deleted' );
		self::assertFileDoesNotExist( $to );
		$kept = $stray . '.kept.png';
		$keep = new class( $this->photo( 40, 30 ), $kept ) extends WP_Image_Editor_GD {

			public function __construct( string $file, private string $kept ) {
				parent::__construct( $file );
			}

			/**
			 * Write the file elsewhere.
			 *
			 * @param string|null $destfilename Where it was asked to go.
			 * @param string|null $mime_type    The type asked.
			 * @return array<string, mixed>
			 */
			public function save( $destfilename = null, $mime_type = null ) {
				unset( $destfilename );
				return parent::save( $this->kept, $mime_type );
			}
		};
		self::assertTrue( $keep->load() );
		EditorSave::to( $keep, $to, 'image/png', 90, static fn( string $file ): bool => $kept === $file );
		self::assertFileExists( $kept, 'one the caller says is its own stays' );
		$this->made[] = $kept;
	}

	// COH-B5-7 (D-2299): an upload leaves no file in the folder but its print file and its copy.
	public function test_an_upload_leaves_only_its_two_files(): void {
		$graphic = $this->uploaded( $this->photo( 600, 400 ) );
		self::assertSame( array( basename( self::stored( $graphic->token . '-view.webp' ) ), basename( self::stored( $graphic->fileName() ) ) ), self::kept() );
	}

	// PERF-9 (D-2301): a graphic is sent past any output buffer a host or a plugin opened, so it is never held whole
	// in PHP's memory on its way out.
	public function test_a_graphic_is_sent_past_an_open_output_buffer(): void {
		$graphic = $this->uploaded( $this->noise( 2600, 2000, 100 ) );
		$size    = (int) filesize( self::stored( $graphic->fileName() ) );
		self::assertGreaterThan( 4000000, $size );
		$read = $this->read( $graphic->token, false );
		// The test's capture, and above it a plugin's buffer opened around the answer, with no limit.
		ob_start();
		$level = ob_get_level();
		ob_start();
		echo 'before';
		$this->service( GraphicRoute::class )->serve( false, $read, new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . $graphic->token ), rest_get_server() );
		$closed = ob_get_level();
		while ( ob_get_level() > $level ) {
			ob_end_flush();
		}
		$sent = (string) ob_get_clean();
		self::assertSame( $level, $closed, 'the plugin\'s buffer was flushed and closed before the file went' );
		self::assertSame( 'before', substr( $sent, 0, 6 ), 'what it held went first' );
		self::assertSame( 6 + $size, strlen( $sent ) );
	}

	// D-3081: a JPEG is saved again at its own quality under Imagick, as ImageMagick estimates it, so a phone's photo
	// at 80 comes back at 80 and no larger than it was sent, where a fixed 92 made it larger with nothing gained.
	public function test_a_jpeg_sent_at_80_is_saved_at_80_and_no_larger(): void {
		$sent    = $this->photo( 2400, 1800, 80 );
		$graphic = $this->uploaded( $sent );
		$saved   = self::stored( $graphic->fileName() );
		self::assertSame( array( 80, 80 ), array( self::quality( $sent ), self::quality( $saved ) ), 'saved at the quality it was sent at' );
		// Decoded and encoded again with the same tables: within 2 % of what was sent, by a little either way.
		self::assertLessThanOrEqual( (int) ( filesize( $sent ) * 1.02 ), (int) filesize( $saved ), sprintf( '%d bytes sent, %d saved', filesize( $sent ), filesize( $saved ) ) );
	}

	// D-3081: above 92 a print gains nothing, so a JPEG sent at 98 is saved at 92.
	public function test_a_jpeg_sent_at_98_is_saved_at_92(): void {
		$sent    = $this->photo( 1200, 900, 98 );
		$graphic = $this->uploaded( $sent );
		self::assertSame( array( 98, 92 ), array( self::quality( $sent ), self::quality( self::stored( $graphic->fileName() ) ) ) );
	}

	// D-3081: GD reads no quality, so under GD a JPEG is saved at 92 as before, whatever it was sent at.
	public function test_under_gd_a_jpeg_is_saved_at_92(): void {
		$gd = static fn(): array => array( WP_Image_Editor_GD::class );
		add_filter( 'wp_image_editors', $gd );
		try {
			$graphic = $this->uploaded( $this->photo( 1200, 900, 80 ) );
		} finally {
			remove_filter( 'wp_image_editors', $gd );
		}
		self::assertSame( 92, self::quality( self::stored( $graphic->fileName() ) ) );
	}

	/**
	 * A JPEG's quality, as ImageMagick estimates it from its tables.
	 *
	 * @param string $path The file.
	 */
	private static function quality( string $path ): int {
		self::assertTrue( class_exists( Imagick::class ), 'the integration site has Imagick, which reads the quality' );
		$probe = new Imagick();
		$probe->pingImage( 'jpeg:' . $path );
		$quality = $probe->getImageCompressionQuality();
		$probe->clear();
		return $quality;
	}

	/**
	 * Upload a file as the visitor.
	 *
	 * @param string $path The file.
	 */
	private function uploaded( string $path ): Graphic {
		return $this->service( GraphicUploads::class )->upload( $path, (int) filesize( $path ), $this->kit, 'display' );
	}

	/**
	 * A photo-like JPEG: smooth colour with a little grain.
	 *
	 * @param int $width   Its width.
	 * @param int $height  Its height.
	 * @param int $quality Its quality.
	 */
	private function photo( int $width, int $height, int $quality = 85 ): string {
		$image = imagecreatetruecolor( $width, $height );
		self::assertNotFalse( $image );
		for ( $y = 0; $y < $height; $y += 4 ) {
			$colour = (int) imagecolorallocate( $image, (int) ( 255 * $y / $height ), 120, (int) ( 255 - 255 * $y / $height ) );
			imagefilledrectangle( $image, 0, $y, $width - 1, $y + 3, $colour );
		}
		for ( $dot = 0; $dot < intdiv( $width * $height, 50 ); ++$dot ) {
			imagesetpixel( $image, wp_rand( 0, $width - 1 ), wp_rand( 0, $height - 1 ), (int) imagecolorallocate( $image, wp_rand( 0, 255 ), wp_rand( 0, 255 ), wp_rand( 0, 255 ) ) );
		}
		$path = (string) wp_tempnam( 'photo.jpg' );
		imagejpeg( $image, $path, $quality );
		$this->made[] = $path;
		return $path;
	}

	/**
	 * A JPEG of nothing but noise, at a quality.
	 *
	 * @param int $width   Its width.
	 * @param int $height  Its height.
	 * @param int $quality Its quality.
	 */
	private function noise( int $width, int $height, int $quality ): string {
		$image = imagecreatetruecolor( $width, $height );
		self::assertNotFalse( $image );
		for ( $y = 0; $y < $height; ++$y ) {
			for ( $x = 0; $x < $width; ++$x ) {
				imagesetpixel( $image, $x, $y, wp_rand( 0, 0xffffff ) );
			}
		}
		$path = (string) wp_tempnam( 'noise.jpg' );
		imagejpeg( $image, $path, $quality );
		$this->made[] = $path;
		return $path;
	}

	/**
	 * Place a graphic on the kit's deck, the editor's answer.
	 *
	 * @param string $token The graphic's token.
	 * @return array<string, mixed>
	 */
	private function placed( string $token ): array {
		$request = new WP_REST_Request( 'PUT', '/cbuild/v1/graphics/' . $token . '/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_param( 'deck', $this->parts['deck'] );
		$request->set_param( 'fit', '1' );
		$request->set_header( 'X-CBuild-Nonce', wp_create_nonce( GraphicAnswers::NONCE ) );
		$answer = self::dispatched( $request );
		self::assertSame( 200, $answer->get_status(), (string) wp_json_encode( $answer->get_data() ) );
		$view = $answer->get_data();
		self::assertIsArray( $view );
		return $view;
	}

	/**
	 * Read a graphic through the route.
	 *
	 * @param string $token Its token.
	 * @param bool   $view  Whether the display copy is asked for.
	 */
	private function read( string $token, bool $view ): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . $token );
		if ( $view ) {
			$request->set_param( 'size', GraphicRoute::VIEW );
		}
		$read = self::dispatched( $request );
		self::assertSame( 200, $read->get_status() );
		return $read;
	}

	/**
	 * What the REST server writes for a read's answer, through the route's own `serve()`.
	 *
	 * @param WP_REST_Response $read The read's answer.
	 */
	private function streamed( WP_REST_Response $read ): string {
		$body = $read->get_data();
		self::assertInstanceOf( GraphicBody::class, $body );
		ob_start();
		$served = $this->service( GraphicRoute::class )->serve( false, $read, new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . $body->graphic->token ), rest_get_server() );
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
	private static function dispatched( WP_REST_Request $request ): WP_REST_Response {
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( WP_REST_Response::class, $response );
		return $response;
	}


	/**
	 * The graphics' files in the folder, by name, its rules and its key's mark (D-2705) left out.
	 *
	 * @return list<string>
	 */
	private static function kept(): array {
		$files = is_dir( self::folder() ) ? array_values( array_diff( (array) scandir( self::folder() ), array( '.', '..', '.htaccess', 'index.php', 'web.config', GraphicNameKey::MARK ) ) ) : array();
		sort( $files );
		return array_map( 'strval', $files );
	}

	/**
	 * Delete the graphics' folder, which the database's rollback does not reach.
	 */
	private static function empty(): void {
		foreach ( glob( self::folder() . '/{,.}[!.]*', GLOB_BRACE ) ?: array() as $file ) {
			wp_delete_file( $file );
		}
	}
}
