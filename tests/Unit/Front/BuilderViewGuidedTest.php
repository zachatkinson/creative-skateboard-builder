<?php
/**
 * The builder's view: the guided start and the builds it recommends.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuildStart;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderViewFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The guided start: its questions, the width and shoe size, and the builds recommended.
 */
final class BuilderViewGuidedTest extends TestCase {

	use BuilderViewFixture;

	/**
	 * The guide's answer with nothing asked of it but one recommended build, deck 101 at $140.00.
	 *
	 * @return array<string, mixed>
	 */
	private static function oneBuildGuide(): array {
		return array(
			'shoe'   => '',
			'width'  => null,
			'noDeck' => false,
			'wheels' => null,
			'budget' => null,
			'over'   => false,
			'builds' => array( self::recommendedBuild( Tier::Only, array( SlotKey::DECK => 101 ), '$140.00' ) ),
		);
	}

	// #134: Help me choose's questions at the builder's start, as a GET form under cbuild[_guide], each answer the
	// shopper gave checked, "Not sure" checked where they gave none, the budget as typed, and Skip to the page itself.
	public function test_the_guided_starts_questions_are_a_form_with_each_answer_given_checked(): void {
		$link = BuildLink::read(
			array(
				'_guide' => array(
					'shoe'   => '1',
					'style'  => 'park',
					'budget' => '150',
				),
			)
		);
		self::assertSame(
			array(
				'offered' => true,
				'shown'   => true,
				'asked'   => false,
				'button'  => false,
				'summary' => 'Help me choose',
				'intro'   => 'Answer what you know and leave the rest. Each answer is optional.',
				'shoe'    => array(
					'shown'   => true,
					'legend'  => 'Your shoe size (US)',
					'name'    => 'cbuild[_guide][shoe]',
					'choices' => array(
						self::choice( '', 'Not sure', false ),
						self::choice( '0', '6.5 or smaller', false ),
						self::choice( '1', '7 to 8', true ),
						self::choice( '2', '8.5 to 9', false ),
						self::choice( '3', '9.5 and larger', false ),
					),
				),
				'style'   => array(
					'legend'  => 'Where do you skate?',
					'name'    => 'cbuild[_guide][style]',
					'choices' => array(
						self::choice( '', 'Not sure', false ),
						self::choice( 'street', 'Street', false ),
						self::choice( 'park', 'Skatepark', true ),
						self::choice( 'bowl', 'Bowl and transition', false ),
						self::choice( 'cruising', 'Cruising', false ),
					),
				),
				'budget'  => array(
					'label' => 'Your budget ($)',
					'hint'  => 'A whole amount. Leave it empty for any.',
					'name'  => 'cbuild[_guide][budget]',
					'value' => '150',
				),
				'asks'    => array(
					'name'  => 'cbuild[_guide][asked]',
					'value' => '1',
				),
				'submit'  => 'Show builds',
				'skip'    => array(
					'url'  => self::BASE,
					'text' => 'Skip to the builder',
				),
				'heading' => 'Builds for you',
				'reasons' => array(),
				'tiles'   => array(),
				'hasNone' => false,
				'none'    => 'The shop cannot make a build from these answers right now. Leave one blank, or skip to the builder.',
				'width'   => array(
					'shown' => false,
					'url'   => '',
					'text'  => '',
				),
			),
			$this->guide( $link )
		);

		$blank = $this->guide( new BuildLink() );
		self::assertSame( array( true, false, false, false, false ), array_column( $blank['shoe']['choices'], 'checked' ), 'nothing answered is Not sure' );
		self::assertSame( array( true, false, false, false, false ), array_column( $blank['style']['choices'], 'checked' ) );
		self::assertSame( '', $blank['budget']['value'] );
	}

