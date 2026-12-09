<?php
/**
 * A print file maker that records what it is asked.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Port\PrintImages;

/**
 * Says it made each file, or none.
 */
final class FakePrintImages implements PrintImages {

	/**
	 * Whether it says the file is made.
	 */
	public bool $makes = true;

	/**
	 * Each file asked for: from, the layout, to and the type.
	 *
	 * @var list<array{string, PrintLayout, string, string}>
	 */
	public array $made = array();

	public function make( string $from, PrintLayout $layout, string $to, string $type ): bool {
		$this->made[] = array( $from, $layout, $to, $type );
		return $this->makes;
	}
}
