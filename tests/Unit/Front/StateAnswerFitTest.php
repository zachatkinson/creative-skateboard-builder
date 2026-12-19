<?php
/**
 * The state route's answer: what fits, what is hidden and why, and the change a pick brings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, How it fits: the options with their fit, how many were hidden and why, and any change list.
 */
final class StateAnswerFitTest extends TestCase {

	use StateAnswerFixture;

	public function test_a_later_step_lists_what_fits_hides_the_rest_with_why_and_marks_the_part_it_recommends(): void {
		$answer = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS );

		self::assertSame( SlotKey::TRUCKS, $answer['step'] );
		self::assertFalse( $answer['ready'], 'the trucks and the rest are still to pick (D-213)' );
		self::assertSame( array( 149 ), self::ids( $answer['options'] ) );
		self::assertTrue( $answer['options'][0]['recommended'] );
		self::assertFalse( $answer['options'][0]['picked'] );
		self::assertSame( array( 139, 144, 169 ), self::ids( $answer['hidden'] ) );
		self::assertSame( 'block', $answer['hidden'][0]['fit'] );
		self::assertSame(
			array(
				array(
					'rule'     => 'r1',
					'code'     => 'deck_above_range',
					'severity' => 'block',
					'text'     => 'The trucks are made for decks from 7.8″ to 8.2″ wide. The deck is 8.5″.',
					'short'    => '',
				),
			),
			$answer['hidden'][0]['messages']
		);
		self::assertSame( InMemoryPartCards::listed( 139 ), $answer['hidden'][0]['card'] );

		$trucks = self::step( $answer, SlotKey::TRUCKS );
		self::assertNull( $trucks['picked'] );
		self::assertSame( 149, $trucks['recommended'] );
		self::assertSame( 1, $trucks['offered'] );
		self::assertSame( 3, $trucks['hidden'] );
		self::assertSame(
			array(
				array(
					'rule'    => 'r1',
					'code'    => 'deck_above_range',
					'count'   => 2,
					'message' => '2 parts hidden: the trucks are made for another width of deck.',
				),
				array(
					'rule'    => 'r1',
					'code'    => 'deck_below_range',
					'count'   => 1,
					'message' => '1 part hidden: the trucks are made for another width of deck.',
				),
			),
			$trucks['groups']
		);
		self::assertSame( 103, self::step( $answer, SlotKey::DECK )['picked'] );
		// A step that is not on show still says what it recommends, and lists nothing.
		self::assertSame( 302, self::step( $answer, SlotKey::WHEELS )['recommended'] );
		self::assertSame( 3, self::step( $answer, SlotKey::WHEELS )['offered'] );

