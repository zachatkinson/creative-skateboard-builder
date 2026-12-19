<?php
/**
 * HOOKS.md's placement route lists every field of the editor's view the route answers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtView;
use CreativeBranding\SkateboardBuilder\Tests\Support\HooksRow;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's JS-5 (D-2312): the row left out `styles`, which the editor's script reads. A placed
 * graphic's view and the empty one have the same fields (`BuilderGraphicTest`), so the empty one's are read.
 */
final class PlacementAnswerDocTest extends TestCase {

	public function test_the_placement_routes_row_names_each_field_of_the_editors_view_in_order(): void {
		$hooks = HooksRow::of( (string) file_get_contents( __DIR__ . '/../../../docs/HOOKS.md' ), '| `cbuild/v1/graphics/(?P<token>[0-9a-f]{32})/placement` (`PUT`)' );
		self::assertSame( 1, preg_match( '/^.*?answers the editor\'s view: `\{([a-z, ]+)\}`/', $hooks, $found ), 'the placement route\'s row and its answer' );
		self::assertSame( array_keys( ArtView::none() ), explode( ', ', $found[1] ) );
	}
}
