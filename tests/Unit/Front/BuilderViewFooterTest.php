<?php
/**
 * The builder's view: the footer's Back and Next, and the change panel.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BarView;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderViewFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The footer: Back goes to the step before, Next waits for a pick and says what is missing; the change panel holds its items.
 */
final class BuilderViewFooterTest extends TestCase {

	use BuilderViewFixture;

	public function test_the_footers_back_goes_to_the_step_before_or_from_the_review_to_the_last(): void {
		$review = $this->view( array(), State::REVIEW )['bar']['back'];
		self::assertTrue( $review['shown'] );
		self::assertSame( 'Back: Stickers', $review['label'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=stickers', $review['url'] );

		self::assertFalse( $this->view( array(), SlotKey::DECK )['bar']['back']['shown'], 'the first step has nothing before it' );
		self::assertTrue( $this->view( array(), SlotKey::TRUCKS )['bar']['back']['shown'] );
	}

	// #152 (D-512): the first step gives the bar the next step's Back, back to it, which the store shows at Next's
	// press; a step with its own Back, and the review, give none.
	public function test_the_first_step_gives_the_next_steps_back_for_nexts_press(): void {
		$first = $this->view( array(), SlotKey::DECK )['bar']['back']['ahead'];
		self::assertSame( 'Back: Deck', $first['label'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=deck', $first['url'] );
		$none = array(
			'url'   => '',
			'label' => '',
		);
		self::assertSame( $none, $this->view( array(), SlotKey::TRUCKS )['bar']['back']['ahead'], 'a step with its own Back' );
		self::assertSame( $none, $this->view( array(), State::REVIEW )['bar']['back']['ahead'], 'the review' );
		// The review's Back is the last step's, whatever step the view names and whether or not it shows its own.
		$back = BarView::back(
			true,
			array(
				'slot' => SlotKey::DECK,
				'back' => array( 'shown' => false ),
			),
			array( SlotKey::DECK, SlotKey::TRUCKS ),
			new BuildLink(),
			static fn( BuildLink $link ): string => 'https://shop.test/kit/',
			static fn( string $slot ): string => ucfirst( $slot )
		);
		self::assertIsArray( $back );
		self::assertSame( $none, $back['ahead'], 'the review, its step named' );
		self::assertSame( 'Back: Trucks', $back['label'] );
	}

	/**
	 * The footer's Next on a step, with the answer's steps saying which need a pick.
	 *
	 * @param string                      $step     The step shown.
	 * @param array<string, bool>         $required Whether each slot needs a pick, by slot.
	 * @param list<array<string, mixed>>  $lines    The total's lines: the picks the build counts.
	 * @return array<string, mixed>
	 */
	private function next( string $step, array $required, array $lines = array() ): array {
		$more = array();
		foreach ( $required as $slot => $needed ) {
			$more[ $slot ] = array( 'required' => $needed );
		}
		$answer = array(
			'steps' => self::steps( $more ),
			'total' => array( 'lines' => $lines ),
		);
		$next   = $this->view( $answer, $step )['bar']['next'];
		self::assertIsArray( $next );
		return $next;
	}

	// #100, F15: Next is ready once the step has a pick, or on a step that needs none, by the rule the server stops a
	// step on (Builder: a required slot with nothing counted). Until then it says what is missing, named by the step's
	// part.
	public function test_next_is_ready_once_the_step_has_a_pick_or_on_a_step_that_needs_none(): void {
		$empty = $this->next( SlotKey::DECK, array( 'deck' => true ) );
		self::assertFalse( $empty['ready'] );
		self::assertSame( 'Choose your deck first.', $empty['missing'] );

		$picked = $this->next(
			SlotKey::DECK,
			array( 'deck' => true ),
			array(
				array(
					'slot'  => 'deck',
					'part'  => 101,
					'total' => array( 'text' => '$60.00' ),
				),
			)
		);
		self::assertTrue( $picked['ready'], 'the deck picked' );

		self::assertTrue( $this->next( SlotKey::RISERS, array( 'risers' => false ) )['ready'], 'No risers is a pick of its own' );
		self::assertTrue( $this->next( State::REVIEW, array( 'deck' => true ) )['ready'], 'the review has Add to cart, which says itself whether it is ready' );
	}

	#[DataProvider( 'missing' )]
	public function test_next_says_what_is_missing_in_each_steps_own_words( string $slot, string $words ): void {
		$next = $this->next( $slot, array( $slot => true ) );
		self::assertFalse( $next['ready'] );
		self::assertSame( $words, $next['missing'] );
	}

	// #100, F15: the footer's Next is marked aria-disabled, never disabled, so it stays in the tab order and a press
	// can say what is missing; the words are in a polite live region beside it, drawn by the server (Rules, Markup).
	public function test_the_footers_next_is_aria_disabled_with_a_live_region_beside_it(): void {
		$bar = (string) file_get_contents( dirname( __DIR__, 3 ) . '/templates/builder/bar.php' );
		self::assertSame( 1, preg_match( '/<button class="[^"]*cbuild-bar__next"[^\n]*STEP_FORM[^\n]*<\/button>/', $bar, $found ) );
		$next = $found[0];
		self::assertStringContainsString( 'data-wp-bind--aria-disabled="state.dimmed"', $next );
		self::assertStringNotContainsString( 'disabled="', str_replace( 'aria-disabled="', '', $next ) );
		self::assertStringContainsString( 'aria-describedby="cbuild-bar-missing"', $next );
		self::assertSame( 1, preg_match( '/<p class="cbuild-bar__missing" id="cbuild-bar-missing" data-wp-text="state.missing"><\/p>/', $bar ), 'Next\'s description, and no second status region: the builder has one' );
	}

	// Spec: A change that breaks later picks. The panel asks for Use these or Undo, so the footer has no Back.
	public function test_the_change_panel_has_its_items_no_prices_and_no_back_in_the_footer(): void {
		$answer = array(
			'changes' => self::retnaChanged(),
			'steps'   => self::steps( array( 'trucks' => array( 'required' => true ) ) ),
		);
		$view   = $this->view( $answer, SlotKey::TRUCKS );
		self::assertTrue( $view['step']['back']['shown'], 'the step has a Back of its own' );
		self::assertFalse( $view['bar']['back']['shown'], 'the panel shows none' );
		// The trucks are required and empty, so the step's own Next waits; the panel has no Next to dim (#100).
		self::assertFalse( $view['step']['next']['ready'] );
		self::assertSame( array( true, '' ), array( $view['bar']['next']['ready'], $view['bar']['next']['missing'] ) );
		self::assertTrue( $view['changes']['hasItems'] );
		self::assertFalse( $view['changes']['hasPrices'], 'a change made now has no new prices' );
		self::assertFalse( $view['changes']['hasTotals'] );
		self::assertSame( array( 'This change affects parts you chose', 'Kept', 'No longer fits' ), array( $view['changes']['heading'], $view['changes']['keptHead'], $view['changes']['goneHead'] ), 'a change made now says what it kept and what no longer fits' );
	}
}
