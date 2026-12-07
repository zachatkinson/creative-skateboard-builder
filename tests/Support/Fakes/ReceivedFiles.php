<?php
/**
 * Every file counted as the request's upload, or none.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\SentFiles;

/**
 * The tests' stand-in for PHP's record of uploads, which a test's copy of a fixture is never in (D-2230).
 */
final class ReceivedFiles implements SentFiles {

	/**
	 * Constructor.
	 *
	 * @param bool $received What it answers for every path.
	 */
	public function __construct( public bool $received = true ) {}

	public function received( string $path ): bool {
		return $this->received && '' !== $path;
	}
}
