<?php
/**
 * The part's panel's fields, each named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Chart;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelFields;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-6 (D-2348): the panel's fields were named by their keys written out in the panel,
 * its groups, its builder fields, the layer's save and the Catalogue check, so a key changed in the form and not the
 * save would have saved nothing; and the chart's ID was `chart` written beside `Chart::KEY`.
 */
final class PanelFieldsTest extends TestCase {

	public function test_the_chart_is_drawn_under_its_own_key(): void {
		self::assertSame( 'cbuild-spec-' . Chart::KEY, Inputs::product()->id( PanelFields::TABLE ) );
		self::assertSame( SpecWriter::TABLE, PanelFields::TABLE );
	}

	public function test_no_file_writes_a_fields_key_of_its_own(): void {
		$root  = dirname( __DIR__, 4 ) . '/src/Admin/';
		$found = array();
		foreach ( array( 'PartSpecsPanel.php', 'PartSpecs/Groups.php', 'PartSpecs/InBuilderFields.php', 'PartSpecs/LayerSave.php', 'PartSpecs/Inputs.php', 'Check/FindingPlace.php' ) as $file ) {
			$code = (string) file_get_contents( $root . $file );
			foreach ( array( "'specs'", "'spec_table'", "'layer'", "'not_offered'", "'rank'", "'chart'" ) as $key ) {
				if ( str_contains( $code, $key ) ) {
					$found[] = $file . ': ' . $key;
				}
			}
		}
		self::assertSame( array(), $found );
	}
}
