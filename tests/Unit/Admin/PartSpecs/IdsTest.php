<?php
/**
 * The part's specs panel's control IDs.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Ids;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use PHPUnit\Framework\TestCase;

/**
 * D-1176: the panel's fields and the builder's form read a spec's ID from one place, the size chart's as "chart".
 */
final class IdsTest extends TestCase {

	public function test_a_specs_id_is_its_key_with_hyphens_and_the_size_charts_is_chart(): void {
		self::assertSame( 'cbuild-spec', Ids::FIELDS );
		self::assertSame( 'cbuild-spec-deck-width', Ids::field( Ids::FIELDS, 'deck_width' ) );
		self::assertSame( 'cbuild-spec-chart', Ids::field( Ids::FIELDS, SpecWriter::TABLE ) );
		self::assertSame( 'x-wheel-diameter-mm', Ids::field( 'x', 'wheel_diameter_mm' ) );
	}
}
