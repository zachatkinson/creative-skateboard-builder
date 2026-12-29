<?php
/**
 * A build on its way into the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildCart;
use CreativeBranding\SkateboardBuilder\Service\CartPricing;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryCart;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Cart, checkout and orders, Adding a build: the whole build is checked again on the server (slots, rules
 * and stock, each part counted across every line already in the cart), it is given an identifier so two of the
 * same do not merge, and each part becomes a line tied to the kit's. Issue #26: a pick is read from the shop as
 * it is now.
 */
final class BuildCartTest extends TestCase {

	private const KIT = 77;

	/**
	 * A build of the usual kit that fits: an 8.5 deck on 149s with 54 mm wheels.
	 */
	public const PICKS = Shop::COMPLETE;

	/**
	 * How many of each one build takes: every part here is sold as the set a build needs.
	 */
	public const QUANTITIES = array(
		'deck'     => 1,
		'trucks'   => 1,
		'wheels'   => 1,
		'bearings' => 1,
		'hardware' => 1,
		'grip'     => 1,
	);

	private InMemoryKits $kits;

	private InMemoryCart $cart;

	private InMemoryShopSettings $settings;

	private CountingUuids $uuids;

	private BuildCart $builds;

	private FakeMoney $money;

	protected function setUp(): void {
		$this->kits     = new InMemoryKits();
		$this->cart     = new InMemoryCart();
		$this->settings = new InMemoryShopSettings();
		$this->uuids    = new CountingUuids();
		$this->money    = new FakeMoney();
		$this->builds   = Answers::buildCart( $this->kits, $this->cart, $this->settings, $this->uuids, $this->money );
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
	}

	/**
	 * What the cart says of the usual build, with picks changed.
	 *
	 * @param array<string, mixed> $with     Picks to add or replace; null takes one away.
	 * @param array<string, mixed> $request  What else the request says.
	 * @param int                  $quantity How many builds.
	 */
	private function consider( array $with = array(), array $request = array(), int $quantity = 1 ): Verdict {
		$picks = array_filter( $with + self::PICKS, static fn( mixed $pick ): bool => null !== $pick );
		return $this->builds->consider( self::KIT, array( 'picks' => $picks ) + $request, $quantity );
	}

	/**
	 * A refused build's problems, as code, slot and part.
	 *
	 * @return list<array{string, string, int|null}>
	 */
	private static function problems( Verdict $verdict ): array {
		return array_map( static fn( BuildProblem $problem ): array => array( $problem->code->value, $problem->slot, $problem->part ), $verdict->problems );
	}

	public function test_a_build_that_fits_is_taken_with_an_identifier_its_picks_and_how_many_of_each(): void {
		$verdict = $this->consider();
		self::assertNull( $verdict->refusal );
		self::assertSame( array(), $verdict->problems );
		self::assertEquals( new Build( CountingUuids::nth( 1 ), self::KIT, self::PICKS, self::QUANTITIES, false ), $verdict->build );
		self::assertSame( array_values( self::PICKS ), $this->kits->picked, 'each pick is read from the shop itself, once' );
		self::assertSame( 1, $this->kits->readings, 'and all in one reading of the shop, not one for each part' );
		self::assertSame( 0, $this->kits->offered, 'and never from what is kept of the slots\' parts' );
	}

	public function test_the_cart_is_kept_once_before_a_builds_add_is_answered(): void {
		self::assertSame( 0, $this->cart->kept );
		$this->builds->answering();
		self::assertSame( 1, $this->cart->kept, 'issues #51 and #108: the cart kept before the answer goes out' );
	}

	public function test_a_kit_with_no_build_is_refused_whatever_arrives_in_its_place(): void {
		foreach ( array( null, '', 'picks', array(), array( 'picks' => '103' ), array( 'assembly' => true ) ) as $request ) {
			$verdict = $this->builds->consider( self::KIT, $request, 1 );
			self::assertSame( CartRefusal::NoBuild, $verdict->refusal );
			self::assertNull( $verdict->build );
		}
		self::assertFalse( $this->builds->admits( self::KIT ) );
		self::assertSame( array(), $this->kits->picked );
	}

