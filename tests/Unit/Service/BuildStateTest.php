<?php
/**
 * A build's state.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StateStep;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Catalogue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * Spec, How it fits: the one answer the state route and the abilities give. Each option's fit, the hidden counts,
 * the recommendations, the change list, what keeps the build from the cart, and the total.
 */
final class BuildStateTest extends TestCase {

	private const int KIT = 77;

	private InMemoryKits $kits;

	private InMemoryShopSettings $settings;

	private FakeLogger $logger;

	private BuildState $state;

	private FakeMoney $money;

	protected function setUp(): void {
		$this->money = new FakeMoney();
		$this->kits     = new InMemoryKits();
		$this->settings = new InMemoryShopSettings();
		$this->logger   = new FakeLogger();
		$this->state    = Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money );
		$this->kits->add( self::KIT, self::kit(), self::shop() );
	}

	// D-116: reading a slot's parts from the shop loads every product, so a build's state asks for what is kept.
	public function test_each_slots_parts_come_from_what_is_kept_of_them_once_a_slot(): void {
		$this->of( array( 'deck' => 101 ) );
		self::assertSame( count( self::kit()->slots->keys() ), $this->kits->offered );
		self::assertSame( array(), $this->kits->asked, 'and never by reading the shop' );
	}

	public function test_one_kit_is_read_and_not_the_shops_whole_list(): void {
		$this->kits->add( 78, self::kit(), self::shop() );
		$this->kits->read = 0;
		$this->of();
		self::assertSame( 1, $this->kits->read );
		self::assertNull( $this->state->of( 79, array() ) );
	}

	/**
	 * The usual kit, with a fee of 15.00 for assembly, off by default.
	 *
	 * @param array<string, int> $defaults The default part by slot key.
	 */
	private static function kit( array $defaults = array(), bool $on = false ): Kit {
		return Shop::kit( $defaults, $on );
	}

	/**
	 * A part of the usual kind with a price of its own.
	 */
	private static function priced( Part $part, int $price, bool $inStock = true, ?int $stock = null ): Part {
		return Shop::priced( $part, $price, $inStock, $stock );
	}

	/**
	 * A small shop.
	 *
	 * @return array<string, list<Part>>
	 */
	private static function shop(): array {
		return Shop::parts();
	}

	/**
	 * The state of a build of the usual kit.
	 *
	 * @param array<mixed>      $picks    The picks.
	 * @param array<mixed>|null $previous The picks before.
	 */
	private function of( array $picks = array(), ?array $previous = null, ?string $step = null, ?bool $assembly = null ): State {
		$state = $this->state->of( self::KIT, $picks, $previous, $step, $assembly );
		self::assertNotNull( $state );
		return $state;
	}

	/**
	 * A step of a state, by its slot.
	 */
	private static function step( State $state, string $slot ): StateStep {
		foreach ( $state->steps as $step ) {
			if ( $slot === $step->slot->key ) {
				return $step;
			}
		}
		self::fail( 'No step ' . $slot );
	}

	/**
	 * The ids of options.
	 *
	 * @param list<Option> $options The options.
	 * @return list<int>
	 */
	private static function ids( array $options ): array {
		return array_map( static fn( Option $option ): int => $option->part->id, $options );
	}

	/**
	 * Problems as rows of code, slot and part.
	 *
	 * @param list<BuildProblem> $problems The problems.
	 * @return list<array{string, string, int|null}>
	 */
	private static function rows( array $problems ): array {
		return array_map( static fn( BuildProblem $problem ): array => array( $problem->code->value, $problem->slot, $problem->part ), $problems );
	}

	/**
	 * A complete of the shop's parts that fits: an 8.5 deck on 149s with 54 mm wheels.
	 */
	private const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	public function test_a_kit_the_shop_does_not_have_has_no_state(): void {
		self::assertNull( $this->state->of( 78, array() ) );
		self::assertNull( $this->state->of( 0, self::COMPLETE ) );
	}

	// The auditor's should-fix 11, milestone 4: a published kit that stopped reading, and a build that could not be
	// priced, said nothing to the owner anywhere.
	public function test_a_kit_that_does_not_read_and_a_build_with_no_price_are_logged_once_with_the_kit_and_no_pick(): void {
		$this->state->of( 78, self::COMPLETE );
		$this->state->of( 78, self::COMPLETE );
		$this->state->of( 79, array() );
		self::assertSame(
			array(
				array( 'warning', array( 'kit' => 78 ) ),
				array( 'warning', array( 'kit' => 79 ) ),
			),
			array_map( static fn( array $line ): array => array( $line['level'], $line['context'] ), $this->logger->lines )
		);
		self::assertSame( array( 'kit_unread_78', 'kit_unread_79' ), array_keys( $this->logger->keys ) );
		self::assertStringContainsString( 'Build tab', $this->logger->lines[0]['message'] );

		// A currency with more decimals than money is counted in, and a build the shop assembles.
		$this->logger->lines  = array();
		$this->money->decimals = 99;
		foreach ( array( 1, 2 ) as $time ) {
			try {
				$this->state->of( self::KIT, self::COMPLETE, null, null, true );
				self::fail( 'priced' );
			} catch ( \CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney ) {
				self::assertCount( 1, $this->logger->lines, 'time ' . $time );
			}
		}
		self::assertSame( array( 'error', array( 'kit' => self::KIT ) ), array( $this->logger->lines[0]['level'], $this->logger->lines[0]['context'] ) );
		self::assertArrayHasKey( 'no_price_' . self::KIT, $this->logger->keys );
		self::assertStringContainsString( 'currency', $this->logger->lines[0]['message'] );
	}

	public function test_with_nothing_picked_every_deck_is_offered_and_nothing_is_picked_for_the_shopper(): void {
		$state = $this->of();
		self::assertSame( self::KIT, $state->id );
		self::assertSame( $this->kits->kits[ self::KIT ]['kit'], $state->kit );
		self::assertSame( array( 'deck', 'trucks', 'wheels', 'risers', 'bearings', 'hardware', 'grip' ), array_map( static fn( StateStep $step ): string => $step->slot->key, $state->steps ) );
		self::assertSame( SlotKey::DECK, $state->step );
		self::assertSame( array( 101, 102, 103 ), self::ids( self::step( $state, SlotKey::DECK )->options->offered ) );
		foreach ( $state->steps as $step ) {
			self::assertNull( $step->picked, $step->slot->key );
			self::assertNull( $step->recommended, $step->slot->key . ': nothing starts before the deck' );
			self::assertNull( $step->counted(), $step->slot->key );
			self::assertSame( array(), $step->options->hidden, $step->slot->key . ': held against nothing, everything is offered' );
		}
		self::assertSame( array(), $state->refused );
		self::assertNull( $state->changes );
		self::assertFalse( $state->ready() );
		self::assertSame(
			array( array( 'slot_empty', 'deck', null ), array( 'slot_empty', 'trucks', null ), array( 'slot_empty', 'wheels', null ), array( 'slot_empty', 'bearings', null ), array( 'slot_empty', 'hardware', null ), array( 'slot_empty', 'grip', null ) ),
			self::rows( $state->validation->problems )
		);
		self::assertSame( array(), $state->quote->lines );
		self::assertSame( 0, $state->quote->total, 'assembly is off until the shopper or the kit turns it on' );
	}

	// Zach, 16 Nov 2026 (#45): nothing is picked for the shopper. Each later slot names its recommendation, and the
	// total counts what was picked; the estimate is the build with each recommendation in it.
	public function test_once_the_deck_is_picked_each_later_slot_shows_what_fits_hides_the_rest_with_why_and_names_its_recommendation(): void {
		$state = $this->of( array( SlotKey::DECK => 103 ) );
		self::assertSame( SlotKey::TRUCKS, $state->step, 'the first step with nothing picked' );
		self::assertSame( 103, self::step( $state, SlotKey::DECK )->picked?->part->id );
		self::assertSame( Severity::Fits, self::step( $state, SlotKey::DECK )->picked?->severity );

		// An 8.5 deck: the 149 takes it, the 139 and the 144 are too narrow and the 169 too wide.
		$trucks = self::step( $state, SlotKey::TRUCKS );
		self::assertSame( array( 149 ), self::ids( $trucks->options->offered ) );
		self::assertSame( array( 139, 144, 169 ), self::ids( $trucks->options->hidden ) );
		$groups = $trucks->options->hiddenGroups();
		self::assertSame( array( array( RuleId::R1, MessageCode::DeckAboveRange, 2 ), array( RuleId::R1, MessageCode::DeckBelowRange, 1 ) ), array_map( static fn( $group ): array => array( $group->rule, $group->code, $group->count ), $groups ) );
		self::assertNull( $trucks->picked );
		self::assertSame( 149, $trucks->recommended?->part->id );
		self::assertNull( $trucks->counted(), 'a recommendation is not a pick' );

		// The wheels are held against the picks alone: with no trucks picked, nothing limits them but the deck.
		$wheels = self::step( $state, SlotKey::WHEELS );
		self::assertSame( array( 301, 302, 303 ), self::ids( $wheels->options->offered ) );
		self::assertSame( Severity::Fits, $wheels->options->offer( 303 )?->severity, 'no trucks picked, so no limit' );
		// The recommendation is made for the build the estimate counts: on the recommended trucks, 58 mm warns, and of
		// those that fit clean the middle price is the 302.
		self::assertSame( 302, $wheels->recommended?->part->id, 'the middle price, of those that fit clean' );
		self::assertSame( $wheels->options->offer( 302 ), $wheels->recommended, 'the card the step offers' );
		self::assertNull( self::step( $state, SlotKey::RISERS )->recommended, 'a slot the kit does not require starts empty' );
		self::assertSame( 501, self::step( $state, SlotKey::BEARINGS )->recommended?->part->id );
		self::assertSame( 601, self::step( $state, SlotKey::HARDWARE )->recommended?->part->id );
		self::assertSame( 701, self::step( $state, SlotKey::GRIP )->recommended?->part->id );

		// The total counts the deck alone, and the build needs every slot the kit requires picked before the cart.
		self::assertSame( array( 103 ), array_column( $state->quote->lines, 'part' ) );
		self::assertSame( 7000, $state->quote->total );
		self::assertFalse( $state->ready() );
		self::assertSame(
			array( array( 'slot_empty', 'trucks', null ), array( 'slot_empty', 'wheels', null ), array( 'slot_empty', 'bearings', null ), array( 'slot_empty', 'hardware', null ), array( 'slot_empty', 'grip', null ) ),
			self::rows( $state->validation->problems )
		);

		// The estimate is the board with each recommendation in it, so its full price is no surprise (P9).
		self::assertNotNull( $state->estimate );
		self::assertSame( array( 103, 149, 302, 501, 601, 701 ), array_column( $state->estimate->lines, 'part' ) );
		self::assertSame( array( 1, 1, 1, 1, 1, 1 ), array_column( $state->estimate->lines, 'quantity' ) );
		self::assertSame( 7000 + 5400 + 3200 + 1500 + 400 + 800, $state->estimate->total );
		self::assertSame( $state->quote->assembly, $state->estimate->assembly );
	}

	public function test_the_estimate_is_priced_as_the_total_is_and_given_only_while_a_recommendation_fills_a_slot(): void {
		self::assertNull( $this->of()->estimate, 'nothing is recommended before the deck' );
		self::assertNull( $this->of( self::COMPLETE )->estimate, 'every slot picked: the total says it all' );

		$this->settings->terms = BuildTerms::read( array( 'build_discount' => '10' ) );
		$state                 = $this->of( array( SlotKey::DECK => 103 ), null, null, true );
		$whole                 = $this->of( self::COMPLETE, null, null, true );
		self::assertSame( $whole->quote->total, $state->estimate?->total, 'the same discount and fee as the build it estimates' );
		self::assertSame( 1500, $state->estimate?->fee );
		self::assertSame( $state->quote->fee, $state->estimate?->fee );
	}

	public function test_no_estimate_when_a_required_slot_has_nothing_to_recommend(): void {
		// 58 mm wheels picked on an 8.5 deck, and the shop's bolts sold out: no hardware to recommend. A board that
		// cannot be finished has no estimate.
		$shop                       = self::shop();
		$shop[ SlotKey::HARDWARE ] = array( self::priced( Builds::bolts( '1', 601 ), 400, false, 0 ) );
		$this->kits->add( self::KIT, self::kit(), $shop );
		$state = $this->of( array( SlotKey::DECK => 103, SlotKey::WHEELS => 303 ) );
		self::assertNull( self::step( $state, SlotKey::HARDWARE )->recommended );
		self::assertNull( $state->estimate );
	}

	public function test_a_slot_is_held_against_the_picks_before_it_and_a_pick_stands_in_place_of_a_recommendation(): void {
		$state  = $this->of( array( SlotKey::DECK => 103, SlotKey::WHEELS => 303 ) );
		$wheels = self::step( $state, SlotKey::WHEELS );
		self::assertSame( 303, $wheels->picked?->part->id );
		self::assertSame( Severity::Fits, $wheels->picked?->severity, 'held against the picks: no trucks are picked' );
		self::assertNull( $wheels->recommended, 'a slot with a pick has no recommendation' );
		self::assertSame( $wheels->picked, $wheels->counted() );
		// 58 mm wheels over the recommended trucks' limit ask for a riser, so the risers recommend one, which the total
		// does not count.
		self::assertSame( 402, self::step( $state, SlotKey::RISERS )->recommended?->part->id );
		self::assertSame( array( 103, 303 ), array_column( $state->quote->lines, 'part' ) );
		self::assertSame( SlotKey::TRUCKS, $state->step );
		// The hardware is offered against the picks, which hold no riser; its recommendation is held against the
		// recommended riser, which 1 in bolts do not reach through, so it is the 1¼ in.
		$hardware = self::step( $state, SlotKey::HARDWARE );
		self::assertSame( array( 601, 602 ), self::ids( $hardware->options->offered ) );
		self::assertSame( 602, $hardware->recommended?->part->id );
		self::assertFalse( $state->ready() );

		// With the riser picked, the hardware is held against it.
		$state    = $this->of( array( SlotKey::DECK => 103, SlotKey::WHEELS => 303, SlotKey::RISERS => 402 ) );
		$hardware = self::step( $state, SlotKey::HARDWARE );
		self::assertSame( array( 601 ), self::ids( $hardware->options->hidden ) );
		self::assertSame( RuleId::R4, $hardware->options->hiddenGroups()[0]->rule );

		// The estimate holds the bolts that reach, and the whole build picked could go to the cart: a warning does
		// not keep it from there.
		$state = $this->of( array( SlotKey::DECK => 103, SlotKey::WHEELS => 303 ) );
		self::assertContains( 602, array_column( $state->estimate->lines ?? array(), 'part' ) );
		$state = $this->of( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149, SlotKey::WHEELS => 303, SlotKey::RISERS => 402, SlotKey::BEARINGS => 501, SlotKey::HARDWARE => 602, SlotKey::GRIP => 701 ) );
		self::assertTrue( $state->ready(), 'a warning does not keep a build from the cart' );
	}

	// D-340: picking the recommended wheels took the recommendation off the step, so its cards were listed again by
	// sales and name, and the card just pressed moved. The step still names what it would recommend, for the order.
	public function test_a_step_keeps_the_part_its_cards_are_listed_under_whatever_is_picked_in_it(): void {
		$wheels = self::step( $this->of( array( SlotKey::DECK => 103 ) ), SlotKey::WHEELS );
		self::assertSame( 302, $wheels->recommended?->part->id );
		self::assertSame( $wheels->recommended, $wheels->leads, 'with nothing picked, the recommendation' );
		foreach ( array( 302, 301, 303 ) as $picked ) {
			$wheels = self::step( $this->of( array( SlotKey::DECK => 103, SlotKey::WHEELS => $picked ), null, SlotKey::WHEELS ), SlotKey::WHEELS );
			self::assertNull( $wheels->recommended, 'a slot with a pick has no recommendation' );
			self::assertSame( $wheels->options->offer( 302 ), $wheels->leads, 'picked ' . $picked . ': the card it would recommend' );
		}
		self::assertNull( self::step( $this->of( array( SlotKey::DECK => 103 ) ), SlotKey::DECK )->leads, 'the deck is never recommended' );
		self::assertNull( self::step( $this->of(), SlotKey::WHEELS )->leads, 'nothing starts before the deck' );
	}

	// D-340 costs a second pass of the fit engine for each picked slot it names a lead in, and only the step shown lists
	// its cards: a picked slot off that step names none, so a build with every slot picked pays for one (the
	// integration benchmark's move, cold, went from under 80 ms to 80.4 at p95 while every picked slot paid).
	public function test_a_picked_slot_names_its_lead_only_on_the_step_shown(): void {
		$picks = array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149, SlotKey::WHEELS => 302 );
		$state = $this->of( $picks, null, SlotKey::WHEELS );
		self::assertNotNull( self::step( $state, SlotKey::WHEELS )->leads, 'the step shown' );
		self::assertNull( self::step( $state, SlotKey::TRUCKS )->leads, 'a picked slot before it' );
		self::assertNull( self::step( $this->of( $picks, null, SlotKey::TRUCKS ), SlotKey::WHEELS )->leads, 'a picked slot after it' );
		self::assertNull( self::step( $this->of( $picks ), SlotKey::WHEELS )->leads, 'no step asked: the first with nothing picked is shown' );
		self::assertNotNull( self::step( $this->of( $picks ), SlotKey::BEARINGS )->leads, 'a slot with nothing picked, as before' );
	}

	public function test_the_kits_default_part_is_what_a_slot_starts_on(): void {
		$this->kits->add( self::KIT, self::kit( array( SlotKey::WHEELS => 301 ) ), self::shop() );
		self::assertSame( 301, self::step( $this->of( array( SlotKey::DECK => 103 ) ), SlotKey::WHEELS )->recommended?->part->id );
	}

	public function test_a_slot_with_nothing_to_start_on_stops_the_slots_after_it_from_starting(): void {
		// A 10 in deck: none of the shop's trucks takes it, so nothing after the trucks starts on a part.
		$shop                    = self::shop();
		$shop[ SlotKey::DECK ][] = self::priced( Builds::deck( '10', 104 ), 9000 );
		$this->kits->add( self::KIT, self::kit(), $shop );
		$state = $this->of( array( SlotKey::DECK => 104 ) );
		self::assertSame( array(), self::step( $state, SlotKey::TRUCKS )->options->offered );
		foreach ( array( SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::BEARINGS, SlotKey::HARDWARE, SlotKey::GRIP ) as $slot ) {
			self::assertNull( self::step( $state, $slot )->recommended, $slot );
		}
		self::assertSame( array( 104 ), array_column( $state->quote->lines, 'part' ) );
		self::assertFalse( $state->ready() );

		// With the trucks picked by the shopper, the slots after them start again.
		$state = $this->of( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149 ) );
		self::assertSame( 302, self::step( $state, SlotKey::WHEELS )->recommended?->part->id );
		self::assertSame( SlotKey::WHEELS, $state->step );
	}

	public function test_a_pick_that_is_not_one_of_its_slots_parts_is_refused_and_nothing_is_said_of_it(): void {
		// A truck's ID sent as the deck, an ID the shop does not have, text, and a slot the kit lacks.
		$state = $this->of(
			array(
				SlotKey::DECK   => 149,
				SlotKey::TRUCKS => 999999,
				SlotKey::WHEELS => '302',
				SlotKey::GRIP   => -5,
				'bearings'      => 0,
				'stickers'      => 701,
				'patches'       => 0,
				7               => 103,
			)
		);
		self::assertSame(
			array(
				array( 'part_not_in_slot', 'deck', 149 ),
				array( 'part_not_in_slot', 'trucks', 999999 ),
				array( 'part_not_in_slot', 'wheels', null ),
				array( 'part_not_in_slot', 'grip', null ),
				array( 'part_not_in_slot', 'bearings', null ),
				array( 'slot_unknown', 'stickers', 701 ),
				array( 'slot_unknown', 'patches', null ),
				array( 'slot_unknown', '7', 103 ),
			),
			self::rows( $state->refused )
		);
		foreach ( $state->steps as $step ) {
			self::assertNull( $step->counted(), $step->slot->key );
		}
		self::assertSame( array(), $state->quote->lines, 'none of them is priced' );
		self::assertSame( array(), $state->validation->build );
		self::assertSame( SlotKey::DECK, $state->step );
	}

	public function test_a_pick_the_build_before_it_blocks_is_shown_with_its_reason_and_keeps_the_build_from_the_cart(): void {
		$state  = $this->of( array( SlotKey::TRUCKS => 139 ) + self::COMPLETE );
		$trucks = self::step( $state, SlotKey::TRUCKS );
		self::assertSame( 139, $trucks->picked?->part->id, 'a hidden part that is picked is still the pick' );
		self::assertSame( Severity::Block, $trucks->picked?->severity );
		self::assertSame( MessageCode::DeckAboveRange, $trucks->picked?->reason()?->code );
		self::assertFalse( $state->ready() );
		self::assertSame( array( array( 'part_blocked', 'deck', 103 ), array( 'part_blocked', 'trucks', 139 ) ), self::rows( $state->validation->problems ) );
		self::assertSame( SlotKey::RISERS, $state->step, 'the one step left with nothing picked' );
	}

	public function test_a_part_that_is_sold_out_or_that_the_shop_holds_too_few_of_keeps_the_build_from_the_cart(): void {
		$shop                      = self::shop();
		$shop[ SlotKey::WHEELS ]   = array( self::priced( Builds::wheel( '54', 302 ), 3200, false, 0 ) );
		$single                    = Parts::indy( '149', array( 'baseplate' => 'new_school', 'max_wheel' => '56', 'axle_diameter' => '8', 'set_size' => 1 ) );
		$shop[ SlotKey::TRUCKS ][] = new Part( 150, 'independent', $single->specs, 2700, true, 1 );
		$this->kits->add( self::KIT, self::kit(), $shop );

		$state = $this->of( array( SlotKey::TRUCKS => 150 ) + self::COMPLETE );
		self::assertSame( array( array( 'part_short', 'trucks', 150 ), array( 'part_sold_out', 'wheels', 302 ) ), self::rows( $state->validation->problems ) );
		self::assertFalse( $state->ready() );
		self::assertSame( 2, self::step( $state, SlotKey::TRUCKS )->picked?->quantity, 'two of a truck sold singly' );
		self::assertFalse( self::step( $state, SlotKey::TRUCKS )->picked?->available() );
		self::assertSame( 2 * 2700, $state->quote->lines[1]->total );

		// Neither is what its slot starts on.
		$state = $this->of( array( SlotKey::DECK => 103 ) );
		self::assertSame( 149, self::step( $state, SlotKey::TRUCKS )->recommended?->part->id );
		self::assertNull( self::step( $state, SlotKey::WHEELS )->recommended );
		self::assertSame( array( 302 ), self::ids( self::step( $state, SlotKey::WHEELS )->options->offered ), 'a sold-out part is offered, marked so' );
	}

	// Spec, Presets: each tile shows its total, and "A preset holding a sold-out part says so on its tile".
	public function test_each_preset_is_priced_and_checked_as_a_build_of_its_own_from_the_parts_already_read(): void {
		$shop                    = self::shop();
		$shop[ SlotKey::WHEELS ] = array( self::priced( Builds::wheel( '54', 302 ), 3200, false, 0 ) );
		$presets                 = array(
			'schema_version' => 1,
			'presets'        => array(
				array(
					'name'  => 'Street',
					'picks' => self::COMPLETE,
				),
				array(
					'name'  => 'Gone',
					'picks' => array( SlotKey::DECK => 999 ) + self::COMPLETE,
				),
			),
		);
		$assembly = array(
			'schema_version' => 1,
			'default_on'     => false,
			'fee'            => '15',
			'lead_time'      => '',
			'returns_notice' => '',
		);
		$this->kits->add( self::KIT, KitDocuments::kit( null, null, $presets, $assembly ), $shop );
		$this->kits->offered = 0;

		$state = $this->of( array( SlotKey::DECK => 101 ) );
		self::assertSame( count( self::kit()->slots->keys() ), $this->kits->offered, "each slot's parts read once, for the build and its presets" );
		self::assertCount( 2, $state->presets );

		$street = $state->presets[0];
		$build  = $this->of( self::COMPLETE );
		self::assertSame( $build->quote->total, $street->quote->total, 'the same total as the build it starts' );
		self::assertSame( array( array( 'part_sold_out', 'wheels', 302 ) ), self::rows( $street->validation->problems ) );
		self::assertSame( array(), $street->refused );

		$gone = $state->presets[1];
		self::assertSame( array( array( 'part_not_in_slot', 'deck', 999 ) ), self::rows( $gone->refused ), 'a part the shop no longer offers there' );
	}

	// Walkthrough D-4 (D-2825): a kit with the deck required and the rest optional sells a deck alone, which has nothing to
	// assemble: its total and its preset's tile carry no fee, though assembly is on by default; with trucks, they do.
	public function test_a_deck_alone_is_priced_with_no_assembly_and_so_is_a_preset_of_one(): void {
		$slots = KitDocuments::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			$slots['slots'][ $at ]['required'] = SlotKey::DECK === $slot['key'];
		}
		$presets  = array(
			'schema_version' => 1,
			'presets'        => array(
				array(
					'name'  => 'Deck',
					'picks' => array( SlotKey::DECK => 103 ),
				),
				array(
					'name'  => 'Deck and trucks',
					'picks' => array(
						SlotKey::DECK   => 103,
						SlotKey::TRUCKS => 149,
					),
				),
			),
		);
		$assembly = array(
			'schema_version' => 1,
			'default_on'     => true,
			'fee'            => '15',
			'lead_time'      => '',
			'returns_notice' => '',
		);
		$this->kits->add( self::KIT, KitDocuments::kit( $slots, null, $presets, $assembly ), self::shop() );
		$deck = $this->of( array( SlotKey::DECK => 103 ) );
		self::assertSame( array( false, 0 ), array( $deck->quote->assembly, $deck->quote->fee ), 'the deck alone' );
		$asked = $this->of( array( SlotKey::DECK => 103 ), null, null, true );
		self::assertSame( array( false, 0 ), array( $asked->quote->assembly, $asked->quote->fee ), 'asked for, still none' );
		$more = $this->of(
			array(
				SlotKey::DECK   => 103,
				SlotKey::TRUCKS => 149,
			)
		);
		self::assertSame( array( true, 1500 ), array( $more->quote->assembly, $more->quote->fee ), 'with trucks on it' );
		self::assertSame( array( false, true ), array( $deck->presets[0]->quote->assembly, $deck->presets[1]->quote->assembly ), 'each preset as the build it starts' );
	}

	public function test_the_step_is_the_one_asked_for_when_the_kit_has_it(): void {
		self::assertSame( SlotKey::GRIP, $this->of( array(), null, SlotKey::GRIP )->step );
		self::assertSame( SlotKey::DECK, $this->of( self::COMPLETE, null, SlotKey::DECK )->step );
		self::assertSame( SlotKey::DECK, $this->of( array(), null, 'stickers' )->step, 'a slot the kit lacks is no step' );
		self::assertSame( SlotKey::DECK, $this->of( array(), null, '' )->step );
		self::assertSame( SlotKey::GRIP, $this->of( self::COMPLETE + array( SlotKey::RISERS => 401 ) )->step, 'with every slot picked, the last' );
	}

	public function test_a_slot_left_empty_by_choice_starts_on_no_part_unless_the_kit_requires_it(): void {
		// 58 mm wheels on trucks that take 56: the build asks for risers, and the slot starts on a pair.
		$picks = array(
			SlotKey::DECK   => 103,
			SlotKey::TRUCKS => 149,
			SlotKey::WHEELS => 303,
		);
		$asked = $this->state->of( self::KIT, $picks );
		self::assertNotNull( $asked );
		self::assertNotNull( self::step( $asked, SlotKey::RISERS )->recommended );

		$left = $this->state->of( self::KIT, $picks, null, null, null, array( SlotKey::RISERS, SlotKey::BEARINGS ) );
		self::assertNotNull( $left );
		self::assertNull( self::step( $left, SlotKey::RISERS )->recommended, 'No risers.' );
		self::assertSame( 501, self::step( $left, SlotKey::BEARINGS )->recommended?->part->id, 'A slot the kit requires cannot be left.' );
		self::assertNotNull( self::step( $left, SlotKey::HARDWARE )->recommended, 'And the slots after it start as they would.' );

		$picked = $this->state->of( self::KIT, $picks + array( SlotKey::RISERS => 401 ), null, null, null, array( SlotKey::RISERS ) );
		self::assertSame( 401, self::step( $picked ?? $asked, SlotKey::RISERS )->picked?->part->id, 'A pick stands.' );
	}

	public function test_a_state_moves_to_another_step_and_is_otherwise_the_same(): void {
		$this->settings->terms = BuildTerms::read( array( 'build_discount' => '10' ) );
		$state                 = $this->of( array( SlotKey::DECK => 103, 'stickers' => 1 ), array( SlotKey::DECK => 101 ), SlotKey::DECK );
		$moved                 = $state->at( State::REVIEW );
		self::assertSame( State::REVIEW, $moved->step );
		self::assertSame( SlotKey::DECK, $state->step );
		foreach ( array( 'id', 'kit', 'steps', 'refused', 'validation', 'changes', 'quote', 'discount', 'presets', 'estimate' ) as $held ) {
			self::assertSame( $state->$held, $moved->$held, $held );
		}
		self::assertNotSame( array(), $moved->refused );
		self::assertSame( 1000, $moved->discount );
	}

	public function test_the_review_is_a_step_whatever_the_build_holds(): void {
		self::assertSame( 'review', State::REVIEW );
		self::assertSame( State::REVIEW, $this->of( self::COMPLETE, null, State::REVIEW )->step );
		$blank = $this->of( array(), null, State::REVIEW );
		self::assertSame( State::REVIEW, $blank->step, 'The review of a build that is not ready says what it lacks.' );
		self::assertFalse( $blank->ready() );
		self::assertArrayHasKey( State::REVIEW, Slots::KEPT, 'No slot may take the word.' );
	}

	public function test_the_total_is_the_parts_the_fee_when_the_shop_assembles_and_the_build_discount(): void {
		$parts = 7000 + 5400 + 3200 + 1500 + 400 + 800;
		$state = $this->of( self::COMPLETE );
		self::assertFalse( $state->quote->assembly, 'the kit\'s default: off' );
		self::assertSame( 0, $state->quote->fee );
		self::assertSame( $parts, $state->quote->total );

		$state = $this->of( self::COMPLETE, null, null, true );
		self::assertTrue( $state->quote->assembly );
		self::assertSame( 1500, $state->quote->fee, '15.00 in a currency with two decimals' );
		self::assertSame( $parts + 1500, $state->quote->total );

		// A kit that starts with assembly on, a shopper who turns it off, and a currency with none.
		$this->kits->add( self::KIT, self::kit( array(), true ), self::shop() );
		self::assertTrue( $this->of( self::COMPLETE )->quote->assembly );
		self::assertFalse( $this->of( self::COMPLETE, null, null, false )->quote->assembly );
		$this->money->decimals = 0;
		self::assertSame( 15, $this->of( self::COMPLETE )->quote->fee );
		$this->money->decimals = 2;

		// The shop's build discount comes off each part, and never off the fee.
		$this->settings->terms = BuildTerms::read( array( 'build_discount' => '10' ) );
		$state                 = $this->of( self::COMPLETE );
		self::assertSame( 6300, $state->quote->lines[0]->charged );
		self::assertSame( 1000, $state->discount, 'The state says what it was priced with, for a card to price a part the same way.' );
		$this->settings->terms = BuildTerms::read( array() );
		self::assertSame( 0, $this->of()->discount );
		self::assertSame( $parts - intdiv( $parts, 10 ), $state->quote->parts );
		self::assertSame( intdiv( $parts, 10 ), $state->quote->saved );
		self::assertSame( 1500, $state->quote->fee );
	}

	public function test_a_changed_pick_that_breaks_later_picks_comes_with_its_change_list(): void {
		// The deck goes from 8.5 to 8.0: the 149s no longer take it, and the 139s are the closest that do.
		$before = self::COMPLETE;
		$now    = array( SlotKey::DECK => 101 ) + self::COMPLETE;
		$list   = $this->of( $now, $before )->changes;
		self::assertNotNull( $list );
		self::assertSame( array( 'wheels', 'bearings', 'hardware', 'grip' ), $list->kept );
		self::assertCount( 1, $list->changes );
		self::assertSame( SlotKey::TRUCKS, $list->changes[0]->slot );
		self::assertSame( 149, $list->changes[0]->was->id );
		self::assertSame( 139, $list->changes[0]->closest?->part->id );
		self::assertSame( MessageCode::DeckBelowRange, $list->changes[0]->findings[0]->code );
		self::assertSame( 101, $list->proposed->part( SlotKey::DECK )?->id );
		self::assertSame( 139, $list->proposed->part( SlotKey::TRUCKS )?->id );

		// Nothing has changed yet: the state is of the picks as sent, the trucks blocked.
		$state = $this->of( $now, $before );
		self::assertSame( 149, self::step( $state, SlotKey::TRUCKS )->picked?->part->id );
		self::assertFalse( $state->ready() );
	}

	public function test_no_change_list_without_the_picks_before_or_when_nothing_breaks(): void {
		$now = array( SlotKey::DECK => 101 ) + self::COMPLETE;
		self::assertNull( $this->of( $now )->changes, 'the picks before were not sent' );
		self::assertNull( $this->of( self::COMPLETE, self::COMPLETE )->changes, 'nothing changed' );
		self::assertNull( $this->of( array( SlotKey::WHEELS => 301 ) + self::COMPLETE, self::COMPLETE )->changes, 'the change breaks nothing' );
		self::assertNull( $this->of( array( SlotKey::DECK => 103 ), self::COMPLETE )->changes, 'picks taken away are no change to plan for' );
		self::assertNull( $this->of( self::COMPLETE, array() )->changes, 'a first pick with nothing after it as it was' );
		$blocked = array( SlotKey::TRUCKS => 139 ) + self::COMPLETE;
		self::assertNull( $this->of( $blocked, $blocked )->changes, 'a build that did not fit before and was not changed' );
	}

	public function test_the_change_is_the_first_pick_that_differs_and_the_picks_before_are_looked_up_as_any_are(): void {
		// The deck and the wheels both differ: the deck's change is the one planned for.
		$list = $this->of( array( SlotKey::DECK => 101, SlotKey::WHEELS => 301 ) + self::COMPLETE, self::COMPLETE )->changes;
		self::assertSame( SlotKey::TRUCKS, $list?->changes[0]->slot );

		// A part before that is not its slot's is no part: nothing is planned around it, and nothing is said of it.
		$state = $this->of( array( SlotKey::DECK => 101 ) + self::COMPLETE, array( SlotKey::TRUCKS => 999999, 'stickers' => 1 ) + self::COMPLETE );
		self::assertNull( $state->changes, 'with no trucks before, the deck\'s change breaks nothing' );
		self::assertSame( array(), $state->refused, 'only the picks as they are can be refused' );
	}

	public function test_whatever_the_state_counts_the_validator_answers_for_the_same_build(): void {
		foreach ( array( 1, 2, 3 ) as $seed ) {
			$catalogue = Catalogue::generate( $seed, 25 );
			$this->kits->add( self::KIT, KitDocuments::kit(), $catalogue );
			$deck  = $catalogue[ SlotKey::DECK ][ $seed ]->id;
			$state = $this->of( array( SlotKey::DECK => $deck ) );
			$picks = Parts::picks( array_filter( array_combine( array_map( static fn( StateStep $step ): string => $step->slot->key, $state->steps ), array_map( static fn( StateStep $step ): ?Part => $step->counted()?->part, $state->steps ) ) ) );
			$again = ( new BuildValidator( FitEngine::standard() ) )->validate( KitDocuments::kit(), $picks, Catalogue::ids( $catalogue ) );
			self::assertSame( self::rows( $again->problems ), self::rows( $state->validation->problems ), 'seed ' . $seed );
			self::assertSame( $again->isValid(), $state->ready() );
			foreach ( $state->steps as $step ) {
				self::assertSame( count( $catalogue[ $step->slot->key ] ), count( $step->options->offered ) + count( $step->options->hidden ), 'every part is offered or hidden' );
				if ( null !== $step->recommended ) {
					self::assertSame( Severity::Fits, $step->recommended->severity );
					self::assertTrue( $step->recommended->available() );
				}
			}
		}
	}

	public function test_a_step_counts_its_pick_and_never_its_recommendation(): void {
		$state  = $this->of( array( SlotKey::DECK => 103 ) );
		$trucks = self::step( $state, SlotKey::TRUCKS );
		$deck   = self::step( $state, SlotKey::DECK );
		self::assertNotNull( $deck->picked );
		self::assertNotNull( $trucks->recommended );
		self::assertNull( $trucks->counted() );
		$both = new StateStep( $trucks->slot, $trucks->options, $deck->picked, $trucks->recommended );
		self::assertSame( $deck->picked, $both->counted() );
		self::assertSame( $trucks->slot, $both->slot );
		self::assertSame( $trucks->options, $both->options );
	}

	// D-340: a step's cards are listed under the part it would recommend were nothing picked, which it is handed; the
	// recommendation leads only where it is handed none.
	public function test_a_step_leads_with_the_part_it_is_handed_and_else_with_its_recommendation(): void {
		$trucks = self::step( $this->of( array( SlotKey::DECK => 103 ) ), SlotKey::TRUCKS );
		self::assertNotNull( $trucks->recommended );
		$other = new Option( Shop::parts()[ SlotKey::TRUCKS ][0], array(), null );
		self::assertSame( $other, ( new StateStep( $trucks->slot, $trucks->options, null, $trucks->recommended, $other ) )->leads );
		self::assertSame( $trucks->recommended, ( new StateStep( $trucks->slot, $trucks->options, null, $trucks->recommended ) )->leads );
	}

	/**
	 * The codes of an option's findings.
	 *
	 * @return list<string>
	 */
	private static function codesOf( ?Option $option ): array {
		return array_map( static fn( $finding ): string => $finding->code->value, $option->findings ?? array() );
	}

	// D-245, wired into the steps (found by the spec reviewer's B2 browser test): wheels over the trucks' limit are
	// hidden when no riser in stock clears them with bolts R4 allows, and a riser no bolt reaches through is hidden
	// from the risers step. The small shop's bolts are 1″, and a ¼″ riser needs 1⅛″.
	public function test_wheels_no_riser_and_bolts_in_stock_clear_are_hidden_and_risers_no_bolt_reaches_through(): void {
		$short                       = self::shop();
		$short[ SlotKey::HARDWARE ] = array( self::priced( Builds::bolts( '1', 601 ), 400 ) );
		$this->kits->add( self::KIT, self::kit(), $short );
		$state  = $this->of( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139 ) );
		$wheels = self::step( $state, SlotKey::WHEELS )->options;
		self::assertSame( array( 301, 302 ), self::ids( $wheels->offered ) );
		self::assertSame( array( 303 ), self::ids( $wheels->hidden ) );
		self::assertContains( MessageCode::RiserNoBolts->value, self::codesOf( $wheels->hidden[0] ) );

		$state  = $this->of( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 303 ) );
		$risers = self::step( $state, SlotKey::RISERS )->options;
		self::assertSame( array( 401 ), self::ids( $risers->offered ), 'a ⅛″ riser takes 1″ bolts' );
		self::assertSame( array( 402 ), self::ids( $risers->hidden ) );
		self::assertContains( MessageCode::RiserBoltsShort->value, self::codesOf( $risers->hidden[0] ) );

		// With bolts that reach through a ¼″ riser, as the small shop has, the wheels and the riser are offered.
		$this->kits->add( self::KIT, self::kit(), self::shop() );
		$state = $this->of( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 303 ) );
		self::assertSame( array( 301, 302, 303 ), self::ids( self::step( $state, SlotKey::WHEELS )->options->offered ) );
		self::assertSame( array( 401, 402 ), self::ids( self::step( $state, SlotKey::RISERS )->options->offered ) );
	}
}
