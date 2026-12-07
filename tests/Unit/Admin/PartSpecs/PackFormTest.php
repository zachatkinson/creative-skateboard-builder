<?php
/**
 * A pack's card in the Part specs panel's form.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackForm;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the form is drawn from what PackForm::fields() read of the product, which the integration suite's
 * PackSaveTest and WheelPackTest run; drawing it needs no product.
 */
final class PackFormTest extends TestCase {

	public function test_no_pack_fields_draw_no_form(): void {
		self::assertNull( PackForm::form( null, 'cbuild-pack' ) );
	}

	public function test_a_pack_draws_its_wheels_and_its_mixed_box_in_one_card_open_when_it_holds_one(): void {
		$form = PackForm::form( self::pack( true, true ), 'cbuild-pack' );
		self::assertNotNull( $form );
		self::assertSame(
			array(
				'id'     => 'cbuild-pack',
				'fields' => array(
					array(
						'id'      => PackForm::WHEELS,
						'name'    => '',
						'label'   => 'Wheels in this pack',
						'type'    => 'text',
						'value'   => '',
						'control' => 'drawn',
						'drawn'   => 'cbuild-spec-pack-wheels-field',
					),
					array(
						'id'          => PackForm::MIXED,
						'name'        => 'cbuild_pack_mixed',
						'label'       => 'Mixed pack',
						'type'        => 'boolean',
						'value'       => '1',
						'description' => 'Ticked, each photo is a wheel.',
					),
				),
				'cards'  => array(
					array(
						'id'     => 'pack',
						'label'  => 'Mixed pack',
						'fields' => array( PackForm::WHEELS, PackForm::MIXED ),
						'open'   => true,
					),
				),
				'errors' => array(),
				'leave'  => true,
			),
			$form->toArray()
		);
		self::assertSame( 'cbuild-spec-pack-mixed', $form->control( PackForm::MIXED ) );
	}

	public function test_a_pack_that_holds_none_is_shut_and_its_box_unticked(): void {
		$said = PackForm::form( self::pack( false, false ), 'cbuild-pack' )?->toArray();
		self::assertSame( '', $said['fields'][1]['value'] ?? null );
		self::assertSame( array( false, '' ), array( $said['cards'][0]['open'] ?? null, $said['cards'][0]['summary'] ?? null ) );
	}

	/**
	 * @return array{id: string, label: string, open: bool, mixed: array{id: string, name: string, checked: bool, label: string, note: string}}
	 */
	private static function pack( bool $open, bool $checked ): array {
		return array(
			'id'    => 'cbuild-spec-pack-wheels',
			'label' => 'Wheels in this pack',
			'open'  => $open,
			'mixed' => array(
				'id'      => 'cbuild-spec-pack-mixed',
				'name'    => 'cbuild_pack_mixed',
				'checked' => $checked,
				'label'   => 'Mixed pack',
				'note'    => 'Ticked, each photo is a wheel.',
			),
		);
	}
}