	public function test_a_kit_the_shop_does_not_have_or_does_not_show_is_refused(): void {
		self::assertSame( CartRefusal::KitNotFound, $this->builds->consider( 78, array( 'picks' => self::PICKS ), 1 )->refusal );
		$this->kits->hidden = array( self::KIT );
		self::assertSame( CartRefusal::KitNotFound, $this->consider()->refusal, 'a draft, a private kit, one behind a password' );
		$this->kits->hidden = array();
		$this->kits->unread = array( 79 );
		self::assertSame( CartRefusal::KitNotFound, $this->builds->consider( 79, array( 'picks' => self::PICKS ), 1 )->refusal, 'one whose settings do not read' );
	}

	public function test_assembly_is_what_the_request_says_and_the_kits_default_when_it_says_nothing(): void {
		self::assertFalse( $this->consider()->build?->assembly );
		foreach ( array( true, 1, '1', 'true', 'yes', 'on', ' Yes ', 'TRUE', "on\n" ) as $yes ) {
			self::assertTrue( $this->consider( array(), array( 'assembly' => $yes ) )->build?->assembly, var_export( $yes, true ) );
		}
		foreach ( array( false, 0, '0', '', 'no', 'off', null, array(), 2 ) as $no ) {
			self::assertFalse( $this->consider( array(), array( 'assembly' => $no ) )->build?->assembly, var_export( $no, true ) );
		}
		$this->kits->add( 80, Shop::kit( array(), true ), Shop::parts() );
		self::assertTrue( $this->builds->consider( 80, array( 'picks' => self::PICKS ), 1 )->build?->assembly, 'the kit assembles by default' );
		self::assertFalse( $this->builds->consider( 80, array( 'picks' => self::PICKS, 'assembly' => '0' ), 1 )->build?->assembly );
	}

	// The options audit's B6 (D-651): a kit that says always or never decides, whatever a hostile request sends; the
	// fee follows the build the cart takes.
	public function test_a_kit_that_decides_assembly_is_followed_whatever_the_request_says(): void {
		$decided = static fn( string $choice, bool $on ): Kit => Kit::fromDocuments(
			KitDocuments::slots(),
			KitDocuments::rules(),
			array( 'schema_version' => 1, 'presets' => array() ),
			array( 'schema_version' => 1, 'default_on' => $on, 'fee' => '15', 'lead_time' => '', 'returns_notice' => '' ),
			null,
			null,
			array( 'schema_version' => 1, 'assembly' => $choice )
		);
		foreach ( array(
			'always' => true,
			'never'  => false,
		) as $choice => $assembled ) {
			foreach ( array( true, false ) as $on ) {
				$this->kits->add( 81, $decided( $choice, $on ), Shop::parts() );
				foreach ( array( true, '1', false, '0', 'yes', array( 'on' ) ) as $sent ) {
					$build = $this->builds->consider( 81, array( 'picks' => self::PICKS, 'assembly' => $sent ), 1 )->build;
					self::assertNotNull( $build );
					self::assertSame( $assembled, $build->assembly, $choice . ', default ' . var_export( $on, true ) . ', sent ' . var_export( $sent, true ) );
					self::assertSame( $assembled ? 1500 : 0, $this->builds->fee( $build ), $choice . ': its fee' );
				}
				self::assertSame( $assembled, $this->builds->consider( 81, array( 'picks' => self::PICKS ), 1 )->build?->assembly, $choice . ', nothing sent' );
			}
		}
		$this->kits->add( 81, $decided( 'shopper', false ), Shop::parts() );
		self::assertTrue( $this->builds->consider( 81, array( 'picks' => self::PICKS, 'assembly' => '1' ), 1 )->build?->assembly, 'the shopper decides, as before' );
		self::assertFalse( $this->builds->consider( 81, array( 'picks' => self::PICKS ), 1 )->build?->assembly );
	}

	public function test_a_pick_is_an_id_as_a_number_or_as_a_form_sends_it_and_anything_else_is_no_part(): void {
		self::assertSame( self::PICKS, $this->consider( array( 'deck' => '103' ) )->build?->picks );
		foreach ( array( 0, -103, '0103', '103 ', "103\n", '1e2', 103.0, true, array( 103 ), '1234567890123456789' ) as $sent ) {
			$verdict = $this->consider( array( 'deck' => $sent ) );
			self::assertSame( CartRefusal::BuildRefused, $verdict->refusal, var_export( $sent, true ) );
			self::assertContains( array( 'part_not_in_slot', 'deck', null ), self::problems( $verdict ) );
		}
		self::assertNotContains( 0, $this->kits->picked, 'and the shop is not asked for it' );
	}

