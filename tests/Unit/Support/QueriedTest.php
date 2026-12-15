<?php
/**
 * A field of the address is read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's after-fixes N-2 (D-3621): D-3571 gave the posted form's text one reader, `Posted::text()`,
 * and the address's was still written inline: as text in GraphicReviewActions, TicketPage (three) and SaveBuildState, as
 * a key in GraphicReviewBox, ScreenNotice, SettingsHooks, BuilderRequest and GraphicView, and as a number in
 * GraphicReviewActions (two), SpecTablesScreen and GraphicView. `Support\Queried` reads each.
 */
final class QueriedTest extends TestCase {

	public function test_a_field_of_the_address_is_read_in_one_place(): void {
		self::assertSame( array( 'Support/Queried.php' ), SourceCode::matching( '/isset\(\s*\$_GET\[[^\]]+\]\s*\)\s*&&\s*is_string\(/' ) );
	}
}
