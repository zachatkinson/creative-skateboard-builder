<?php
/**
 * A rule, a value or a message the plugin's code reads has one home.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's minor DRY findings 5, 6, 10, 11 and 15 (D-3730): each was a value or a one-line read
 * with a home already, written again where no tool looked. Each is read from the code alone, a comment left out.
 */
final class OneHomeTest extends TestCase {

	public function test_a_graphics_token_is_matched_by_the_domains_rule_and_the_must_use_files_copy_is_read_by_that_file_alone(): void {
		self::assertSame( array( 'Install/NetworkFile.php' ), SourceCode::holding( 'GraphicKeys::TOKEN' ) );
	}

	public function test_a_parts_stored_specs_are_read_from_its_meta_in_one_class(): void {
		self::assertSame( array( 'Support/PartSpecsMeta.php' ), SourceCode::holding( 'Options::META_SPECS, true' ) );
	}

	public function test_the_quality_of_the_plugins_images_is_one_number(): void {
		self::assertSame( array( 'Adapter/WpLayerRenditions.php' ), SourceCode::matching( '/const int QUALITY = 82;/' ) );
	}

	public function test_what_my_builds_is_called_is_written_once(): void {
		self::assertSame( array( 'Front/MyBuildsName.php' ), SourceCode::holding( "__( 'My builds', 'creative-skateboard-builder' )" ) );
	}

	public function test_the_wheels_bearings_rule_is_asked_of_one_class(): void {
		self::assertSame( array( 'Service/StateBearings.php' ), SourceCode::holding( 'BearingRule::comesWith( $state' ) );
		self::assertSame( array(), SourceCode::matching( '/\bself::bearingsIncluded\(|Builder::bearingsIncluded\(/' ), 'the old member is passed on to by nothing of this release' );
	}

	// The 1.14.0 re-read's RR-F-1 (D-4217): ROT-F-204's rule, that a brand the shop has no name for is left out, was
	// written in the step's filters and again in the shelf's chips, each testing an empty name its own way.
	public function test_a_brand_the_shop_has_no_name_for_is_left_out_by_one_rule(): void {
		self::assertSame(
			array( 'Front/BuildName.php', 'Front/StateAnswer.php', 'Front/StateAnswer/PictureAnswer.php', 'Front/StateAnswer/ShelfAnswer.php', 'Front/StateAnswer/StepFilters.php' ),
			SourceCode::holding( 'BrandLabel::' ),
			'the filters, the chips, the picture\'s box, the build name and the filter a link keeps ask the one rule'
		);
		self::assertSame( array(), SourceCode::matching( '/\$(names|brands)\[\s*\$(brand|part->brand)\s*\]\s*\?\?\s*\'\'/' ), 'no brand name read with its own empty test' );
		self::assertSame( array(), SourceCode::matching( '/Shelf::BRAND === \$group \? \'\'/' ), 'nor the chips\' copy' );
	}
}
