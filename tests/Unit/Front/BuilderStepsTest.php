<?php
/**
 * The builder's steps: which one a build lands on and what each carries.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;

/**
 * Spec, The builder: which step a build lands on, the picks carried round it, back, undo, a step that gives way, and
 * each step's heading (from BuilderTest, split by job, D-3466).
 */
final class BuilderStepsTest extends BuilderTestCase {

	public function test_a_kit_the_shop_does_not_have_shows_nothing(): void {
		self::assertNull( $this->builder()->show( 5, new BuildLink(), self::BASE ) );
	}

	public function test_a_new_build_opens_on_the_deck_with_a_card_for_each_deck_and_no_way_back(): void {
		$view = $this->show( new BuildLink() )['view'];

		self::assertSame( self::KIT, $view['kit'] );
		self::assertSame( 'Choose your deck', $view['heading'] );
		self::assertSame( 'Step 1 of 7:', $view['count'] );
		self::assertSame( 'Step 1 of 7: Deck', $view['title'], 'The title keeps the count and the name; the heading says the question (D-269).' );
		self::assertTrue( $view['isStep'] );
		self::assertFalse( $view['isChanges'] );
		self::assertFalse( $view['isReview'] );
		self::assertFalse( $view['errors']['shown'] );
		self::assertSame( array(), $view['errors']['items'] );
		self::assertSame( self::url( array( 'step' => 'deck' ) ), $view['url'], 'The address names the step it shows.' );
		self::assertSame( self::BASE, $view['clean'] );
		self::assertSame( self::BASE, $view['action'] );
		self::assertSame( array(), $view['carry'] );

		self::assertSame( array( 'deck', 'trucks', 'wheels', 'bearings', 'hardware', 'grip', 'review' ), array_column( $view['progress'], 'key' ), 'Risers the kit does not require are no step.' );
		self::assertSame(
			array(
				'key'     => 'deck',
				'label'   => 'Deck',
				'state'   => 'Deck, current step',
				'done'    => false,
				'linked'  => false,
				'current' => true,
				'url'     => '',
				'aria'    => 'step',
			),
			$view['progress'][0]
		);
		self::assertSame( array( 'Trucks, to come', false, false, '', false ), array( $view['progress'][1]['state'], $view['progress'][1]['done'], $view['progress'][1]['current'], $view['progress'][1]['url'], $view['progress'][1]['aria'] ) );
		self::assertSame( 'Review', $view['progress'][6]['label'] );

		$step = $view['step'];
		self::assertSame( 'deck', $step['slot'] );
		self::assertSame( 'Deck', $step['legend'] );
		self::assertSame( 'cbuild[deck]', $step['name'] );
		self::assertSame( 'cbuild[step]', $step['stepName'] );
		self::assertTrue( $step['hasLead'], 'The deck step says to start with a width until a deck is chosen.' );
		self::assertSame( 'Start with a width. Every later step offers only what fits the deck you choose.', $step['lead'] );

		// The options audit's C3 (D-597): a plugin words the deck step's lead through `cbuild_kit_text`'s `step_lead`.
		$asked                          = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_kit_text' => static function ( string $text, string $field, int $kit, string $of ) use ( &$asked ): string {
				$asked[] = array( $field, $kit, $of, $text );
				return 'step_lead' === $field ? 'Pick the width you ride.' : $text;
			},
		);
		$worded = $this->show( new BuildLink() )['view']['step'];
		unset( $GLOBALS['cbuild_test_filters'] );
		self::assertSame( 'Pick the width you ride.', $worded['lead'] );
		self::assertContains(
			array( 'step_lead', self::KIT, SlotKey::DECK, 'Start with a width. Every later step offers only what fits the deck you choose.' ),
			$asked,
			'asked with the kit, the slot and the lead it replaces'
		);
		self::assertFalse( $step['hasHelp'] );
		self::assertSame( array( 101, 102, 103 ), array_column( $step['options'], 'id' ) );
		self::assertFalse( $step['empty'] );
		self::assertFalse( $step['leave']['shown'], 'A deck is required.' );
		// A hidden None checked would be the group's checked radio: Safari's Tab then reaches no card at all.
		self::assertFalse( $step['leave']['checked'], 'A step that offers no None has none checked.' );
		self::assertSame( 'cbuild-77-deck-none', $step['leave']['id'] );
		self::assertSame( 'None', $step['leave']['label'] );
		self::assertSame(
			array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			),
			$step['back']
		);
		self::assertSame(
			array(
				'value'   => 'trucks',
				'text'    => 'Next: Trucks',
				'ahead'   => array(
					'text'  => 'Next: Wheels',
					'value' => 'wheels',
				),
				'ready'   => false,
				'missing' => 'Choose your deck first.',
			),
			$step['next']
		);
		self::assertSame( array(), $step['before'] );
		self::assertSame( array(), $step['after'] );
		self::assertSame( array( array( 'name' => 'cbuild[_on]', 'value' => 'deck' ) ), $step['tail'], 'the step its widths are pressed on' );

		$card = $step['options'][0];
		self::assertSame( 'cbuild-77-101', $card['input'] );
		self::assertSame( array( 'cbuild-77-101-about', 'cbuild-77-101-notes', 'cbuild-77-101-about cbuild-77-101-notes' ), array( $card['about'], $card['notesId'], $card['describedby'] ), 'The radio is described by the rest of its card.' );
		self::assertSame( '101', $card['value'] );
		self::assertSame( 'Part 101', $card['name'] );
		self::assertSame( 'Choose Part 101', $card['choose'] );
		self::assertSame( 'See the page for Part 101', $card['page'] );
		self::assertSame( 'https://shop.test/?p=101', $card['url'] );
		self::assertFalse( $card['checked'] );
		self::assertFalse( $card['disabled'] );
		self::assertFalse( $card['soldOut'] );
		self::assertSame( array( '$101', '', false ), array( $card['price'], $card['delta'], $card['hasDelta'] ), 'the full price, and no change before the step has a pick (D-249)' );
		self::assertSame( array( '', false, '', false, '', false ), array( $card['brand'], $card['hasBrand'], $card['look'], $card['hasLook'], $card['also'], $card['hasAlso'] ), 'a part listed alone has no look' );
		self::assertSame( 'In stock', $card['stock'] );
		self::assertSame( 'cbuild-card__stock cbuild-card__stock--in-stock', $card['stockClass'] );
		self::assertSame( '', $card['fit'], 'A deck is not fitted against a deck.' );
		self::assertSame( 'cbuild-card__fit cbuild-card__fit--fits', $card['fitClass'] );
		self::assertSame( 'cbuild-card cbuild-card--fits', $card['classes'] );
		self::assertSame( array(), $card['notes'] );
		self::assertSame( 'Recommended', $card['recommendedAs'] );
		self::assertSame( array( true, 'https://shop.test/101.jpg', 300, 300 ), array( $card['hasImage'], $card['src'], $card['width'], $card['height'] ) );
		self::assertFalse( $step['options'][1]['hasImage'], 'Part 102 has no photo.' );
		self::assertSame( '', $step['options'][1]['src'] );

		self::assertTrue( $view['summary']['empty'] );
		self::assertSame( array(), $view['summary']['rows'] );
		self::assertSame( 'Assembly: not added', $view['summary']['assembly'] );
		self::assertSame( 'Add assembly', $view['summary']['toggle']['text'] );
		// A button in a GET form, as every way into a state is (spec: SEO and sharing; milestone 6's audit 29).
		self::assertSame( self::fields( array( 'step' => 'deck', 'assembly' => '1' ) ), $view['summary']['toggle']['fields'] );
		self::assertArrayNotHasKey( 'url', $view['summary']['toggle'], 'No link into a state for a crawler to follow.' );
		self::assertSame( '$0.00', $view['summary']['total'] );
		self::assertFalse( $view['summary']['hasSaved'] );
		self::assertFalse( $view['summary']['hasShips'] );
		self::assertFalse( $view['summary']['hasArrival'] );
		self::assertSame( self::KIT, $view['summary']['kit'] );
		self::assertSame( 'Nothing is chosen yet. Total: $0.00.', $view['status'] );
		// The stage is headed as the prototype's is, with the side shown and a place-holder until a deck is picked.
		self::assertSame( 'Your board', $view['picture']['heading'] );
		self::assertSame( 'Pick a deck to start', $view['picture']['empty'] );
		self::assertSame( array( 'under' => 'Seen from underneath', 'top' => 'Seen from the top' ), $view['picture']['side'] );
		self::assertSame( array(), $view['picture']['items'] );
		self::assertFalse( $view['review']['ready'] );
	}

	// The walkthrough's D-19 (the 1.9.0 audit, D-2269): back at an earlier step, a later step with a pick says it, and is
	// a link where every step up to it has one, the review too, so the shopper need not press Next through each.
	public function test_back_at_an_earlier_step_the_later_steps_picked_say_so_and_are_linked(): void {
		$picks    = array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149, SlotKey::WHEELS => 301, SlotKey::BEARINGS => 501, SlotKey::HARDWARE => 601, SlotKey::GRIP => 701 );
		$progress = $this->show( new BuildLink( $picks, null, SlotKey::WHEELS ) )['view']['progress'];
		self::assertSame( array( 'deck', 'trucks', 'wheels', 'bearings', 'hardware', 'grip', 'review' ), array_column( $progress, 'key' ) );
		self::assertSame( array( true, true, false, true, true, true, true ), array_column( $progress, 'linked' ) );
		self::assertSame( array( true, true, false, false, false, false, false ), array_column( $progress, 'done' ), 'done is before the step shown' );
		self::assertSame( 'Bearings, picked: Part 501', $progress[3]['state'] );
		self::assertSame( 'Review, to come', $progress[6]['state'] );
		self::assertSame( self::url( array( 'deck' => '103', 'trucks' => '149', 'wheels' => '301', 'bearings' => '501', 'hardware' => '601', 'grip' => '701', 'step' => 'grip' ) ), $progress[5]['url'] );
		unset( $picks[ SlotKey::BEARINGS ] );
		$gap = $this->show( new BuildLink( $picks, null, SlotKey::WHEELS ) )['view']['progress'];
		self::assertSame( array( true, true, false, true, false, false, false ), array_column( $gap, 'linked' ), 'past a step with no pick, no link: the next is one tap away, as before' );
		self::assertSame( array( 'Bearings, to come', 'Hardware, picked: Part 601' ), array( $gap[3]['state'], $gap[4]['state'] ) );
	}

	public function test_a_later_step_carries_the_picks_round_it_and_recommends_what_fits_the_deck(): void {
		$link = new BuildLink( array( SlotKey::DECK => 103, SlotKey::GRIP => 701 ), null, SlotKey::TRUCKS, true, 4 );
		$view = $this->show( $link )['view'];
		$step = $view['step'];

		self::assertSame( 'Choose your trucks', $view['heading'] );
		self::assertSame( 'Step 2 of 7:', $view['count'] );
		self::assertSame( 'done', $view['progress'][0]['done'] ? 'done' : 'not done' );
		self::assertSame( 'Deck, done: Part 103', $view['progress'][0]['state'], 'a done step is said with its pick (spec: The step rail)' );
		self::assertSame( array( false, '' ), array( $view['progress'][2]['linked'], $view['progress'][2]['url'] ), 'the step after one with no pick is no link yet' );
		$picked = $this->show( new BuildLink( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149 ), null, SlotKey::TRUCKS ) )['view']['progress'];
		self::assertSame( array( true, false, 'Wheels, to come' ), array( $picked[2]['linked'], $picked[2]['done'], $picked[2]['state'] ), 'once the step has a pick, the next is one tap away' );
		self::assertSame( self::url( array( 'deck' => '103', 'trucks' => '149', 'step' => 'wheels' ) ), $picked[2]['url'] );
		self::assertFalse( $picked[3]['linked'], 'and only the next' );
		self::assertSame( self::url( array( 'deck' => '103', 'grip' => '701', 'step' => 'deck', 'assembly' => '1', 'preset' => '4' ) ), $view['progress'][0]['url'] );
		self::assertFalse( $step['hasLead'] );
		self::assertSame(
			array(
				array(
					'name'  => 'cbuild[deck]',
					'value' => '103',
				),
			),
			$step['before']
		);
		self::assertSame(
			array(
				array(
					'name'  => 'cbuild[grip]',
					'value' => '701',
				),
			),
			$step['after']
		);
		self::assertSame(
			array(
				array(
					'name'  => 'cbuild[assembly]',
					'value' => '1',
				),
				array(
					'name'  => 'cbuild[preset]',
					'value' => '4',
				),
				array(
					'name'  => 'cbuild[_was][deck]',
					'value' => '103',
				),
				array(
					'name'  => 'cbuild[_was][grip]',
					'value' => '701',
				),
			),
			$step['tail'],
			'What the server needs to say what the pick does to the parts after it.'
		);
		self::assertSame( 'Back: Deck', $step['back']['text'] );
		self::assertTrue( $step['back']['shown'] );
		self::assertSame( self::url( array( 'deck' => '103', 'grip' => '701', 'step' => 'deck', 'assembly' => '1', 'preset' => '4' ) ), $step['back']['url'] );
		self::assertSame( 'Next: Wheels', $step['next']['text'] );

		// Nothing is picked for the shopper (D-213): the trucks that fit an 8.5″ deck are labelled, and not chosen.
		self::assertSame( array(), array_values( array_filter( $step['options'], static fn( array $card ): bool => $card['checked'] ) ) );
		$recommended = array_values( array_filter( $step['options'], static fn( array $card ): bool => $card['recommended'] ) );
		self::assertCount( 1, $recommended );
		self::assertSame( 149, $recommended[0]['id'] );
		self::assertSame( 'Recommended for your 8.5″ deck', $recommended[0]['recommendedAs'] );
		self::assertSame( 'Fits your 8.5″ deck', $recommended[0]['fit'] );
		self::assertSame( 'cbuild-card cbuild-card--fits', $recommended[0]['classes'] );

		self::assertSame( array( 'deck', 'grip' ), array_column( $view['summary']['rows'], 'key' ), 'Each slot picked is counted, and no other.' );
		self::assertSame( array( 'Deck', 'Part 103', '', '$70.00' ), array( $view['summary']['rows'][0]['label'], $view['summary']['rows'][0]['name'], $view['summary']['rows'][0]['count'], $view['summary']['rows'][0]['amount'] ) );
		self::assertSame( 'Assembly: $15.00', $view['summary']['assembly'] );
		self::assertSame( 'Remove assembly', $view['summary']['toggle']['text'] );
		self::assertSame( 'deck', $view['picture']['items'][0]['key'] );
		self::assertSame( 'Deck: 8.5″', $view['picture']['items'][0]['label'] );
		self::assertSame( 'Part 103', $view['picture']['items'][0]['name'] );
		// Spec, The picture: the deck is the page's largest paint, and the rest wait to be scrolled to.
		self::assertSame( array( 'eager', 'high' ), array( $view['picture']['items'][0]['loading'], $view['picture']['items'][0]['priority'] ) );
		self::assertSame( array( 'lazy', 'auto' ), array( $view['picture']['items'][1]['loading'], $view['picture']['items'][1]['priority'] ) );
	}

	public function test_a_part_that_does_not_fit_says_so_and_one_the_shop_cannot_supply_stays_chosen_while_the_build_holds_it(): void {
		$parts                    = Shop::parts();
		$parts[ SlotKey::TRUCKS ] = array( Shop::priced( $parts[ SlotKey::TRUCKS ][0], 5000, false ), $parts[ SlotKey::TRUCKS ][2] );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$step = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139 ), null, SlotKey::TRUCKS ) )['view']['step'];

		self::assertSame( array( 139 ), array_column( $step['options'], 'id' ), 'The 149s do not fit an 8″ deck, so they are hidden.' );
		self::assertTrue( $step['options'][0]['soldOut'] );
		self::assertFalse( $step['options'][0]['disabled'], 'The build holds it, so the form still sends it.' );
		self::assertSame( 'cbuild-card cbuild-card--fits cbuild-card--sold-out cbuild-card--chosen', $step['options'][0]['classes'] );
		self::assertSame( 'Fits your 8″ deck', $step['options'][0]['fit'] );

		$parts[ SlotKey::DECK ] = array( Shop::priced( $parts[ SlotKey::DECK ][0], 6000, false ), $parts[ SlotKey::DECK ][1] );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$step = $this->show( new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::DECK ) )['view']['step'];
		self::assertSame( array( 102, 101 ), array_column( $step['options'], 'id' ), 'What the shop cannot supply comes last.' );
		self::assertTrue( $step['options'][1]['disabled'], 'One the build does not hold cannot be picked.' );
		self::assertFalse( $step['options'][1]['checked'] );
		self::assertFalse( $step['options'][0]['disabled'] );
	}

	public function test_a_cards_fit_label_names_what_the_part_was_checked_against(): void {
		// Cowork's review, should-fix 5: wheels said "Fits your 8 in deck" though the trucks are what they are read with.
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$step = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139 ), null, SlotKey::WHEELS ) )['view']['step'];
		self::assertSame( 'Fits your trucks', $step['options'][0]['fit'] );
		self::assertSame( 'Recommended for your trucks', $step['options'][0]['recommendedAs'] );

		$deck = $this->show( new BuildLink( array(), null, SlotKey::DECK ) )['view']['step'];
		self::assertSame( '', $deck['options'][0]['fit'], 'the deck is checked against nothing before it' );
	}

	public function test_a_review_asked_for_with_no_deck_stops_on_the_deck_and_links_to_it(): void {
		$view = $this->show( new BuildLink( array(), null, State::REVIEW ) )['view'];

		self::assertSame( 'Choose your deck', $view['heading'] );
		self::assertSame( 'Step 1 of 7:', $view['count'] );
		self::assertSame( 'Error: Step 1 of 7: Deck', $view['title'] );
		self::assertTrue( $view['errors']['shown'] );
		self::assertSame( 'Fix these before going on', $view['errors']['heading'], 'The heading says what to do; each item names its problem (audit minor 27).' );
		self::assertSame(
			array(
				array(
					'text' => 'Deck: nothing is chosen yet. Choose a part.',
					'url'  => self::url( array( 'step' => 'deck' ) ),
				),
			),
			$view['errors']['items']
		);
	}

	public function test_a_later_step_fits_against_the_parts_its_rules_read(): void {
		// The trucks picked count, and the wheels are read with them (Cowork's review, should-fix 5).
		$cards = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139 ), null, SlotKey::WHEELS ) )['view']['step']['options'];
		self::assertSame( 'Fits your trucks', $cards[0]['fit'] );
		self::assertSame( 303, $cards[2]['id'] );
		self::assertSame( 'Needs ¼″ risers with your trucks', $cards[2]['fit'], '58 mm wheels want a riser under these trucks, and the card says which (spec: Risers, before the pick).' );
		self::assertSame( 'cbuild-card__fit cbuild-card__fit--warn', $cards[2]['fitClass'] );
	}

	public function test_picks_left_empty_by_choice_travel_as_nothing_and_picks_before_without_a_change_stay_out_of_the_address(): void {
		$step = $this->show( new BuildLink( self::STREET, null, SlotKey::GRIP, none: array( SlotKey::RISERS ) ) )['view']['step'];
		self::assertContains(
			array(
				'name'  => 'cbuild[risers]',
				'value' => '0',
			),
			$step['before']
		);

		$view = $this->show( new BuildLink( self::STREET, self::STREET, SlotKey::GRIP ) )['view'];
		self::assertFalse( $view['isChanges'] );
		self::assertStringNotContainsString( '_was', urldecode( $view['url'] ) );
	}

	public function test_undo_goes_back_to_the_first_step_that_changed(): void {
		$was  = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301 );
		$now  = array( SlotKey::DECK => 103, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 302 );
		$undo = $this->show( new BuildLink( $now, $was, SlotKey::WHEELS ) )['view']['changes']['undo']['fields'];
		self::assertSame( self::fields( array( 'deck' => '101', 'trucks' => '139', 'wheels' => '301', 'step' => 'deck' ) ), $undo );
	}

	public function test_a_page_address_with_odd_queries_keeps_them_as_fields(): void {
		$view = $this->show( new BuildLink(), 'https://shop.test/?5=a?b' )['view'];
		self::assertSame( 'https://shop.test/', $view['action'] );
		self::assertSame(
			array(
				array(
					'name'  => '5',
					'value' => 'a?b',
				),
			),
			$view['carry']
		);
	}

	public function test_a_step_that_gives_way_skips_every_slot_after_it_that_is_no_step(): void {
		$shown = $this->show( new BuildLink( $this->withBearings(), null, SlotKey::RISERS ) );
		self::assertSame( SlotKey::HARDWARE, $shown['state']->step, 'neither risers nor the bearings the wheels bring' );
		self::assertSame( 'Choose your hardware', $shown['view']['heading'] );
	}

	public function test_a_step_that_is_no_step_gives_way_to_the_next_and_the_last_to_the_review(): void {
		$shown = $this->show( new BuildLink( self::STREET, null, SlotKey::RISERS ) );
		self::assertSame( SlotKey::BEARINGS, $shown['state']->step );
		self::assertSame( 'Choose your bearings', $shown['view']['heading'] );
		self::assertSame( 'Step 4 of 7:', $shown['view']['count'] );
	}

	// The options audit's B6 (D-651): who decides assembly. Always: no toggle, and the fee on whatever the link asks.
	// Never: no toggle, no fee, no lead time and no returns notice, whatever the link asks. The shopper: as before.
	// The options audit's C1 (D-652): a step's heading is its slot's own question where the kit gives one, and the
	// builder's words otherwise; `cbuild_kit_text` answers it as `slot_question`, and an empty answer keeps the words.
	public function test_a_steps_heading_is_its_slots_question_or_the_builders_words(): void {
		$this->kits->add(
			self::KIT,
			Kit::fromDocuments(
				KitDocuments::slots(),
				KitDocuments::rules(),
				array( 'schema_version' => 1, 'presets' => array() ),
				KitDocuments::assembly(),
				null,
				null,
				array(
					'schema_version' => 1,
					'slot_questions' => array( SlotKey::DECK => 'Which deck do you ride?' ),
				)
			),
			Shop::parts()
		);
		$heading = fn( string $step ): string => $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, $step ) )['view']['heading'];
		self::assertSame( 'Which deck do you ride?', $heading( SlotKey::DECK ) );
		self::assertSame( 'Choose your trucks', $heading( SlotKey::TRUCKS ), 'a slot given none asks in the builder\'s words' );
		$view = $this->show( new BuildLink( array(), null, SlotKey::DECK ) )['view'];
		self::assertSame( array( 'Step 1 of 7:', 'Step 1 of 7: Deck' ), array( $view['count'], $view['title'] ), 'the count and the title keep the slot\'s name' );

		$asked                          = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_kit_text' => static function ( string $text, string $field, int $kit, string $of ) use ( &$asked ): string {
				if ( 'slot_question' !== $field ) {
					return $text;
				}
				$asked[] = array( $kit, $of, $text );
				return SlotKey::TRUCKS === $of ? 'Which trucks fit your deck?' : '  ';
			},
		);
		$deck   = $heading( SlotKey::DECK );
		$trucks = $heading( SlotKey::TRUCKS );
		unset( $GLOBALS['cbuild_test_filters'] );
		self::assertSame( 'Which trucks fit your deck?', $trucks, 'a plugin words a slot given none' );
		self::assertSame( 'Which deck do you ride?', $deck, 'an answer of nothing but spaces keeps the kit\'s question' );
		self::assertSame(
			array(
				array( self::KIT, SlotKey::DECK, 'Which deck do you ride?' ),
				array( self::KIT, SlotKey::TRUCKS, 'Choose your trucks' ),
			),
			$asked,
			'asked with the kit, the slot and the question it replaces: the kit\'s, or the builder\'s words'
		);
	}
}
