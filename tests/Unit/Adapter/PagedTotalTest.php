<?php
/**
 * The total a paginated query gave.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PagedTotal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-51: `wc_get_orders()` and `wc_get_products()` with `paginate` give an object whose
 * `total` counts every match; anything else counts none.
 */
final class PagedTotalTest extends TestCase {

	/**
	 * @return array<string, array{mixed, int}>
	 */
	public static function found(): array {
		return array(
			'a count'                 => array( (object) array( 'total' => 12 ), 12 ),
			'a count written as text' => array( (object) array( 'total' => '7' ), 7 ),
			'no count'                => array( (object) array( 'orders' => array() ), 0 ),
			'a count that is no number' => array( (object) array( 'total' => 'many' ), 0 ),
			'a list, not the object'  => array( array( 'total' => 5 ), 0 ),
			'nothing'                 => array( null, 0 ),
			'a bare number'           => array( 4, 0 ),
		);
	}

	#[DataProvider( 'found' )]
	public function test_the_total_or_none( mixed $found, int $total ): void {
		self::assertSame( $total, PagedTotal::of( $found ) );
	}
}
