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
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;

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
}
