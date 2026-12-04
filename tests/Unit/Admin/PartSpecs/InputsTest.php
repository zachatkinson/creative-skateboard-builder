<?php
/**
 * The names and IDs one part's fields take.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

/**
 * D-1176: the panel's fields and the builder's form read a spec's ID from one place, the size chart's as "chart". The
 * cohesion review's C-38 folded `Ids` into the part's inputs, which hold the prefix.
 */
#[CoversMethod( Inputs::class, 'id' )]
final class InputsTest extends TestCase {

	public function test_a_specs_id_is_its_key_with_hyphens_and_the_size_charts_is_chart(): void {
		self::assertSame( 'cbuild-spec-deck-width', Inputs::product()->id( 'deck_width' ) );
		self::assertSame( 'cbuild-spec-chart', Inputs::product()->id( SpecWriter::TABLE ) );
		self::assertSame( 'cbuild-spec-3-wheel-diameter', Inputs::variation( 3 )->id( 'wheel_diameter' ) );
	}
}
