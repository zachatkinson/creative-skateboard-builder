<?php
/**
 * Site Health's routes: who may ask them, said once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-411. That each route answers only whoever may see Site Health is the routes' integration
 * tests'.
 */
final class SiteHealthRoutesTest extends TestCase {

	public function test_whoever_may_see_site_health_is_said_once(): void {
		self::assertSame( 1, substr_count( SourceCode::code( 'src/Health/SiteHealth.php' ), "current_user_can( 'view_site_health_checks' )" ) );
	}
}
