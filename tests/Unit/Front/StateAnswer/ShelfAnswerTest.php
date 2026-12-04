<?php
/**
 * The shelf's chips, as the answer carries them, on a slot the size rules do not know.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotOptions;
use CreativeBranding\SkateboardBuilder\Domain\Look\Chip;
use CreativeBranding\SkateboardBuilder\Domain\Look\ChipGroup;
use CreativeBranding\SkateboardBuilder\Domain\Look\Listing;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ShelfAnswer;
use CreativeBranding\SkateboardBuilder\Service\ShelfView;
use CreativeBranding\SkateboardBuilder\Service\StateStep;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * A shop may add a slot of its own, such as lights, which has no size spec: its chips are named by the shop's
 * attributes, and none is taken for a size.
 */
final class ShelfAnswerTest extends TestCase {

	public function test_a_slot_with_no_size_names_its_chips_by_the_shops_attributes(): void {
		$slots            = KitDocuments::slots();
		$slots['slots'][] = array(
			'key'      => 'lights',
			'label'    => 'Lights',
			'required' => false,
			'units'    => 1,
		);
		$slot = KitDocuments::kit( $slots )->slots->get( 'lights' );
		self::assertNotNull( $slot );
		$listing = new Listing(
			array(),
			array(),
			array(
				new ChipGroup( 'brand', array( new Chip( 'glow', 3, false ) ) ),
				new ChipGroup( 'pa_colour', array( new Chip( 'red', 2, true ) ) ),
			),
			array(),
			3,
			3,
			null
		);
		$view = new ShelfView( $listing, array( 'brand' => array( 'glow' => 'Glow' ), 'pa_colour' => array( 'red' => 'Red' ) ), array(), '', 'recommended', '', array( 'pa_colour' => 'Colour' ) );
		$said = ShelfAnswer::of( $view, 'lights', static fn(): never => throw new LogicException( 'no look is listed' ), new StateStep( $slot, new SlotOptions( 'lights', array(), array() ), null, null ) );
		self::assertSame(
			array(
				array(
					'name'  => 'brand',
					'label' => 'Brand',
					'chips' => array(
						array(
							'value'    => 'glow',
							'label'    => 'Glow',
							'count'    => 3,
							'selected' => false,
						),
					),
				),
				array(
					'name'  => 'pa_colour',
					'label' => 'Colour',
					'chips' => array(
						array(
							'value'    => 'red',
							'label'    => 'Red',
							'count'    => 2,
							'selected' => true,
						),
					),
				),
			),
			$said['chips']
		);
	}
}
