<?php
/**
 * A graphic served inside a test's own output buffer.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Adapter\GraphicFolder;
use CreativeBranding\SkateboardBuilder\Adapter\GraphicRecordsRead;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Rest\GraphicBody;
use CreativeBranding\SkateboardBuilder\Rest\GraphicRoute;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use WP_REST_Request;
use WP_REST_Response;

/**
 * A graphic is sent past every output buffer open (PERF-9, D-2301), which would close the runner's own and the one a
 * test captures the bytes with. For an IntegrationTestCase: serve through a folder that keeps those, the runner's and
 * one more, from set_up to tear_down.
 */
trait ServesGraphics {

	/**
	 * Serve past the buffers opened from here on, all but one: the test's capture.
	 */
	protected function keepBuffers(): void {
		$this->serveThrough( new GraphicFolder( ob_get_level() + 1, $this->service( GraphicRecordsRead::class ) ) );
	}

	/**
	 * Serve as a request does again.
	 */
	protected function releaseBuffers(): void {
		$this->serveThrough( new GraphicFolder( 0, $this->service( GraphicRecordsRead::class ) ) );
	}

	/**
	 * Serve through a folder.
	 *
	 * @param GraphicFiles $folder The folder.
	 */
	private function serveThrough( GraphicFiles $folder ): void {
		$this->container()->set( GraphicFiles::class, $folder );
		$this->container()->set( OwnGraphics::class, new OwnGraphics( $this->service( GraphicStore::class ), $folder, $this->service( GraphicOwners::class ), $this->service( GraphicRemoval::class ) ) );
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
}
