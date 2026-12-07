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
 * Says it made each file in the colours set, or in none.
 */
final class FakePrintImages implements PrintImages {

	/**
	 * What it answers: `srgb`, `cmyk`, or null for a file not made.
	 */
	public ?string $colour = 'srgb';

	/**
	 * Each file asked for: from, the layout, to, the type and whether CMYK was asked.
	 *
	 * @var list<array{string, PrintLayout, string, string, bool}>
	 */
	public array $made = array();

	public function make( string $from, PrintLayout $layout, string $to, string $type, bool $cmyk ): ?string {
		$this->made[] = array( $from, $layout, $to, $type, $cmyk );
		return $this->colour;
	}
}