	// #134, D-404: the questions show at the start alone, until a width is pressed, which is the shopper's own answer;
	// builds asked for stay with the width they bring. A kit's Help me choose off, or a plugin's answer, draws none.
	public function test_the_guided_start_shows_at_the_start_until_a_width_is_pressed_and_only_where_it_is_offered(): void {
		$asked = array( 'builds' => array() );
		$width = ( new BuildLink() )->shelved( new \CreativeBranding\SkateboardBuilder\Service\ShelfQuery( '8in' ) );
		$shown = fn( BuildLink $link, ?array $recommended ): array => array_intersect_key( $this->guide( $link, $recommended ), array_flip( array( 'offered', 'shown', 'asked', 'summary' ) ) );

		self::assertSame( array( 'offered' => true, 'shown' => true, 'asked' => false, 'summary' => 'Help me choose' ), $shown( new BuildLink(), null ) );
		self::assertSame( array( 'offered' => true, 'shown' => true, 'asked' => true, 'summary' => 'Change your answers' ), $shown( new BuildLink(), $asked ) );
		self::assertSame( array( 'offered' => true, 'shown' => false, 'asked' => false, 'summary' => 'Help me choose' ), $shown( $width, null ), 'a width pressed' );
		self::assertSame( array( 'offered' => true, 'shown' => true, 'asked' => true, 'summary' => 'Change your answers' ), $shown( $width, $asked ), 'builds asked for, with their width' );
		self::assertFalse( $this->guide( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK ) )['shown'], 'a build begun' );
		self::assertFalse( $this->guide( new BuildLink( array(), null, SlotKey::TRUCKS ) )['shown'], 'another step' );

