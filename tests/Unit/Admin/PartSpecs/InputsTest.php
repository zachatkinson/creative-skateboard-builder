<?php
/**
 * The names and IDs one part's fields take.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Chart;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelFields;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-1176: the panel's fields and the builder's form read a spec's ID from one place, the size chart's as "chart". The
 * cohesion review's C-38 folded `Ids` into the part's inputs, which hold the prefix.
 */
#[CoversClass( Inputs::class )]
final class InputsTest extends TestCase {

	public function test_a_specs_id_is_its_key_with_hyphens_and_the_size_charts_is_chart(): void {
		self::assertSame( 'cbuild-spec-deck-width', Inputs::product()->id( 'deck_width' ) );
		self::assertSame( 'cbuild-spec-chart', Inputs::product()->id( SpecWriter::TABLE ) );
		self::assertSame( 'cbuild-spec-3-wheel-diameter', Inputs::variation( 3 )->id( 'wheel_diameter' ) );
	}

	protected function tearDown(): void {
		unset( $_POST['cbuild_rank'], $_POST['cbuild_variation_rank'], $_POST['product-type'] );
	}

	// TEST-1 (D-2140): the rest of what a part's inputs say, which no unit test ran.
	public function test_a_products_fields_are_named_alone_and_a_variations_by_its_row(): void {
		$product   = Inputs::product();
		$variation = Inputs::variation( 3 );
		// The prefix is the class's own from 1.14.0 (the audit's ADM-314): what it gives is each control's id.
		self::assertSame( array( 'cbuild-spec-deck-width', '' ), array( $product->id( 'deck_width' ), $product->suffix ) );
		self::assertSame( array( 'cbuild-spec-3-deck-width', '-3' ), array( $variation->id( 'deck_width' ), $variation->suffix ) );
		self::assertSame( 'cbuild-spec-3-' . Chart::KEY, $variation->id( PanelFields::TABLE ), 'the table is the chart' );
		self::assertFalse( $product->variable() );
		self::assertTrue( $variation->variable() );
		self::assertTrue( Inputs::variation( 0 )->variable(), 'the first row is a variation too' );
		self::assertSame( 'cbuild_rank', $product->name( 'rank' ) );
		self::assertSame( 'cbuild_variation_rank[3]', $variation->name( 'rank' ) );
	}

	public function test_a_products_field_is_read_unslashed_and_a_missing_one_is_null(): void {
		self::assertNull( Inputs::product()->sent( 'rank' ) );
		$_POST['cbuild_rank'] = 'Tom\\\'s';
		self::assertSame( 'Tom\'s', Inputs::product()->sent( 'rank' ) );
	}

	public function test_a_variations_field_is_its_rows_entry_unslashed(): void {
		self::assertNull( Inputs::variation( 3 )->sent( 'rank' ) );
		$_POST['cbuild_variation_rank'] = 'not a list';
		self::assertNull( Inputs::variation( 3 )->sent( 'rank' ) );
		$_POST['cbuild_variation_rank'] = array(
			2 => '7',
			3 => 'Tom\\\'s',
		);
		self::assertSame( 'Tom\'s', Inputs::variation( 3 )->sent( 'rank' ) );
		self::assertSame( '7', Inputs::variation( 2 )->sent( 'rank' ) );
		self::assertNull( Inputs::variation( 4 )->sent( 'rank' ) );
		self::assertNull( Inputs::product()->sent( 'rank' ), 'a product reads its own field, not the variations\'' );
	}

	public function test_a_form_was_sent_for_a_variation_or_with_the_products_type(): void {
		self::assertFalse( Inputs::product()->formSent() );
		self::assertTrue( Inputs::variation( 0 )->formSent() );
		$_POST['product-type'] = 'simple';
		self::assertTrue( Inputs::product()->formSent() );
	}
}
