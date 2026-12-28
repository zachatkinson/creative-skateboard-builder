<?php
/**
 * The settings document's choices, named once for their reader and their writer.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ChoiceKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's DOM-14: `KitSettings` read the assembly choice, where the 3D view opens and the board's view by
 * literal keys, and the kit editor's `SettingsDocument` wrote each again, as `SettingsKeys` ended for the switches
 * (D-2335). Structural: reader and writer agree today, so no run can tell them apart; it holds that both name the keys
 * through the constants.
 */
final class ChoiceKeysTest extends TestCase {

	public function test_the_reader_and_the_writer_name_the_choices_through_one_constant_each(): void {
		self::assertSame( array( 'assembly', 'view_3d_opens', 'board_view' ), array( ChoiceKeys::ASSEMBLY, ChoiceKeys::VIEW_OPENS, ShopSwitches::BOARD ) );
		foreach ( array( 'src/Domain/Kit/KitSettings.php', 'src/Service/KitEditor/SettingsDocument.php' ) as $file ) {
			$code = SourceCode::code( $file );
			foreach ( array( "'assembly'", "'view_3d_opens'", "'board_view'" ) as $key ) {
				self::assertStringNotContainsString( $key, $code, $file . ' writes ' . $key );
			}
		}
	}
}