		$GLOBALS['cbuild_test_filters']['cbuild_help_me_choose'] = static fn( bool $guided, int $kit ): bool => ! ( $guided && self::KIT === $kit );
		self::assertSame( array( 'offered' => false, 'shown' => false, 'asked' => false, 'summary' => 'Change your answers' ), $shown( new BuildLink(), $asked ), 'off' );
	}

	// #134: the builder is at its start on the kit's first step with nothing picked and no ready build.
	public function test_the_builder_is_at_its_start_on_the_first_step_with_nothing_picked_and_no_ready_build(): void {
		$at = function ( BuildLink $link ): bool {
			$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, $link->picks, null, $link->step );
			self::assertNotNull( $state );
			return BuildStart::is( $state, $link );
		};
		self::assertTrue( $at( new BuildLink() ) );
		self::assertTrue( $at( new BuildLink( array(), null, SlotKey::DECK ) ) );
		self::assertFalse( $at( new BuildLink( array(), null, SlotKey::TRUCKS ) ), 'another step' );
		self::assertFalse( $at( new BuildLink( array(), null, State::REVIEW ) ), 'the review' );
		self::assertFalse( $at( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK ) ), 'a pick' );
		self::assertFalse( $at( new BuildLink( array(), null, SlotKey::DECK, null, 0 ) ), 'a ready build' );
	}

	// #114, #134: a kit's own width guide asks for a shoe size in its own words, not as US sizes; a kit that hides the
	// guide asks no shoe size.
	public function test_the_shoe_question_follows_the_kits_width_guide(): void {
		$own = $this->guide(
			new BuildLink(),
			null,
			array(
				'width_guide' => array(
					'rows' => array(
						array( 'shoe' => 'EU 38 to 40', 'from' => '7.75', 'to' => '8' ),
						array( 'shoe' => 'EU 41 and up', 'from' => '8.25' ),
					),
				),
			)
		);
		self::assertTrue( $own['shoe']['shown'] );
		self::assertSame( 'Your shoe size', $own['shoe']['legend'] );
		self::assertSame( array( 'Not sure', 'EU 38 to 40', 'EU 41 and up' ), array_column( $own['shoe']['choices'], 'label' ) );

		$hidden = $this->guide( new BuildLink(), null, array( 'width_guide' => array( 'shown' => false ) ) );
		self::assertFalse( $hidden['shoe']['shown'] );
		self::assertSame( array( self::choice( '', 'Not sure', true ) ), $hidden['shoe']['choices'] );
	}

	/**
	 * A build the guided start recommends.
	 *
	 * @param array<string, int> $picks Its picks.
	 * @return array<string, mixed>
	 */
	private static function recommendedBuild( Tier $tier, array $picks, string $total, string $over = '' ): array {
		return array(
			'tier'  => $tier,
			'picks' => $picks,
			'total' => $total,
			'over'  => $over,
			'image' => null,
			'drawn' => false,
		);
	}

	// #134: the builds recommended, each a tile that starts it at the review, and why, a sentence each: the width and
	// the shoe size it is for, the wheels and where they suit, the budget, and how many builds. A width found is a link
	// to build one's own at it.
	public function test_the_builds_recommended_are_tiles_with_why_in_a_sentence_each(): void {
		$guide = $this->guide(
			BuildLink::read( array( '_guide' => array( 'shoe' => '1', 'style' => 'park', 'budget' => '150', 'asked' => '1' ) ) ),
			array(
				'shoe'   => '7 to 8',
				'width'  => Measure::inches( 80000 ),
				'noDeck' => false,
				'wheels' => new Span( Measure::millimetres( 530000 ), Measure::millimetres( 560000 ) ),
				'budget' => 150,
				'over'   => false,
				'builds' => array(
					self::recommendedBuild( Tier::Budget, array( SlotKey::DECK => 101, SlotKey::WHEELS => 301 ), '$140.00' ),
					array( 'tier' => 'mid' ) + self::recommendedBuild( Tier::Mid, array( SlotKey::DECK => 102 ), '$145.00' ),
					self::recommendedBuild( Tier::Premium, array( SlotKey::DECK => 102 ), '$150.00' ),
				),
			)
		);
		self::assertSame(
			array(
				array( 'text' => 'Deck width 8″, for shoe size 7 to 8.' ),
				array( 'text' => "Wheels of 53\u{00A0}mm to 56\u{00A0}mm suit a skatepark." ),
				array( 'text' => 'Every build here is within your budget.' ),
				array( 'text' => '3 builds fit and are in stock.' ),
			),
			$guide['reasons']
		);
		self::assertSame( array( 'Budget build', 'High-end build' ), array_column( $guide['tiles'], 'name' ), 'a build with no tier has no tile' );
		self::assertSame( array( 'The lowest-priced part that fits in each slot.', 'The highest-priced part that fits in each slot.' ), array_column( $guide['tiles'], 'description' ) );
		self::assertSame( array( '$140.00', '$150.00' ), array_column( $guide['tiles'], 'total' ) );
		self::assertSame( array( array(), array() ), array_column( $guide['tiles'], 'notes' ), 'within the budget' );
		self::assertSame(
			array(
				array( 'name' => 'cbuild[deck]', 'value' => '101' ),
				array( 'name' => 'cbuild[wheels]', 'value' => '301' ),
				array( 'name' => 'cbuild[step]', 'value' => 'review' ),
			),
			$guide['tiles'][0]['fields']
		);
		self::assertFalse( $guide['hasNone'] );
		self::assertSame(
			array(
				'shown' => true,
				'url'   => self::BASE . '?' . http_build_query( array( 'cbuild' => array( '_width' => '8in' ) ) ),
				'text'  => 'Build your own at 8″',
			),
			$guide['width']
		);
	}

	// #134: no deck for the shoe size takes any width, said; wheels for no style asked are said as sizes; no build within
	// the budget names the closest, and each build over it says by how much.
	public function test_builds_over_the_budget_say_by_how_much_and_no_deck_for_the_shoe_size_is_said(): void {
		$guide = $this->guide(
			BuildLink::read( array( '_guide' => array( 'shoe' => '3', 'budget' => '100', 'asked' => '1' ) ) ),
			array(
				'shoe'   => '9.5 and larger',
				'width'  => null,
				'noDeck' => true,
				'wheels' => new Span( Measure::millimetres( 530000 ), Measure::millimetres( 560000 ) ),
				'budget' => 100,
				'over'   => true,
				'fit'    => 3,
				'builds' => array( self::recommendedBuild( Tier::Only, array( SlotKey::DECK => 101 ), '$140.00', '$40.00' ) ),
			)
		);
		// F40 (#163): over the budget the closest is shown alone, and the count is of the builds that fit, not of it.
		self::assertSame(
			array(
				array( 'text' => 'No deck for shoe size 9.5 and larger is in stock right now, so the builds take any width.' ),
				array( 'text' => "Wheels of 53\u{00A0}mm to 56\u{00A0}mm." ),
				array( 'text' => 'No build comes within your budget. The closest is $140.00.' ),
				array( 'text' => '3 builds fit and are in stock.' ),
			),
			$guide['reasons']
		);
		self::assertSame( array( 'Suggested build' ), array_column( $guide['tiles'], 'name' ) );
		self::assertSame( array( array( 'text' => 'Over your budget by $40.00.' ) ), $guide['tiles'][0]['notes'] );
		self::assertSame(
			array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			),
			$guide['width'],
			'no width to build one\'s own at'
		);
	}

	// #134, D-433: answers no build can be made from say so, and a budget that was no amount says it was left out; with
	// no builds there is no budget or count to say, and no width or wheels where none were found.
	public function test_answers_no_build_is_made_from_say_so_and_a_budget_left_out_is_said(): void {
		$guide = $this->guide(
			BuildLink::read( array( '_guide' => array( 'budget' => 'ten', 'asked' => '1' ) ) ),
			array(
				'shoe'   => '',
				'width'  => null,
				'noDeck' => false,
				'wheels' => null,
				'budget' => 100,
				'over'   => false,
				'builds' => array(),
			)
		);
		self::assertSame( array( array( 'text' => 'Your budget was left out: type an amount, such as 150.' ) ), $guide['reasons'] );
		self::assertSame( array(), $guide['tiles'] );
		self::assertTrue( $guide['hasNone'] );
		self::assertFalse( $this->guide( new BuildLink() )['hasNone'], 'nothing asked, nothing to say' );

		// Builds with no budget asked: the count alone.
		$any = $this->guide(
			BuildLink::read( array( '_guide' => array( 'asked' => '1' ) ) ),
			self::oneBuildGuide()
		);
		self::assertSame( array( array( 'text' => '1 build fits and is in stock.' ) ), $any['reasons'] );

		// Builds with a budget left out: said first, then the count.
		$left = $this->guide(
			BuildLink::read( array( '_guide' => array( 'budget' => 'ten', 'asked' => '1' ) ) ),
			self::oneBuildGuide()
		);
		self::assertSame( array( array( 'text' => 'Your budget was left out: type an amount, such as 150.' ), array( 'text' => '1 build fits and is in stock.' ) ), $left['reasons'] );
	}

	// #137, D-392, D-409: a card names the ready builds that pick it, by the answer's names for their places, and its
	// rating, short beside its stars and in full for a reader; each where the kit shows it.
	public function test_a_card_names_the_ready_builds_that_pick_it_and_its_rating_where_the_kit_shows_them(): void {
		$rated  = array(
			'presets' => array( 1, 0, 7 ),
			'card'    => array(
				'name'   => 'Part 301',
				'rating' => array(
					'text'    => '4.5 out of 5, 12 reviews',
					'average' => 4.5,
					'count'   => 12,
				),
			),
		) + self::option( 301, 'fits' );
		$answer = array(
			'options' => array( $rated, self::option( 302, 'fits' ) ),
			'presets' => array(
				array( 'at' => 0, 'name' => 'Street' ),
				array( 'at' => 1, 'name' => 'Park' ),
			),
			'steps'   => self::steps(),
		);
		$said   = fn(): array => array_map(
			static fn( array $card ): array => array_intersect_key( $card, array_flip( array( 'pickedFor', 'hasPickedFor', 'rated', 'score', 'hasRating' ) ) ),
			array_column( $this->step( $answer, SlotKey::WHEELS )['options'], null, 'id' )
		);
		$none   = array(
			'pickedFor'    => '',
			'hasPickedFor' => false,
			'rated'        => '',
			'score'        => '',
			'hasRating'    => false,
		);
		self::assertSame(
			array(
				301 => array(
					'pickedFor'    => 'Picked for Park and Street',
					'hasPickedFor' => true,
					'rated'        => '4.5 out of 5, 12 reviews',
					'score'        => '4.5 (12)',
					'hasRating'    => true,
				),
				302 => $none,
			),
			$said(),
			'a place no ready build has is no name'
		);

		$GLOBALS['cbuild_test_filters']['cbuild_card_picks']   = static fn(): bool => false;
		$GLOBALS['cbuild_test_filters']['cbuild_card_ratings'] = static fn(): bool => false;
		self::assertSame( array( 301 => $none, 302 => $none ), $said(), 'the kit shows neither' );
	}
}
