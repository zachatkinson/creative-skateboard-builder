<?php
/**
 * The builder's risers and bearings steps.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StateBearings;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;

/**
 * Spec, Risers and Bearings: the risers step once the build needs or holds some, and bearings that come with the wheels
 * (from BuilderTest, split by job, D-3466).
 */
final class BuilderRisersTest extends BuilderTestCase {

	public function test_risers_are_a_step_once_the_build_holds_some_and_can_be_left_out(): void {
		self::assertNotContains( SlotKey::RISERS, $this->steps( new BuildLink( array( SlotKey::DECK => 101 ) ) ) );

		$view = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301, SlotKey::RISERS => 401 ), null, SlotKey::RISERS ) )['view'];
		self::assertSame( 'Choose your risers', $view['heading'] );
		self::assertSame( 'Step 4 of 8:', $view['count'] );
		self::assertTrue( $view['step']['leave']['shown'] );
		self::assertSame( 'No risers', $view['step']['leave']['label'] );
		self::assertFalse( $view['step']['leave']['checked'] );
		self::assertSame( 'cbuild-77-risers-none', $view['step']['leave']['id'] );
		self::assertSame( '−$5.00', $view['step']['leave']['delta'], 'Leaving them out takes their line off.' );

		$kit                         = KitDocuments::slots();
		$kit['slots'][3]['required'] = true;
		$this->kits->add( self::KIT, KitDocuments::kit( $kit ), Shop::parts() );
		self::assertContains( SlotKey::RISERS, $this->steps( new BuildLink() ), 'A kit that requires risers asks for them.' );
	}

	// Spec (configurator): Bearings (D-246). Wheels sold with their bearings take the step off the rail, the slot
	// counts as filled, and the review says so.
	public function test_wheels_sold_with_their_bearings_take_bearings_off_the_rail_and_the_review_says_so(): void {
		$parts                      = Shop::parts();
		$parts[ SlotKey::WHEELS ][] = Shop::priced( Parts::of( array( 'wheel_diameter' => '52', 'set_size' => 4, 'bearings_included' => true ), 304 ), 4500 );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$plain = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301 );
		self::assertContains( SlotKey::BEARINGS, $this->steps( new BuildLink( $plain ) ), 'plain wheels still ask' );

		$picks = array( SlotKey::WHEELS => 304 ) + $plain;
		$shown = $this->show( new BuildLink( $picks, null, SlotKey::BEARINGS ) );
		self::assertNotContains( SlotKey::BEARINGS, array_column( $shown['view']['progress'], 'key' ), 'the bearings step leaves the rail' );
		self::assertSame( 'Choose your hardware', $shown['view']['heading'], 'a link to it goes on to the next step' );
		self::assertTrue( $shown['answer']['bearings_included'], 'the route says so (M10\'s route additions)' );
		self::assertFalse( $this->show( new BuildLink( $plain ) )['answer']['bearings_included'] );
		// The rule's one class (D-3730).
		self::assertTrue( StateBearings::included( $shown['state'] ) );
		self::assertFalse( StateBearings::included( $this->show( new BuildLink( $plain ) )['state'] ) );

		$view = $this->show( new BuildLink( $picks + array( SlotKey::HARDWARE => 601, SlotKey::GRIP => 701 ), null, State::REVIEW ) )['view'];
		self::assertTrue( $view['review']['ready'], 'the slot counts as filled' );
		$items = array_column( $view['review']['items'], null, 'key' );
		self::assertSame( array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::BEARINGS, SlotKey::HARDWARE, SlotKey::GRIP ), array_keys( $items ), 'in the kit\'s order' );
		self::assertSame( array( 'Bearings', 'Included with your wheels', '' ), array( $items[ SlotKey::BEARINGS ]['label'], $items[ SlotKey::BEARINGS ]['name'], $items[ SlotKey::BEARINGS ]['amount'] ) );
		self::assertSame( 'Change wheels', $items[ SlotKey::BEARINGS ]['change'], 'they change with the wheels' );
		self::assertTrue( $items[ SlotKey::BEARINGS ]['fits'], 'and they fit' );
		self::assertSame( array( false, '' ), array( $items[ SlotKey::BEARINGS ]['hasImage'], $items[ SlotKey::BEARINGS ]['src'] ), 'no thumbnail of their own, the place kept (#132)' );
		self::assertSame( 'cbuild-review__photo', $items[ SlotKey::BEARINGS ]['photoClasses'] );
		self::assertSame( array( array(), false ), array( $items[ SlotKey::BEARINGS ]['swaps'], $items[ SlotKey::BEARINGS ]['hasSwaps'] ), 'nothing to swap: they change with the wheels' );
	}

	// Spec (configurator): Review and add to cart, one row a slot. A step is a row; of the slots that are no step, the
	// risers no wheel needs have none, and the bearings that come with the wheels have the one that says so.
	public function test_the_review_has_a_row_for_each_step_and_for_bearings_that_come_with_the_wheels_alone(): void {
		$keys = static fn( array $view ): array => array_column( $view['review']['items'], 'key' );
		$all  = array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::BEARINGS, SlotKey::HARDWARE, SlotKey::GRIP );
		self::assertSame( $all, $keys( $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view'] ), 'risers no wheel needs have no row' );

		$parts                      = Shop::parts();
		$parts[ SlotKey::WHEELS ][] = Shop::priced( Parts::of( array( 'wheel_diameter' => '52', 'set_size' => 4, 'bearings_included' => true ), 304 ), 4500 );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$picks = array( SlotKey::WHEELS => 304 ) + self::STREET;
		unset( $picks[ SlotKey::BEARINGS ] );
		self::assertSame( $all, $keys( $this->show( new BuildLink( $picks, null, State::REVIEW ) )['view'] ), 'with the bearings the wheels come with, still none for the risers' );

		$slots          = KitDocuments::slots();
		$slots['slots'] = array_values( array_filter( $slots['slots'], static fn( array $slot ): bool => SlotKey::RISERS !== $slot['key'] ) );
		$this->kits->add( self::KIT, KitDocuments::kit( $slots ), $parts );
		$view = $this->show( new BuildLink( $picks, null, State::REVIEW ) )['view'];
		self::assertSame( $all, $keys( $view ), 'a kit with no risers still says its bearings come with the wheels' );
		self::assertSame( 'Included with your wheels', $view['review']['items'][3]['name'] );
	}

	// Spec (configurator): Risers, "It opens on the riser that clears them, with the reason ("Your 56 mm wheels need ½″
	// risers with these trucks")".
	public function test_the_risers_step_says_why_it_appeared(): void {
		$step = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 303 ), null, SlotKey::RISERS ) )['view']['step'];
		self::assertTrue( $step['hasLead'] );
		self::assertSame( "Your 58\u{a0}mm wheels need ¼″ risers with these trucks.", $step['lead'] );

		$asked = $this->show( new BuildLink( self::STREET, null, SlotKey::RISERS ) )['view']['step'];
		self::assertFalse( $asked['hasLead'], 'opened by Add risers, nothing asked for it' );
	}

	// Spec (configurator): The review and Risers, "Add risers at the review opens the step when nothing asks for it".
	public function test_add_risers_at_the_review_opens_the_risers_step_when_nothing_asks_for_it(): void {
		$review = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review'];
		self::assertTrue( $review['addRisers']['shown'] );
		self::assertSame( 'Add risers', $review['addRisers']['text'] );
		parse_str( (string) parse_url( $review['addRisers']['url'], PHP_URL_QUERY ), $query );
		self::assertSame( SlotKey::RISERS, $query['cbuild']['step'] ?? null );

		$view = $this->show( BuildLink::read( $query['cbuild'] ) )['view'];
		self::assertSame( 'Choose your risers', $view['heading'], 'asked for by the link, the step is shown' );
		self::assertContains( SlotKey::RISERS, array_column( $view['progress'], 'key' ) );

		$with = $this->show( new BuildLink( self::STREET + array( SlotKey::RISERS => 401 ), null, State::REVIEW ) )['view']['review'];
		self::assertFalse( $with['addRisers']['shown'], 'a build with risers has them' );
	}

	// Spec (configurator): Risers, "Before the pick. Wheel cards say 'Needs ¼″ risers with your trucks', from R3's
	// warning on each option."
	public function test_a_wheel_card_that_needs_a_riser_says_which_before_the_pick(): void {
		$step  = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139 ), null, SlotKey::WHEELS ) )['view']['step'];
		$cards = array_column( $step['options'], null, 'id' );
		self::assertSame( 'Needs ¼″ risers with your trucks', $cards[303]['fit'], '58 mm wheels over these trucks\' limit' );
		self::assertSame( 'Fits your trucks', $cards[301]['fit'], 'wheels under it say what they fit' );
	}

	// W6 of the M24 walkthrough (D-4107): on the risers step, a riser too thin for the wheels said the wheels' sentence,
	// "Needs ¼″ risers with your trucks", as if it named a different riser. Each riser card says what it is for these
	// wheels: the thin one that it is too thin and what they need, the one that makes the room that it fits.
	public function test_each_risers_card_says_whether_it_is_enough_for_the_wheels(): void {
		$step  = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 303 ), null, SlotKey::RISERS ) )['view']['step'];
		$fits  = array_column( $step['options'], 'fit', 'id' );
		self::assertContains( 'Too thin for your wheels, which need ¼″', $fits, 'the thin riser says it is too thin' );
		self::assertNotContains( 'Needs ¼″ risers with your trucks', $fits, 'no riser card says the wheels\' sentence' );
		self::assertContains( 'Fits your trucks and wheels', $fits, 'the riser that makes the room fits' );
	}

	public function test_wheels_that_need_risers_keep_the_risers_step_even_with_no_risers_chosen(): void {
		$picks = array(
			SlotKey::DECK   => 101,
			SlotKey::TRUCKS => 139,
			SlotKey::WHEELS => 303,
		);
		self::assertContains( SlotKey::RISERS, $this->steps( new BuildLink( $picks, null, SlotKey::WHEELS ) ), '58 mm wheels want a riser under these trucks, so one is recommended.' );

		$view = $this->show( new BuildLink( $picks, null, SlotKey::RISERS, none: array( SlotKey::RISERS ) ) )['view'];
		self::assertSame( 'Choose your risers', $view['heading'], 'Left out, they are still asked about while the wheels need them.' );
		self::assertSame( 'Step 4 of 8:', $view['count'] );
		self::assertTrue( $view['step']['leave']['checked'] );
		self::assertSame( 'No risers', $view['step']['leave']['label'] );
	}

	public function test_wheels_that_now_need_risers_stop_on_the_risers_step_before_going_past_it(): void {
		$picks = array(
			SlotKey::DECK   => 101,
			SlotKey::TRUCKS => 139,
			SlotKey::WHEELS => 303,
		);
		$shown = $this->show( new BuildLink( $picks, null, SlotKey::BEARINGS ) );
		self::assertSame( SlotKey::RISERS, $shown['state']->step, 'The wheels step\'s Next said Bearings before 58 mm wheels made risers a step.' );
		self::assertSame( 'Choose your risers', $shown['view']['heading'] );
		self::assertSame( 'Step 4 of 8:', $shown['view']['count'] );
		self::assertFalse( $shown['view']['errors']['shown'], 'Nothing is wrong: a riser is recommended, to be seen.' );

		self::assertSame( SlotKey::BEARINGS, $this->show( new BuildLink( $picks + array( SlotKey::RISERS => 402 ), null, SlotKey::BEARINGS ) )['state']->step, 'Seen and kept, they let the shopper on.' );
		self::assertSame( SlotKey::BEARINGS, $this->show( new BuildLink( $picks, null, SlotKey::BEARINGS, none: array( SlotKey::RISERS ) ) )['state']->step, 'So does No risers.' );
		self::assertSame( SlotKey::WHEELS, $this->show( new BuildLink( $picks, null, SlotKey::WHEELS ) )['state']->step, 'A step before them is shown as asked.' );
	}

	// Spec (configurator): Risers, "Anyone can add them", and Bearings (D-246). Add risers puts the risers step in its
	// place on the rail, between steps that stay as they were, with Back and Next round it.
	public function test_add_risers_puts_the_step_in_its_place_among_the_steps_the_build_has(): void {
		$query = array_map( 'strval', $this->withBearings() ) + array( 'step' => SlotKey::RISERS );
		$view  = $this->show( BuildLink::read( $query ) )['view'];
		self::assertSame( array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::RISERS, SlotKey::HARDWARE, SlotKey::GRIP, State::REVIEW ), array_column( $view['progress'], 'key' ), 'no bearings step: the wheels bring them' );
		self::assertSame( SlotKey::HARDWARE, $view['step']['next']['value'] );
		self::assertSame( 'Back: Wheels', $view['step']['back']['text'] );
	}

	// #410 (D-4095): the review says the engine's warning on a part, in its card's words, where the step warned; wheels
	// that need risers link to the risers step under their row. Said once, on the wheels, not on the trucks.
	public function test_the_review_says_a_warned_part_in_its_cards_words_with_the_risers_step_linked(): void {
		$picks = array( SlotKey::WHEELS => 303 ) + self::STREET;
		$items = array_column( $this->show( new BuildLink( $picks, null, State::REVIEW, none: array( SlotKey::RISERS ) ) )['view']['review']['items'], null, 'key' );
		self::assertSame( "Needs \u{00BC}\u{2033} risers with your trucks", $items[ SlotKey::WHEELS ]['fit'] );
		self::assertTrue( $items[ SlotKey::WHEELS ]['fits'], 'a warning keeps nothing from the cart' );
		self::assertSame( 'Fits', $items[ SlotKey::TRUCKS ]['fit'] );
		self::assertSame( array( 'None', '' ), array( $items[ SlotKey::RISERS ]['name'], $items[ SlotKey::RISERS ]['fit'] ) );
		self::assertTrue( $items[ SlotKey::WHEELS ]['hasSwaps'] );
		self::assertSame( array( 'id', 'url', 'text' ), array_keys( $items[ SlotKey::WHEELS ]['swaps'][0] ) );
		self::assertSame( array( 'cbuild-review-risers', 'Choose risers' ), array( $items[ SlotKey::WHEELS ]['swaps'][0]['id'], $items[ SlotKey::WHEELS ]['swaps'][0]['text'] ) );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=risers', $items[ SlotKey::WHEELS ]['swaps'][0]['url'] );
		self::assertStringContainsString( 'cbuild%5Bwheels%5D=303', $items[ SlotKey::WHEELS ]['swaps'][0]['url'], 'with the build' );

		$fitted = array_column( $this->show( new BuildLink( $picks + array( SlotKey::RISERS => 402 ), null, State::REVIEW ) )['view']['review']['items'], null, 'key' );
		self::assertSame( array( 'Fits', array(), false ), array( $fitted[ SlotKey::WHEELS ]['fit'], $fitted[ SlotKey::WHEELS ]['swaps'], $fitted[ SlotKey::WHEELS ]['hasSwaps'] ), 'the riser clears it' );
	}

	// A warning with no short words of its own says its sentence, and links nowhere: bolts that stand proud.
	public function test_a_warning_without_a_short_label_says_its_sentence_and_links_no_step(): void {
		$parts                        = Shop::parts();
		$parts[ SlotKey::HARDWARE ][] = Shop::priced( Builds::bolts( '1.5', 603 ), 500 );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$items = array_column( $this->show( new BuildLink( array( SlotKey::HARDWARE => 603 ) + self::STREET, null, State::REVIEW ) )['view']['review']['items'], null, 'key' );
		self::assertStringStartsWith( 'Bolts of 1½″', $items[ SlotKey::HARDWARE ]['fit'] );
		self::assertSame( array( array(), false ), array( $items[ SlotKey::HARDWARE ]['swaps'], $items[ SlotKey::HARDWARE ]['hasSwaps'] ) );
	}

	// Spec, What Skatehouse needs: with no risers stocked the slot stays off and R3 only warns. The review says so, with
	// no step to link to.
	public function test_on_a_kit_with_no_risers_the_wheels_warn_with_no_link(): void {
		$slots = KitDocuments::slotsIn( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::BEARINGS, SlotKey::HARDWARE, SlotKey::GRIP );
		$this->kits->add( self::KIT, KitDocuments::kit( $slots ), Shop::parts() );
		$items = array_column( $this->show( new BuildLink( array( SlotKey::WHEELS => 303 ) + self::STREET, null, State::REVIEW ) )['view']['review']['items'], null, 'key' );
		self::assertSame( "Needs \u{00BC}\u{2033} risers with your trucks", $items[ SlotKey::WHEELS ]['fit'] );
		self::assertSame( array(), $items[ SlotKey::WHEELS ]['swaps'] );
	}
}