	public function test_a_build_with_something_wrong_is_refused_with_each_thing(): void {
		$verdict = $this->consider( array( 'deck' => 302, 'wheels' => null, 'tail' => 9 ) );
		self::assertSame( CartRefusal::BuildRefused, $verdict->refusal );
		self::assertNull( $verdict->build );
		$problems = self::problems( $verdict );
		self::assertContains( array( 'part_not_in_slot', 'deck', 302 ), $problems, 'a wheel is not a deck, though the shop sells it' );
		self::assertContains( array( 'slot_unknown', 'tail', 9 ), $problems );
		self::assertContains( array( 'slot_empty', 'wheels', null ), $problems );
		self::assertFalse( $this->builds->admits( self::KIT ) );

		$blocked = $this->consider( array( 'deck' => 101, 'trucks' => 169 ) );
		self::assertSame( CartRefusal::BuildRefused, $blocked->refusal );
		self::assertContains( 'part_blocked', array_column( self::problems( $blocked ), 0 ), '169s are too wide for an 8.0 deck' );
	}

	// Issue #26: the builder may have shown a part as it was up to two hours ago.
	public function test_a_part_is_judged_as_the_shop_has_it_now(): void {
		$this->kits->now[601] = Shop::priced( Shop::parts()['hardware'][0], 400, false );
		$verdict              = $this->consider();
		self::assertSame( array( array( 'part_sold_out', 'hardware', 601 ) ), self::problems( $verdict ) );

		$this->kits->now[601] = false;
		$gone                 = $this->consider( array(), array( 'assembly' => true ) );
		self::assertSame( array( 'part_not_in_slot', 'hardware', 601 ), self::problems( $gone )[0], 'no longer one a shopper could buy' );
	}

	public function test_each_part_is_counted_across_the_builds_asked_for_and_the_lines_the_cart_holds(): void {
		$this->kits->now[103] = Shop::priced( Shop::parts()['deck'][2], 7000, true, 3 );
		self::assertNull( $this->consider( array(), array(), 3 )->refusal, 'three builds, three decks' );
		self::assertSame( array( array( 'part_short', 'deck', 103 ) ), self::problems( $this->consider( array(), array(), 4 ) ) );

		$this->cart->put( 103, 1 );
		$this->cart->put( 999, 5 );
		$this->cart->put( 103, 1 );
		self::assertNull( $this->consider( array(), array( 'assembly' => true ), 1 )->refusal, 'two in the cart and one more' );
		self::assertSame( array( array( 'part_short', 'deck', 103 ) ), self::problems( $this->consider( array(), array(), 2 ) ), 'two in the cart and two more' );

		$this->kits->now[103] = Shop::priced( Shop::parts()['deck'][2], 7000, true, 2 );
		self::assertSame( array( array( 'part_short', 'deck', 103 ) ), self::problems( $this->consider( array(), array(), 0 ) ), 'a quantity of none is one build, not none' );

		$this->kits->now[103] = Shop::priced( Shop::parts()['deck'][2], 7000, true, 0 );
		$this->cart->lines    = array();
		self::assertSame( array( array( 'part_short', 'deck', 103 ) ), self::problems( $this->consider() ), 'said once, by the validator, where one build alone is too many' );
	}

	// Claude in Cowork's review of milestone 5, M1: the Store API reads JSON, which no max_input_vars bounds.
	public function test_more_picks_than_a_kit_can_have_slots_or_a_key_no_slot_could_have_is_refused_before_anything_is_read(): void {
		$many = array();
		for ( $n = 0; $n <= 20; $n++ ) {
			$many[ 'slot_' . $n ] = 103;
		}
		$read = array( $this->kits->read, $this->kits->readings );
		foreach ( array( $many, array( 'Deck <b>' => 103 ), array( 0 => 103 ), array( str_repeat( 'a', 33 ) => 103 ) ) as $picks ) {
			$verdict = $this->builds->consider( self::KIT, array( 'picks' => $picks ), 1 );
			self::assertSame( CartRefusal::BuildRefused, $verdict->refusal );
			self::assertSame( array(), $verdict->problems, 'and nothing of what was sent is said back' );
		}
		self::assertSame( $read, array( $this->kits->read, $this->kits->readings ), 'neither the kit nor a part is read' );
		array_pop( $many );
		self::assertCount( 20, $many );
		$unknown = array_filter( self::problems( $this->builds->consider( self::KIT, array( 'picks' => $many ), 1 ) ), static fn( array $problem ): bool => 'slot_unknown' === $problem[0] );
		self::assertCount( 20, $unknown, 'twenty keys that could be slots are each judged' );
	}

