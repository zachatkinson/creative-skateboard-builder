<?php
/**
 * Elements: a list's choices as the admin kit reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Elements;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-305.
 */
final class ElementsTest extends TestCase {

	public function test_each_choice_is_a_value_as_text_and_its_label_in_order(): void {
		self::assertSame(
			array(
				array(
					'value' => '1',
					'label' => 'Yes',
				),
				array(
					'value' => 'mid',
					'label' => 'Mid',
				),
			),
			Elements::of(
				array(
					1     => 'Yes',
					'mid' => 'Mid',
				)
			)
		);
	}

	public function test_the_field_and_the_table_make_them_here(): void {
		$admin = array_values( array_filter( SourceCode::holding( "'value' => (string) \$value" ), static fn( string $file ): bool => str_starts_with( $file, 'Admin/' ) ) );
		self::assertSame( array( 'Admin/Form/Elements.php' ), $admin );
	}
}
