<?php
/**
 * The builder's total, its estimate and the phone bar.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;

/**
 * Spec, Price: the total kept in view, in the shop's currency, with the estimate under it while a recommendation fills
 * a slot, and the phone bar that carries both (from BuilderTest, split by job, D-3466).
 */
final class BuilderTotalTest extends BuilderTestCase {

	// Spec (configurator): Milestone 11, the counting total (D-257): the view carries the total in minor units and the
	// shop's way of writing it, so the store can write the frames between one total and the next, and end on the bar's.
	public function test_the_view_gives_the_total_in_minor_units_and_the_shops_currency_for_the_counting_total(): void {
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['view'];
		self::assertSame( ( new FakeMoney() )->settings(), $view['money']['currency'] );
		self::assertGreaterThan( 0, $view['money']['amount'] );
		self::assertSame( ( new FakeMoney() )->text( $view['money']['amount'], 2 ), $view['bar']['amount'], 'the same total the bar shows' );
		self::assertSame( 0, $this->show( new BuildLink() )['view']['money']['amount'], 'nothing picked' );
	}

	// Spec, The total: "On phones it's a bar at the bottom: a small picture of the board, the total, and the next
	// step on its button ("Next: Wheels"). Tapping the total opens the parts list above the bar" (W7).
	public function test_the_phone_bar_holds_the_total_the_parts_and_the_next_step_on_its_button(): void {
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 101 ) ) )['view'];
		self::assertSame(
			array(
				'shown' => true,
				'total'  => 'Total: ' . $view['summary']['total'],
				// The bar shows the amount alone, and reads the sentence to a screen reader: beside the board's
				// picture "Total:" broke the line at 412 pixels, and the bar grew under the thumb (Zach, 16 Nov).
				'amount' => $view['summary']['total'],
				// A part is picked, so the bar keeps the estimate's line while there is none (D-374).
				'started' => true,
				'parts'  => 'Show the parts',
				'hide'  => 'Hide the parts',
				// The footer holds Back beside Next, as the prototype has it; the step's own Back is hidden.
				'back'  => array(
					'shown' => true,
					'url'   => self::url( array( 'deck' => '101', 'step' => 'deck' ) ),
					'text'  => 'Back',
					'label' => 'Back: Deck',
					'ahead' => array(
						'url'   => '',
						'label' => '',
					),
				),
				'next'  => array(
					'shown'    => true,
					'onStep'   => true,
					'onReview' => false,
					'text'     => 'Next: Wheels',
					// What the wheels step's Next will say, shown at this one's press (#228, D-2615).
					'ahead'    => array(
						'text'  => 'Next: Bearings',
						'value' => 'bearings',
					),
					'form'     => 'cbuild-step-form',
					'name'     => 'cbuild[step]',
					'value'    => 'wheels',
					'disabled' => false,
					// The trucks step has no pick yet: the store dims Next, and a press says this (#100).
					'ready'    => false,
					'missing'  => 'Choose your trucks first.',
				),
			),
			// The estimate has a test of its own, below, and who the board is for in BoardForTest.
			array_diff_key( $view['bar'], array_flip( array( 'hasEstimate', 'estimate', 'for' ) ) )
		);
		self::assertSame( $view['step']['next']['text'], $view['bar']['next']['text'], "the step's own Next, sent from its form" );

		$review = $this->show( new BuildLink( self::STREET, null, BuildLink::REVIEW ) )['view']['bar']['next'];
		self::assertSame(
			array(
				'shown'    => true,
				'onStep'   => false,
				'onReview' => true,
				'text'     => 'Add to cart',
				'ahead'    => array(
					'text'  => '',
					'value' => '',
				),
				'form'     => 'cbuild-review-form',
				'name'     => '',
				'value'    => '',
				'disabled' => false,
				// Add to cart says itself whether it is ready: the review's Next is never dimmed (#100).
				'ready'    => true,
				'missing'  => '',
			),
			$review
		);
		self::assertTrue( $this->show( new BuildLink( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 139 ) + self::STREET, null, BuildLink::REVIEW ) )['view']['bar']['next']['disabled'], 'a build that cannot go to the cart' );

		$was   = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301 );
		$panel = $this->show( new BuildLink( array( SlotKey::DECK => 103 ) + $was, $was, SlotKey::TRUCKS ) )['view']['bar'];
		self::assertTrue( $panel['shown'] );
		self::assertFalse( $panel['next']['shown'], 'the panel asks for Use these or Undo, in its own forms' );
		self::assertFalse( $panel['next']['onStep'] || $panel['next']['onReview'], 'so neither of the bar\'s buttons is shown' );
	}

	// Zach, 16 Nov 2026 (#45): the total counts what was picked, and an estimate under it says what a complete board
	// would come to with each recommendation (D-213).
	public function test_the_summary_says_the_estimate_under_the_total_while_a_recommendation_fills_a_slot(): void {
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 101 ) ) )['view'];
		self::assertSame( '$60.00', $view['summary']['total'] );
		self::assertTrue( $view['summary']['hasEstimate'] );
		self::assertMatchesRegularExpression( '/^A complete board from about \$\d+\.\d\d$/', $view['summary']['estimate'] );
		self::assertStringEndsWith( ' Total: $60.00. ' . $view['summary']['estimate'] . '.', $view['status'], 'said once, with the pick' );

		$whole = $this->show( new BuildLink( self::STREET, null, BuildLink::REVIEW ) )['view'];
		self::assertFalse( $whole['summary']['hasEstimate'], 'every slot picked: the total says it all' );
		self::assertStringEndsWith( ' Total: ' . $whole['summary']['total'] . '.', $whole['status'] );
		self::assertFalse( $this->show( new BuildLink() )['view']['summary']['hasEstimate'], 'nothing to estimate before the deck' );
	}

	// Cowork's 0.8.0 review, F2 (#54): on a phone the summary is in the shut parts sheet, so the bar gives the estimate
	// itself, on a line under the amount, while one is given. The amount stays alone (D-207).
	public function test_the_phone_bar_gives_the_estimate_under_its_amount_while_one_is_given(): void {
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 101 ) ) )['view'];
		self::assertSame( '$60.00', $view['bar']['amount'], 'the amount alone' );
		self::assertTrue( $view['bar']['hasEstimate'] );
		self::assertMatchesRegularExpression( '/^Complete from about \$\d+\.\d\d$/', $view['bar']['estimate'] );
		self::assertStringEndsWith( substr( $view['summary']['estimate'], strlen( 'A complete board from about ' ) ), $view['bar']['estimate'], 'the summary\'s amount' );

		$whole = $this->show( new BuildLink( self::STREET, null, BuildLink::REVIEW ) )['view'];
		self::assertFalse( $whole['bar']['hasEstimate'], 'every slot picked: no estimate' );
		self::assertFalse( $this->show( new BuildLink() )['view']['bar']['hasEstimate'], 'nothing before the deck' );
		// F24 (D-374): only a build with a part can be given an estimate, so only it keeps the estimate's line.
		self::assertTrue( $view['bar']['started'] );
		self::assertTrue( $whole['bar']['started'] );
		self::assertFalse( $this->show( new BuildLink() )['view']['bar']['started'], 'a blank build keeps no line' );
	}
}
