<?php
/**
 * What the graphics route's tests share: the route on a REST server of its own, a kit taking graphics, and uploads
 * sent to it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Adapter\PhpSentFiles;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\GraphicRoute;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\ReceivedFiles;
use WP_REST_Request;
use WP_REST_Response;

/**
 * For an IntegrationTestCase: the graphics route registered on a REST server of the test's own, a visitor with a
 * session and an empty graphics folder, a kit whose switch is on, a fixture copied as PHP would leave an upload and
 * sent through the route, and what it answered, kept and recorded (D-2100 to D-2104, D-2443).
 */
trait UploadsGraphics {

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
	 * Upload a file through the route.
	 *
	 * @param string $path  The file.
	 * @param string $name  The name sent with it.
	 * @param string $nonce The nonce sent, a fresh one by default.
	 * @param int    $kit   The kit named, the test's own by default.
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
	 * Dispatch a request as the server would, its headers added.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private static function dispatch( WP_REST_Request $request ): WP_REST_Response {
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( WP_REST_Response::class, $response );
		return $response;
	}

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
