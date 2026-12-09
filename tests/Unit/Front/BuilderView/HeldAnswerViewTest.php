<?php
/**
 * What the view gives the store to keep a late answer from moving the page (#228, D-2615 to D-2617).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BarView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepRoom;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepName;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * On a real host a pick's answer comes a second after its press, past the 500 ms CLS leaves out (D-406), and what it
 * brought moved the page: Next's new name, the cards' longer words, and the next step No risers moved on to. The
 * view gives the store what it needs to keep their room, or to show them at the press.
 */
final class HeldAnswerViewTest extends TestCase {

	private const int KIT = 77;

	private InMemoryKits $kits;

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, KitDocuments::kit( KitDocuments::slots() ), Shop::parts() );
	}

	/**
	 * The answer's steps, each with its label.
	 *
	 * @return list<array{slot: string, label: string}>
	 */
	private static function steps(): array {
		$steps = array();
		foreach ( array( 'deck' => 'Deck', 'trucks' => 'Truck set', 'wheels' => 'Wheels', 'risers' => 'Risers', 'bearings' => 'Bearings', 'hardware' => 'Hardware', 'grip' => 'Grip tape' ) as $slot => $label ) {
			$steps[] = array(
				'slot'  => $slot,
				'label' => $label,
			);
		}
		return $steps;
	}

	/**
	 * The view of a build on a step.
	 *
	 * @param string             $step   The step shown.
	 * @param array<string, int> $picks  The build's picks.
	 * @param array<string, mixed> $answer The answer, without its steps.
	 * @return array<string, mixed>
	 */
	private function view( string $step, array $picks = array(), array $answer = array() ): array {
		$link  = new BuildLink( $picks, null, $step );
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() ) )->of( self::KIT, $picks, null, $step );
		self::assertNotNull( $state );
		return ( new BuilderView() )->of( $state->at( $step ), $answer + array( 'steps' => self::steps() ), $link, 'https://shop.test/kit/', $state->kit->slots->keys(), null );
	}

	/**
	 * The bar's Next on a step.
	 *
	 * @param string $step The step shown.
	 * @return array<string, mixed>
	 */
	private function next( string $step ): array {
		$bar = $this->view( $step )['bar'];
		self::assertIsArray( $bar );
		self::assertIsArray( $bar['next'] );
		return $bar['next'];
	}

	// D-2615, D-2780: each step gives the Next the next step will have, its words and its step, which the store shows
	// at Next's press; the step whose Next goes to the review gives none, as the review adds to the cart, and the review
	// gives none.
	public function test_each_step_gives_the_next_steps_next_for_its_press(): void {
		$none = array(
			'text'  => '',
			'value' => '',
		);
		$deck = $this->next( SlotKey::DECK );
		self::assertSame( 'Next: Truck set', $deck['text'] );
		self::assertSame(
			array(
				'text'  => 'Next: Wheels',
				'value' => SlotKey::WHEELS,
			),
			$deck['ahead']
		);
		self::assertSame(
			array(
				'text'  => 'Next: Review',
				'value' => State::REVIEW,
			),
			$this->next( SlotKey::HARDWARE )['ahead'],
			'the step before the last'
		);
		self::assertSame( $none, $this->next( SlotKey::GRIP )['ahead'], 'the last step, whose Next goes to the review' );
		self::assertSame( 'Next: Review', $this->next( SlotKey::GRIP )['text'] );
		self::assertSame( $none, $this->next( State::REVIEW )['ahead'], 'the review' );
	}

	// D-2615: the bar's Next says the next step's at a press on a step alone: the review and the change panel have none.
	public function test_the_bars_next_gives_the_next_steps_words_on_a_step_alone(): void {
		$step = array(
			'next' => array(
				'text'  => 'Next: Truck set',
				'ahead' => array(
					'text'  => 'Next: Wheels',
					'value' => 'wheels',
				),
			),
		);
		$back = array(
			'shown' => false,
			'url'   => '',
			'text'  => '',
			'label' => '',
			'ahead' => array(
				'url'   => '',
				'label' => '',
			),
		);
		$none  = array(
			'text'  => '',
			'value' => '',
		);
		$ahead = static fn( bool $review, bool $panel ): array => BarView::bar( array(), $step, array(), $review, $panel, $back )['next']['ahead'];
		self::assertSame( $step['next']['ahead'], $ahead( false, false ), 'a step' );
		self::assertSame( $none, $ahead( true, false ), 'the review' );
		self::assertSame( $none, $ahead( false, true ), 'the change panel' );
		$step['next']['ahead'] = 'Next: Wheels';
		self::assertSame( $none, BarView::bar( array(), $step, array(), false, false, $back )['next']['ahead'], 'a step that gives no words and step' );
	}

	// D-2616: the room the cards keep is a change and a swap at the step's dearest price, naming its longest name.
	public function test_the_cards_room_is_the_longest_words_an_answer_can_bring(): void {
		$room = StepRoom::of(
			array(
				array(
					'name'  => 'Builder test wheels 52',
					'price' => '$30.00',
				),
				array(
					'name'  => 'Wheels',
					'price' => '$134.00',
				),
				array( 'name' => 'Builder test wheels 54' ),
			)
		);
		self::assertSame(
			array(
				'more' => '+$134.00 over your pick',
				'less' => '$134.00 less',
				'down' => 'For less: Builder test wheels 52, $134.00 less',
				'up'   => 'Step up: Builder test wheels 52, $134.00 more',
			),
			$room
		);
		$none = array(
			'more' => '',
			'less' => '',
			'down' => '',
			'up'   => '',
		);
		// Characters, not bytes: "Évé" is 3 letters in 5 bytes, "Abcd" 4 in 4, whichever comes first.
		foreach ( array( array( 'Abcd', 'Évé' ), array( 'Évé', 'Abcd' ) ) as $names ) {
			$words = StepRoom::of(
				array_map(
					static fn( string $name ): array => array(
						'name'  => $name,
						'price' => '$1.00',
					),
					$names
				)
			);
			self::assertSame( 'Step up: Abcd, $1.00 more', $words['up'], implode( ', ', $names ) );
		}
		self::assertSame( $none, StepRoom::of( array() ), 'a step that lists nothing' );
		self::assertSame( $none, StepRoom::none() );
		$step = $this->view( SlotKey::WHEELS, array(), array( 'options' => array() ) )['step'];
		self::assertIsArray( $step );
		self::assertSame( $none, $step['room'], 'a step with no cards' );
		$review = $this->view( State::REVIEW )['step'];
		self::assertIsArray( $review );
		self::assertSame( $none, $review['room'] );
	}

	// D-2783: a step's name, as the rail and Next say it, is Review for the review and the step's label otherwise.
	public function test_a_steps_name_is_review_or_its_label(): void {
		$label = static fn( string $slot ): string => strtoupper( $slot );
		self::assertSame( 'Review', StepName::of( State::REVIEW, $label ) );
		self::assertSame( 'WHEELS', StepName::of( SlotKey::WHEELS, $label ) );
	}

	// D-2617: No risers says whether its answer moves the builder on: where the wheels need no riser, the risers are a
	// step only while the build holds some.
	public function test_no_risers_says_whether_its_answer_moves_the_builder_on(): void {
		$leave = function ( array $picks, string $step = SlotKey::RISERS ): array {
			$view = $this->view( $step, $picks )['step'];
			self::assertIsArray( $view );
			self::assertIsArray( $view['leave'] );
			return $view['leave'];
		};
		$build = array(
			'deck'   => 102,
			'trucks' => 144,
			'risers' => 401,
		);
		self::assertTrue( $leave( $build + array( 'wheels' => 301 ) )['onward'], 'wheels of 52 mm need no riser' );
		self::assertFalse( $leave( $build + array( 'wheels' => 303 ) )['onward'], 'wheels of 58 mm need one' );
		self::assertFalse( $leave( $build + array( 'wheels' => 301 ), SlotKey::TRUCKS )['onward'], 'another step' );
		$review = $this->view( State::REVIEW )['step'];
		self::assertIsArray( $review );
		self::assertIsArray( $review['leave'] );
		self::assertFalse( $review['leave']['onward'] );
	}
}
