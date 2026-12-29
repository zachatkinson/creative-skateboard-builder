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

	// The 1.14.0 audit's ADM-206 and ADM-211: the stored document's reads, the notices' labels and the lines a post
	// keeps name the fields by their keys too. The views' own keys stay literal (D-3982).
	public function test_the_tabs_reads_of_the_assembly_document_name_its_keys(): void {
		foreach ( array( 'src/Admin/BuildTab/AssemblyShown.php', 'src/Admin/BuildTab/Refusals.php', 'src/Admin/BuildTab/PostedTab.php' ) as $file ) {
			$code = SourceCode::code( $file );
			foreach ( AssemblyKeys::all() as $key ) {
				self::assertDoesNotMatchRegularExpression( "/'" . $key . "'(?!\\s*=>)/", $code, $file . ': ' . $key );
			}
		}
	}

	// The 1.14.0 whole read's SRV-14: the Service half W1-7 left, the document the settings write.
	public function test_the_services_assembly_document_names_its_keys(): void {
		$code = SourceCode::code( 'src/Service/AssemblyFields.php' );
		foreach ( AssemblyKeys::all() as $key ) {
			self::assertStringNotContainsString( "'" . $key . "'", $code, $key );
		}
	}
}
