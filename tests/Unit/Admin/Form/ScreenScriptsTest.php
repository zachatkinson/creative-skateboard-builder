<?php
/**
 * A screen's script handles and a table's mount, each made once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\MountShell;
use CreativeBranding\SkateboardBuilder\Admin\Form\TableShell;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-15 (D-2348): `KitAssets` joined a script's dependencies by `BuiltScript::needs()`'s
 * rule written out three times and built a screen's handle three times, and a table's mount was opened by `TableMount`
 * and `TableExtras` apart. `KitAssets` registers WordPress's scripts, so the admin screens' integration tests prove
 * what it loads; this reads that it asks the rule.
 */
final class ScreenScriptsTest extends TestCase {

	public function test_a_tables_mount_is_opened_one_way(): void {
		$description = array( 'id' => 't' );
		self::assertSame( MountShell::open( TableShell::CLASS_NAME, 't', $description, '' ), TableShell::open( 't', $description ) );
		// Every file of src/, read by SourceCode (the 1.11.0 release audit's ALL-K2-26).
		self::assertSame( array( 'Admin/Form/TableExtras.php', 'Admin/Form/TableMount.php' ), SourceCode::holding( 'TableShell::open(' ) );
		self::assertSame( array( 'Admin/Form/TableShell.php' ), SourceCode::matching( '/[\'"]cbuild-table[\'"]/' ) );
	}

	public function test_a_screens_scripts_are_joined_by_the_builds_rule(): void {
		$code = SourceCode::code( 'src/Admin/Form/KitAssets.php' );
		self::assertDoesNotMatchRegularExpression( '/array_unique\(\s*array_merge\(/', $code, 'in any spacing' );
		self::assertSame( 3, substr_count( $code, 'BuiltScript::needs(' ) );
		self::assertSame( 1, substr_count( $code, "'cbuild-admin-'" ), 'the screen\'s handle made once' );
	}
}
