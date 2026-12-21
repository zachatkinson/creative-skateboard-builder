<?php
/**
 * The assembly fields' names, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Service\AssemblyKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The whole-codebase audit's W1-7 (D-3899): the four assembly fields' names were written in `Service\AssemblyFields`
 * and again in `Admin\BuildTab\AssemblyFields`. The admin reads them from `Service\AssemblyKeys`.
 */
final class AssemblyKeysTest extends TestCase {

	public function test_the_admin_names_the_assembly_fields_by_their_keys(): void {
		$code = SourceCode::code( 'src/Admin/BuildTab/AssemblyFields.php' );
		foreach ( AssemblyKeys::all() as $key ) {
			self::assertStringNotContainsString( "'" . $key . "'", $code );
			self::assertSame( 'assembly.' . $key, AssemblyFields::all()[ $key ]['path'] );
		}
		self::assertSame( AssemblyKeys::all(), Cards::all()[ Cards::KITS ]['terms'] );
	}
}