		// The total counts the pick, named from its card; the estimate adds each recommendation (D-213).
		self::assertSame(
			array(
				array(
					'slot'     => SlotKey::DECK,
					'part'     => 103,
					'name'     => 'Part 103',
					'quantity' => 1,
					'price'    => self::money( 7000, '$70.00' ),
					'charged'  => self::money( 7000, '$70.00' ),
					'total'    => self::money( 7000, '$70.00' ),
				),
			),
			$answer['total']['lines']
		);
		self::assertSame( self::money( 7000, '$70.00' ), $answer['total']['parts'] );
		self::assertSame( self::money( 7000, '$70.00' ), $answer['total']['total'] );
		self::assertSame( self::money( 18300, '$183.00' ), $answer['total']['estimate'] );
		self::assertSame( array( array( 149, 139, 144, 169, 103 ) ), $this->cards->asked, 'One call: the options on show, then the parts the total counts, each once.' );
	}

	public function test_the_estimate_is_the_board_with_each_recommendation_and_is_gone_once_every_slot_is_picked(): void {
		self::assertNull( $this->answer()['total']['estimate'], 'nothing to recommend before the deck' );
		self::assertNull( $this->answer( Shop::COMPLETE )['total']['estimate'], 'everything picked: the total is the whole board' );

		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10' ) );
		$deck                  = $this->answer( array( SlotKey::DECK => 103 ), null, null, true );
		$whole                 = $this->answer( Shop::COMPLETE, null, null, true );
		self::assertSame( $whole['total']['total'], $deck['total']['estimate'], 'with the fee and the discount, as the total' );
		self::assertSame( self::money( 17970, '$179.70' ), $deck['total']['estimate'] );
	}

	public function test_the_pick_is_marked_and_a_pick_the_build_blocks_is_among_the_hidden_with_its_reason(): void {
		$picked = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::DECK );
		self::assertSame( array( false, false, true ), array_column( $picked['options'], 'picked' ) );

		$blocked = $this->answer(
			array(
				SlotKey::DECK   => 103,
				SlotKey::TRUCKS => 139,
			),
			SlotKey::TRUCKS
		);
		self::assertFalse( $blocked['ready'] );
		self::assertSame( array( true, false, false ), array_column( $blocked['hidden'], 'picked' ) );
		self::assertSame( array( false ), array_column( $blocked['options'], 'recommended' ), 'A step with a pick starts on nothing else.' );
		$pair = array_values( array_filter( $blocked['problems'], static fn( array $problem ): bool => 'part_blocked' === $problem['code'] ) );
		self::assertSame( array( SlotKey::DECK, SlotKey::TRUCKS ), array_column( $pair, 'slot' ), 'Both parts of the pair that does not fit.' );
		$problem = $pair[1];
		self::assertSame( 'part_blocked', $problem['code'] );
		self::assertSame( 139, $problem['part'] );
		self::assertSame( 'Trucks: the part chosen does not fit the rest of the build. Choose another part, or change the parts it does not fit.', $problem['message'] );
		self::assertSame( 'deck_above_range', $problem['messages'][0]['code'] );
	}

	public function test_an_option_carries_every_finding_that_reads_it_notes_included(): void {
		// Trucks that give no largest wheel: the rule takes the usual one for their height, and says so.
		$specs                    = array(
			'baseplate'     => 'new_school',
			'axle_diameter' => '8',
			'set_size'      => 2,
		);
		$parts                    = Shop::parts();
		$parts[ SlotKey::TRUCKS ] = array( Shop::priced( Parts::indy( '139', $specs ), 5000 ), Shop::priced( Parts::indy( '149', $specs ), 5400 ) );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$answer = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS );

		self::assertSame( array( 'limit_from_class' ), array_column( $answer['options'][0]['messages'], 'code' ) );
		self::assertSame( 'fits', $answer['options'][0]['fit'], 'A note is no warning.' );
		self::assertEqualsCanonicalizing( array( 'deck_above_range', 'limit_from_class' ), array_column( $answer['hidden'][0]['messages'], 'code' ) );
		self::assertEqualsCanonicalizing( array( 'block', 'fits' ), array_column( $answer['hidden'][0]['messages'], 'severity' ) );
	}

	public function test_a_pick_not_taken_is_named_by_its_slots_label_or_by_its_key_where_the_kit_has_no_such_slot(): void {
		$answer = $this->answer(
			array(
				SlotKey::DECK => 139,
				'sail'        => 5,
			)
		);
		self::assertSame(
			array(
				array(
					'code'     => 'part_not_in_slot',
					'slot'     => SlotKey::DECK,
					'part'     => 139,
					'message'  => 'Deck: the part chosen is not one this kit offers here. Choose another part.',
					'messages' => array(),
				),
				array(
					'code'     => 'slot_unknown',
					'slot'     => 'sail',
					'part'     => 5,
					'message'  => 'This kit has no slot called "sail". Start the build again.',
					'messages' => array(),
				),
			),
			$answer['refused']
		);
		self::assertSame( array( array( 101, 102, 103 ) ), $this->cards->asked, 'A part that was refused has no card asked for.' );
	}

	public function test_a_change_that_breaks_a_later_pick_comes_with_what_is_kept_what_goes_and_the_closest_fit(): void {
		$now    = array(
			SlotKey::DECK   => 103,
			SlotKey::TRUCKS => 139,
			SlotKey::WHEELS => 301,
		);
		$answer = $this->answer( $now, null, array( SlotKey::DECK => 101 ) + $now );

		self::assertSame( array( SlotKey::WHEELS ), $answer['changes']['kept'] );
		self::assertSame(
			array(
				array(
					'slot' => SlotKey::DECK,
					'part' => 103,
				),
				array(
					'slot' => SlotKey::TRUCKS,
					'part' => 149,
				),
				array(
					'slot' => SlotKey::WHEELS,
					'part' => 301,
				),
			),
			$answer['changes']['proposed']
		);
		self::assertCount( 1, $answer['changes']['changes'] );
		$change = $answer['changes']['changes'][0];
		self::assertSame( array( 'slot', 'label', 'was', 'name', 'messages', 'closest' ), array_keys( $change ) );
		self::assertSame( SlotKey::TRUCKS, $change['slot'] );
		self::assertSame( 'Trucks', $change['label'] );
		self::assertSame( 139, $change['was'] );
		self::assertSame( 'Part 139', $change['name'] );
		self::assertSame( 'The trucks are made for decks from 7.8″ to 8.2″ wide. The deck is 8.5″.', $change['messages'][0]['text'] );
		self::assertSame( 149, $change['closest']['id'] );
		self::assertSame( InMemoryPartCards::listed( 149 ), $change['closest']['card'] );
		self::assertFalse( $change['closest']['picked'] );
		self::assertFalse( $change['closest']['recommended'] );
		self::assertCount( 1, $this->cards->asked );
		self::assertContains( 139, $this->cards->asked[0] );
		self::assertContains( 149, $this->cards->asked[0] );
	}

	public function test_a_change_with_no_part_that_fits_has_no_closest_and_leaves_the_slot_out_of_the_proposal(): void {
		$parts                   = Shop::parts();
		$parts[ SlotKey::TRUCKS ] = array( Shop::priced( Builds::truck( '139' ), 5000 ) );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$now    = array(
			SlotKey::DECK   => 103,
			SlotKey::TRUCKS => 139,
		);
		$answer = $this->answer( $now, null, array( SlotKey::DECK => 101 ) + $now );

		self::assertNull( $answer['changes']['changes'][0]['closest'] );
		self::assertSame( array( SlotKey::DECK ), array_column( $answer['changes']['proposed'], 'slot' ) );
	}
}
