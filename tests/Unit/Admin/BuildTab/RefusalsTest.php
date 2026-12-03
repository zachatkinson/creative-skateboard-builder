<?php
/**
 * What the Build tab says of what it refused.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Refusals;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-95: the save's three notices of its own are worded where the tab's refusals are.
 */
#[CoversMethod( Refusals::class, 'typedOver' )]
#[CoversMethod( Refusals::class, 'unoffered' )]
#[CoversMethod( Refusals::class, 'unsized' )]
final class RefusalsTest extends TestCase {

	public function test_the_saves_own_notices_are_worded_with_the_refusals(): void {
		self::assertSame( 'Width guide: the rows you typed were not saved, since "Use the builder\'s rows" is ticked. Untick it and save again to keep them.', Refusals::typedOver() );
		self::assertSame( 'Street holds Venture 5.6, which the Trucks slot doesn\'t offer now. The preset is kept, hidden from shoppers until the part is offered again, and the Catalogue check lists it.', Refusals::unoffered( 'Street', 'Venture 5.6', 'Trucks' ) );
		self::assertSame( '1 part the Wheels slot takes has no set size, so the builder cannot tell how many a build needs and does not offer it. Fill in Number in a set on its Part specs.', Refusals::unsized( 1, 'Wheels' ) );
		self::assertSame( '3 parts the Wheels slot takes have no set size, so the builder cannot tell how many a build needs and does not offer them. Fill in Number in a set on their Part specs.', Refusals::unsized( 3, 'Wheels' ) );
	}
}
