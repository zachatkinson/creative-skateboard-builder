<?php
/**
 * A pack's card in the Part specs panel's form.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackCard;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackForm;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140, D-2141): the card and the form are drawn from what PackForm::fields() read of the product, which the
 * integration suite's PackSaveTest and WheelPackCardTest run; drawing them needs no product.
 */
final class PackFormTest extends TestCase {

	/**
	 * Wheels never asked for.
	 *
	 * @return list<array{id: int, label: string}>
	 */
	private static function unasked(): array {
		self::fail( 'the wheels were named for a card not drawn' );
	}

	public function test_the_card_is_drawn_with_the_packs_wheels_and_box_named_for_the_product(): void {
		$card = PackCard::of(
			array(
				'wheels' => array( 40, 41 ),
				'mixed'  => true,
			),
			array( 'deck' ),
			Inputs::product(),
			7,
			static fn(): array => array(
				array(
					'id'    => 40,
					'label' => 'Wheel',
				),
			)
		);
		self::assertSame(
			array(
				'id'          => Inputs::product()->id( PackForm::WHEELS ),
				'name'        => Inputs::product()->name( PackForm::WHEELS ) . '[]',
				'marker'      => Inputs::product()->name( PackForm::MARKER ),
				'label'       => 'Wheels in this pack',
				'note'        => 'Where this product is a pack of different wheels, the wheels sold alone that are in it, in order, four at most. The 3D view gives each wheel the face of its photo.',
				'placeholder' => 'Search for a wheel',
				'own'         => 7,
				'open'        => true,
				'wheels'      => array(
					array(
						'id'    => 40,
						'label' => 'Wheel',
					),
				),
				'order'       => array(
					'label'     => 'Order of the wheels in this pack',
					'up'        => 'Move up',
					'down'      => 'Move down',
					'upNamed'   => 'Move up %s',
					'downNamed' => 'Move down %s',
					'moved'     => '%1$s is now wheel %2$s of %3$s.',
				),
				'mixed'       => array(
					'id'      => Inputs::product()->id( PackForm::MIXED ),
					'name'    => Inputs::product()->name( PackForm::MIXED ),
					'checked' => true,
					'label'   => 'Mixed pack',
					'note'    => 'Ticked, with no wheel listed, faces come from the first four gallery photos, or from a product photo of all four in a square or a row.',
				),
			),
			$card
		);
	}

	public function test_a_wheels_part_with_no_pack_draws_the_card_shut_and_unticked(): void {
		$card = PackCard::of(
			array(
				'wheels' => array(),
				'mixed'  => false,
			),
			array( 'bearings', 'wheels' ),
			Inputs::product(),
			7,
			static fn(): array => array()
		);
		self::assertFalse( $card['open'] ?? null );
		self::assertFalse( $card['mixed']['checked'] ?? null );
		self::assertSame( array(), $card['wheels'] ?? null );
	}

	public function test_no_card_on_a_variation_or_on_a_part_no_wheels_slot_takes_that_holds_no_pack(): void {
		$none = array(
			'wheels' => array(),
			'mixed'  => false,
		);
		$held = array(
			'wheels' => array( 40 ),
			'mixed'  => false,
		);
		self::assertNull( PackCard::of( $held, array( 'wheels' ), Inputs::variation( 2 ), 7, self::unasked( ... ) ) );
		self::assertNull( PackCard::of( $none, array( 'deck' ), Inputs::product(), 7, self::unasked( ... ) ) );
		self::assertNull( PackCard::of( $none, array(), Inputs::product(), 7, self::unasked( ... ) ) );
		self::assertTrue( PackCard::of( $held, array( 'deck' ), Inputs::product(), 7, static fn(): array => array() )['open'] ?? null, 'a pack can be taken off a part no kit takes now' );
	}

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
						// ALL-B-5 (D-2395): the card is not named as the tick in it is.
						'label'  => 'Wheel pack',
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
