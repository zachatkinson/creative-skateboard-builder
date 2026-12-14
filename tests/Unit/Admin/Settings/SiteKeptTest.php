<?php
/**
 * What the Graphics the site keeps field says of how many it keeps now.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TabForm;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Words\CountWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.9.0 review, #297 (D-2732): the settings card says how many graphics no order holds the site keeps now,
 * against Graphics the site keeps, on the page with no script beside the field and read with it, and in the admin kit
 * as a line after the field in the graphics' card. Nothing where the count is not given.
 */
#[CoversClass( Terms::class )]
#[CoversClass( TabForm::class )]
#[CoversClass( CountWords::class )]
final class SiteKeptTest extends TestCase {

	public function test_the_page_with_no_script_says_the_count_under_graphics_the_site_keeps_alone(): void {
		$rows = Terms::rows( array( 'graphic_site_count' => '50' ), null, new SiteCount( 12, 50 ) );
		self::assertSame( 'The site keeps 12 graphics no order holds, of the 50 it allows.', $rows['graphic_site_count']['kept'] );
		self::assertSame( '', $rows['graphic_count']['kept'], 'no other field' );
		self::assertSame( 'The site keeps 1 graphic no order holds, of the 1,000 it allows.', Terms::rows( array(), null, new SiteCount( 1, 1000 ) )['graphic_site_count']['kept'], 'one, and the limit with its separator' );
		self::assertSame( '', Terms::rows( array( 'graphic_site_count' => '50' ) )['graphic_site_count']['kept'], 'no count given' );
	}

	public function test_the_admin_kit_says_it_after_the_field_in_the_graphics_card(): void {
		$form = TabForm::of( array(), array(), array(), Errors::none(), null, new SiteCount( 12, 50 ) )->toArray();
		self::assertIsArray( $form['fields'] );
		self::assertIsArray( $form['cards'] );
		$fields = array_column( $form['fields'], null, 'id' );
		self::assertSame( array( 'Kept now', 'The site keeps 12 graphics no order holds, of the 50 it allows.', true ), array( $fields['graphics_kept']['label'] ?? null, $fields['graphics_kept']['value'] ?? null, $fields['graphics_kept']['readOnly'] ?? null ) );
		self::assertSame( array( 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphics_kept', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_space_margin' ), $form['cards'][4]['fields'] );
		$none = TabForm::of( array(), array(), array(), Errors::none() )->toArray();
		self::assertIsArray( $none['fields'] );
		self::assertIsArray( $none['cards'] );
		self::assertNotContains( 'graphics_kept', array_column( $none['fields'], 'id' ), 'no count given' );
		self::assertNotContains( 'graphics_kept', $none['cards'][4]['fields'] );
	}
}