	public function test_a_build_the_shops_settings_cannot_price_is_refused(): void {
		$this->money->decimals = 9;
		self::assertSame( CartRefusal::NoPrice, $this->consider( array(), array( 'assembly' => true ) )->refusal, 'the fee has no such minor unit' );
		self::assertFalse( $this->builds->admits( self::KIT ) );

		$this->money->decimals = 2;
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10' ) );
		self::assertNull( $this->consider( array(), array( 'assembly' => true ), 2 )->refusal, 'another request, once the settings are right, with the discount the shop set' );
	}

	// ROT-S-6: a build carted before the shop's decimals passed its fee's was charged no fee at checkout; it stops the
	// order, as an add of it is refused.
	public function test_a_build_in_the_cart_the_shops_settings_can_no_longer_price_stops_the_order(): void {
		$build = $this->consider( array(), array( 'assembly' => true ) )->build;
		self::assertNotNull( $build );
		self::assertNull( $this->builds->recheck( $build ) );
		$this->money->decimals = 9;
		self::assertSame( CartRefusal::NoPrice, $this->builds->recheck( $build )?->refusal );
		self::assertSame( array(), $this->builds->recheck( $build )->problems ?? null );
		// Only the fee is out of the shop's decimals: a build the shop does not assemble is priced as it was carted.
		$this->money->decimals = 2;
		$alone                 = $this->consider( array(), array( 'assembly' => false ) )->build;
		self::assertNotNull( $alone );
		$this->money->decimals = 9;
		self::assertNull( $this->builds->recheck( $alone ) );
	}

	public function test_the_hooks_that_ask_twice_are_answered_once_and_two_builds_alike_are_two(): void {
		$first = $this->consider();
		self::assertSame( $first, $this->consider(), 'the same request, the same build' );
		self::assertSame( 1, $this->uuids->given );
		self::assertCount( 6, $this->kits->picked );

		$this->cart->put( self::KIT, 1, $first->build?->toArray() );
		self::assertNull( $this->builds->attach( 'line-1' ) );
		$second = $this->consider();
		self::assertSame( CountingUuids::nth( 2 ), $second->build?->id, 'once the first is in the cart, the same picks are another build' );
		self::assertNotSame( CountingUuids::nth( 2 ), $this->consider( array(), array(), 2 )->build?->id, 'and so is another quantity' );
		self::assertNotSame( $second, $this->consider( array(), array( 'assembly' => true ) ) );
		self::assertNotSame( $second, $this->consider( array( 'risers' => 401 ) ) );

		$this->kits->add( 81, Shop::kit(), Shop::parts() );
		$here  = $this->consider();
		$there = $this->builds->consider( 81, array( 'picks' => self::PICKS ), 1 );
		self::assertSame( array( self::KIT, 81 ), array( $here->build?->kit, $there->build?->kit ), 'the same picks for another kit are that kit\'s build' );
	}

	public function test_a_kit_may_be_bought_only_between_its_build_being_taken_and_its_parts_being_added(): void {
		self::assertFalse( $this->builds->admits( self::KIT ) );
		$build = $this->consider()->build;
		self::assertNotNull( $build );
		self::assertTrue( $this->builds->admits( self::KIT ) );
		self::assertFalse( $this->builds->admits( 78 ) );

		$key = $this->cart->put( self::KIT, 1, $build->toArray() );
		self::assertNull( $this->builds->attach( $key ) );
		self::assertFalse( $this->builds->admits( self::KIT ), 'the next kit needs a build of its own' );
	}

