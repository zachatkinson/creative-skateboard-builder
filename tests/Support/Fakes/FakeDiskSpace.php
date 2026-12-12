<?php
/**
 * A disk whose free space a test sets.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\DiskSpace;

/**
 * Null where the host gives none to read.
 */
final class FakeDiskSpace implements DiskSpace {

	/**
	 * How many times it was read.
	 */
	public int $reads = 0;

	/**
	 * Constructor.
	 *
	 * @param int|null $free The free bytes.
	 */
	public function __construct( public ?int $free = null ) {}

	public function free(): ?int {
		++$this->reads;
		return $this->free;
	}
}
