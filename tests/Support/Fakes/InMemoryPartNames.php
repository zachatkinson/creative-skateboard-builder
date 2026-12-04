<?php
/**
 * Parts' names, in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\PartNames;

/**
 * The names a test gives, and each read asked of them.
 */
final class InMemoryPartNames implements PartNames {

	/**
	 * Each read's IDs, in order.
	 *
	 * @var list<list<int>>
	 */
	public array $reads = array();

	/**
	 * Constructor.
	 *
	 * @param array<int, string> $names Parts' names by ID.
	 */
	public function __construct( public array $names = array() ) {}

	/**
	 * The names of these parts that the test gave.
	 *
	 * @param int ...$ids Parts' IDs.
	 * @return array<int, string>
	 */
	public function names( int ...$ids ): array {
		$this->reads[] = $ids;
		return array_intersect_key( $this->names, array_flip( $ids ) );
	}
}