	public function test_a_kits_line_gets_a_line_for_each_part_tied_to_it_at_the_builds_quantity(): void {
		$build = $this->consider( array(), array(), 2 )->build;
		self::assertNotNull( $build );
		$key = $this->cart->put( self::KIT, 2, $build->toArray() );
		self::assertNull( $this->builds->attach( $key ) );

		$lines = $this->cart->lines();
		self::assertCount( 7, $lines );
		$children = $lines[ $key ]->children;
		self::assertCount( 6, $children );
		$slots = array();
		foreach ( $children as $child ) {
			self::assertSame( $key, $lines[ $child ]->kit );
			self::assertSame( 2 * self::QUANTITIES[ $lines[ $child ]->slot ], $lines[ $child ]->quantity );
			$slots[ $lines[ $child ]->slot ] = $lines[ $child ]->part;
		}
		self::assertSame( self::PICKS, $slots, 'in step order' );

		self::assertNull( $this->builds->attach( $key ), 'asked again, it adds nothing' );
		self::assertCount( 7, $this->cart->lines() );
		self::assertNull( $this->builds->attach( $children[0] ), 'a part\'s line is no kit\'s' );
		self::assertNull( $this->builds->attach( 'line-none' ) );
		self::assertCount( 7, $this->cart->lines() );
	}

	public function test_a_kits_line_whose_build_was_not_taken_here_is_removed(): void {
		$forged = ( new Build( CountingUuids::nth( 9 ), self::KIT, self::PICKS, self::QUANTITIES, false ) )->toArray();
		$key    = $this->cart->put( self::KIT, 1, $forged );
		self::assertSame( CartRefusal::NoBuild, $this->builds->attach( $key ) );
		self::assertSame( array(), $this->cart->lines() );

		$key = $this->cart->put( self::KIT, 1, array( 'id' => CountingUuids::nth( 1 ) ) );
		$this->consider();
		self::assertSame( CartRefusal::NoBuild, $this->builds->attach( $key ), 'nor one that does not read' );
		self::assertSame( array(), $this->cart->lines() );

		$loose = $this->cart->put( 103 );
		self::assertNull( $this->builds->attach( $loose ), 'a line with no build is left alone' );
		self::assertCount( 1, $this->cart->lines() );
	}

	public function test_a_part_woocommerce_will_not_add_takes_the_whole_build_out(): void {
		$build = $this->consider()->build;
		self::assertNotNull( $build );
		$loose               = $this->cart->put( 103 );
		$key                 = $this->cart->put( self::KIT, 1, $build->toArray() );
		$this->cart->refuses = array( 302 );
		self::assertSame( CartRefusal::NotAdded, $this->builds->attach( $key ) );
		self::assertSame( array( $loose ), array_keys( $this->cart->lines() ), 'the deck and the trucks that were added go too, and the kit' );
		self::assertFalse( $this->builds->admits( self::KIT ) );
	}

	/**
	 * A build added, its kit's line and its parts', as a shopper would have it in the cart before Edit build.
	 *
	 * @return array{string, Build}
	 */
	private function inCart( array $with = array() ): array {
		$build = $this->consider( $with )->build;
		self::assertNotNull( $build );
		$key = $this->cart->put( self::KIT, 1, $build->toArray() );
		self::assertNull( $this->builds->attach( $key ) );
		return array( $key, $build );
	}

	public function test_an_edited_build_takes_the_place_of_the_one_it_replaces(): void {
		$loose               = $this->cart->put( 103 );
		[ $kept ]            = $this->inCart();
		[ $old, $was ]       = $this->inCart();
		$new                 = $this->consider( array( 'wheels' => 301 ), array( 'replace' => $was->id ) )->build;
		self::assertNotNull( $new );
		$key = $this->cart->put( self::KIT, 1, $new->toArray() );
		self::assertNull( $this->builds->attach( $key ) );

		$lines = $this->cart->lines();
		self::assertArrayNotHasKey( $old, $lines, 'the kit\'s line it replaces is gone' );
		self::assertCount( 1 + 7 + 7, $lines, 'and its parts with it; the other build and the loose line stay' );
		self::assertArrayHasKey( $loose, $lines );
		self::assertArrayHasKey( $kept, $lines );
		self::assertSame( 301, $lines[ $lines[ $key ]->children[2] ]->part, 'the new build has its own wheels' );
	}

