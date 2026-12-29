<?php
/**
 * The graphics' path, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-302: `GraphicShown` wrote the graphics' path, `/graphics/`, by hand where the routes' answers
 * read `GraphicAnswers::UPLOADS` (COH-12, D-2287). The route registrations keep their path literals, which
 * `tools/api-surface.php` reads and `PrivateAnswersTest` holds to the constant (D-2287); nothing else writes it.
 */
final class GraphicPathTest extends TestCase {

	public function test_the_graphics_path_is_written_only_by_its_constant_and_the_route_registrations(): void {
		self::assertSame( array( 'Rest/GraphicAnswers.php', 'Rest/GraphicRoute.php', 'Rest/PlacementRoute.php' ), SourceCode::matching( "#'/graphics\\b#" ) );
	}
}
