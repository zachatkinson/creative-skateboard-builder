<?php
/**
 * ChartProblem and ImportProblem.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\ChartProblem;
use CreativeBranding\SkateboardBuilder\Service\ImportProblem;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-7 (D-3336): `SpecTableEditor` and `TypedChart` each built a chart's problem in a private
 * static of the same body, and `SpecWriter`, `SpecRow` and `PackColumn` an import's, four of them inline. Each shape is
 * built in one place; `ImportState`'s refused row, which holds the row and the part too, is another shape.
 */
#[CoversClass( ChartProblem::class )]
#[CoversClass( ImportProblem::class )]
final class ProblemShapesTest extends TestCase {

	public function test_each_problem_is_built_with_its_shapes_keys(): void {
		self::assertSame( array( 'row' => 3, 'field' => 'size', 'code' => 'size_long' ), ChartProblem::of( 3, 'size', 'size_long' ) );
		self::assertSame( array( 'key' => 'deck_width', 'code' => 'not_a_measure', 'text' => '8 1/4"x' ), ImportProblem::of( 'deck_width', 'not_a_measure', '8 1/4"x' ) );
	}

	public function test_no_other_service_builds_either_shape(): void {
		$shapes = array(
			'ChartProblem.php'  => '/array\(\s*\'row\'\s*=>[^\n]*\n\s*\'field\'\s*=>[^\n]*\n\s*\'code\'\s*=>/',
			'ImportProblem.php' => '/array\(\s*\'key\'\s*=>[^\n]*\n\s*\'code\'\s*=>[^\n]*\n\s*\'text\'\s*=>/',
		);
		$copies = array();
		// Every file under src/Service, KitEditor/ too (the 1.14.0 audit's TUNIT-13).
		foreach ( SourceCode::files( 'src/Service' ) as $file ) {
			foreach ( $shapes as $home => $shape ) {
				if ( basename( $file ) !== $home && 1 === preg_match( $shape, SourceCode::code( $file ) ) ) {
					$copies[] = basename( $file ) . ': ' . $home;
				}
			}
		}
		sort( $copies );
		self::assertSame( array(), $copies );
	}
}