	public function test_a_replace_that_names_no_build_in_the_cart_or_is_no_identifier_takes_nothing_out(): void {
		[ $old ] = $this->inCart();
		foreach ( array( CountingUuids::nth( 404 ), '../line-1', array( CountingUuids::nth( 1 ) ), 7 ) as $replace ) {
			$new = $this->consider( array(), array( 'replace' => $replace ) )->build;
			self::assertNotNull( $new );
			self::assertNull( $this->builds->attach( $this->cart->put( self::KIT, 1, $new->toArray() ) ) );
			self::assertArrayHasKey( $old, $this->cart->lines(), var_export( $replace, true ) );
		}
		self::assertCount( 5 * 7, $this->cart->lines() );
	}

	// D-157: the lines of the build an edit replaces go once it is in, so the shop's stock is counted without them.
	public function test_an_edited_build_is_counted_against_the_stock_without_the_lines_it_replaces(): void {
		$this->kits->now[103] = Shop::priced( Shop::parts()['deck'][2], 7000, true, 1 );
		[ , $was ]            = $this->inCart();
		self::assertSame( array( array( 'part_short', 'deck', 103 ) ), self::problems( $this->consider( array( 'wheels' => 301 ) ) ), 'beside it, the one deck is short' );
		self::assertNull( $this->consider( array( 'wheels' => 301 ), array( 'replace' => $was->id ) )->refusal, 'in its place, the one deck is its own' );
	}

	// D-157: an edit is counted against the stock at the quantity it keeps, the cart's, not the one it was sent with.
	public function test_an_edited_build_is_counted_at_the_quantity_the_cart_held_of_the_one_it_replaces(): void {
		$this->kits->now[103] = Shop::priced( Shop::parts()['deck'][2], 7000, true, 2 );
		$build                = $this->consider( array(), array(), 2 )->build;
		self::assertNotNull( $build );
		self::assertNull( $this->builds->attach( $this->cart->put( self::KIT, 2, $build->toArray() ) ) );
		self::assertNull( $this->consider( array( 'wheels' => 301 ), array( 'replace' => $build->id ) )->refusal, 'two in its place, and two decks' );
		$this->kits->now[103] = Shop::priced( Shop::parts()['deck'][2], 7000, true, 1 );
		self::assertSame( array( array( 'part_short', 'deck', 103 ) ), self::problems( $this->consider( array( 'wheels' => 301 ), array( 'replace' => $build->id, 'assembly' => true ) ) ), 'two in its place, and one deck' );
	}

	// D-157: an edit keeps the quantity the cart held of the build it replaces, and sets nothing already right.
	public function test_an_edited_build_keeps_the_quantity_of_the_one_it_replaces_and_sets_none_already_right(): void {
		$build = $this->consider( array(), array(), 2 )->build;
		self::assertNotNull( $build );
		$held = $this->cart->put( self::KIT, 2, $build->toArray() );
		self::assertNull( $this->builds->attach( $held ) );
		$new = $this->consider( array( 'wheels' => 301 ), array( 'replace' => $build->id ), 2 )->build;
		self::assertNotNull( $new );
		$this->cart->resized = array();
		$key                 = $this->cart->put( self::KIT, 2, $new->toArray() );
		self::assertNull( $this->builds->attach( $key ) );
		self::assertSame( array(), $this->cart->resized, 'two of it, as the cart held' );

		$again = $this->consider( array( 'wheels' => 302 ), array( 'replace' => $new->id ) )->build;
		self::assertNotNull( $again );
		$last = $this->cart->put( self::KIT, 1, $again->toArray() );
		self::assertNull( $this->builds->attach( $last ) );
		self::assertSame( 2, $this->cart->lines()[ $last ]->quantity );
		self::assertCount( 7, $this->cart->resized, 'the kit\'s line and each part\'s' );
	}

	// D-157: a build that is refused replaces nothing, whatever build it names.
	public function test_a_refused_build_replaces_nothing(): void {
		[ $old, $was ] = $this->inCart();
		$refused       = $this->consider( array( 'deck' => 999 ), array( 'replace' => $was->id ) );
		self::assertSame( CartRefusal::BuildRefused, $refused->refusal );
		self::assertNull( $refused->build );
		self::assertArrayHasKey( $old, $this->cart->lines() );
	}

	public function test_an_edited_build_the_cart_will_not_take_leaves_the_one_it_replaces_as_it_was(): void {
		[ $old, $was ] = $this->inCart();
		$before        = $this->cart->lines();
		$new           = $this->consider( array( 'wheels' => 301 ), array( 'replace' => $was->id ) )->build;
		self::assertNotNull( $new );
		$key                 = $this->cart->put( self::KIT, 1, $new->toArray() );
		$this->cart->refuses = array( 301 );
		self::assertSame( CartRefusal::NotAdded, $this->builds->attach( $key ) );
		$after = $this->cart->lines();
		ksort( $before );
		ksort( $after );
		self::assertSame( $before, $after, 'every line as it was; put back at the end, as the cart\'s Undo puts a line back (D-157)' );
		self::assertArrayHasKey( $old, $this->cart->lines() );
	}

	// The previous release's container calls these on BuildCart (D-208): each answers as CartPricing does.
	public function test_the_carts_prices_asked_of_the_build_service_are_cart_pricings(): void {
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10', BuildTerms::COUPONS => BuildTerms::ON_PARTS ) );
		$pricing               = new CartPricing( $this->kits, $this->settings, new FakeMoney() );
		$build                 = new Build( 'a', self::KIT, self::PICKS, self::QUANTITIES, true );
		self::assertSame( array( '70', '63.00' ), $pricing->repriced( '70', null, 2 ) );
		self::assertSame( $pricing->repriced( '70', null, 2 ), $this->builds->repriced( '70', null, 2 ) );
		self::assertSame( $pricing->repriced( '63.00', array( '70', '63.00' ), 2 ), $this->builds->repriced( '63.00', array( '70', '63.00' ), 2 ), 'given the line\'s price before' );
		foreach ( array( array( true, false, true, false, false ), array( false, true, false, true, true ), array( true, true, false, false, false ) ) as $asked ) {
			self::assertSame( $pricing->couponTakes( ...$asked ), $this->builds->couponTakes( ...$asked ), implode( ',', array_map( 'json_encode', $asked ) ) );
		}
		self::assertSame( $pricing->fee( $build ), $this->builds->fee( $build ) );
		self::assertGreaterThan( 0, $this->builds->fee( $build ) );
	}

	public function test_a_stored_build_reads_back_and_anything_else_does_not(): void {
		$build = new Build( CountingUuids::nth( 1 ), self::KIT, array( 'deck' => 103 ), array( 'deck' => 1 ), true );
		self::assertEquals( $build, Build::read( $build->toArray() ) );
		$first = new Build( 'a', 1, array( 'deck' => 1 ), array( 'deck' => 1 ), false );
		self::assertEquals( $first, Build::read( $first->toArray() ), 'the smallest of everything' );
		self::assertSame( 1, $build->toArray()['schema_version'] );

		$stored = $build->toArray();
		foreach (
			array(
				null,
				CountingUuids::nth( 1 ),
				array(),
				array( 'schema_version' => 2 ) + $stored,
				array( 'schema_version' => '1' ) + $stored,
				array( 'id' => '' ) + $stored,
				array( 'id' => 7 ) + $stored,
				array( 'kit' => 0 ) + $stored,
				array( 'kit' => '77' ) + $stored,
				array( 'assembly' => 1 ) + $stored,
				array( 'picks' => array(), 'quantities' => array() ) + $stored,
				array( 'picks' => 'deck' ) + $stored,
				array( 'picks' => array( 'deck' => 0 ) ) + $stored,
				array( 'picks' => array( 'deck' => '103' ) ) + $stored,
				array( 'picks' => array( 103 ), 'quantities' => array( 1 ) ) + $stored,
				array( 'quantities' => array( 'deck' => 0 ) ) + $stored,
				array( 'quantities' => array( 'trucks' => 1 ) ) + $stored,
				array( 'quantities' => null ) + $stored,
				array_diff_key( $stored, array( 'id' => 0 ) ),
				array_diff_key( $stored, array( 'kit' => 0 ) ),
				array_diff_key( $stored, array( 'assembly' => 0 ) ),
				array_diff_key( $stored, array( 'picks' => 0 ) ),
			) as $at => $other
		) {
			self::assertNull( Build::read( $other ), (string) $at );
		}
	}
}
