<?php
/**
 * The state route's answer: the swaps the review offers for less.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SwapsOffer;
use CreativeBranding\SkateboardBuilder\Port\PartRanks;
use CreativeBranding\SkateboardBuilder\Service\BuildSwaps;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Swaps: the board for less, and what each slot's swap changes.
 */
final class StateAnswerSwapsTest extends TestCase {

	use StateAnswerFixture;

	/**
	 * The answer for a build of the usual kit, with smart swaps (#135).
	 *
	 * @param array<mixed>    $picks The picks.
	 * @param array<int, int> $ranks The shop's ranks, by part.
	 * @return array<string, mixed>
	 */
	private function swapping( array $picks, string $step, array $ranks = array() ): array {
		$state = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, $picks, null, $step, null );
		self::assertNotNull( $state );
		$ranked = new class( $ranks ) implements PartRanks {
			/**
			 * The parts asked about, each call's.
			 *
			 * @var list<list<int>>
			 */
			public array $asked = array();

			/**
			 * @param array<int, int> $ranks The ranks.
			 */
			public function __construct( private array $ranks ) {}

			public function of( Part ...$parts ): array {
				$ids           = array_map( static fn( Part $part ): int => $part->id, $parts );
				$this->asked[] = $ids;
				return array_intersect_key( $this->ranks, array_flip( $ids ) );
			}
		};
		$answer = ( Answers::state( $this->kits, $this->cards ) )->withSwaps( new BuildSwaps( $ranked, new ShopFit() ) );
		$of     = $answer->of( $state, null );
		$of['asked'] = $ranked->asked;
		return $of;
	}

	public function test_the_review_offers_the_board_for_less_then_each_slots_swaps_each_with_the_totals_change(): void {
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10' ) );
		$review                = $this->swapping( Shop::COMPLETE, State::REVIEW );
		$kinds                 = array_map( static fn( array $swap ): string => $swap['kind'] . ' ' . implode( ',', array_column( $swap['parts'], 'part', 'slot' ) ), $review['swaps'] );
		self::assertSame( array( 'board 301', 'less 301', 'better 602' ), $kinds, 'the board for less, then each slot in step order: the trucks and wheels for 8.5 have nothing better that fits' );
		self::assertSame( array( SlotKey::WHEELS ), array_column( $review['swaps'][0]['parts'], 'slot' ) );
		self::assertSame( 302, $review['swaps'][1]['parts'][0]['was'] );
		self::assertSame( 'Part 301', $review['swaps'][1]['parts'][0]['name'], 'named by its card' );
		foreach ( $review['swaps'] as $swap ) {
			$after = Shop::COMPLETE;
			foreach ( $swap['parts'] as $part ) {
				$after[ $part['slot'] ] = $part['part'];
			}
			$total = $this->swapping( $after, State::REVIEW )['total']['total']['amount'];
			self::assertSame( $total - $review['total']['total']['amount'], $swap['change']['amount'], $swap['kind'] . ', with the build discount' );
		}
		self::assertSame( array( -180, '$1.80' ), array( $review['swaps'][1]['change']['amount'], $review['swaps'][1]['change']['text'] ), 'the 2.00 less is 1.80 with 10 % off; the text has no sign' );
		self::assertSame( array( 45, '$0.45' ), array( $review['swaps'][2]['change']['amount'], $review['swaps'][2]['change']['text'] ) );
	}

	public function test_a_step_asks_for_the_ranks_of_its_own_slots_parts_alone_and_a_step_with_no_pick_asks_nothing(): void {
		$wheels = $this->swapping( Shop::COMPLETE, SlotKey::WHEELS, array( 302 => 1, 303 => 5, 301 => 2 ) );
		self::assertSame( array( 'better 301' ), array_map( static fn( array $swap ): string => $swap['kind'] . ' ' . $swap['parts'][0]['part'], $wheels['swaps'] ), 'ranked above the pick and fitting: the 58s need risers' );
		self::assertCount( 1, $wheels['asked'] );
		sort( $wheels['asked'][0] );
		self::assertSame( array( 301, 302, 303 ), $wheels['asked'][0] );

		$open = Shop::COMPLETE;
		unset( $open[ SlotKey::WHEELS ] );
		foreach ( array( $this->swapping( $open, SlotKey::WHEELS ), $this->swapping( Shop::COMPLETE, SlotKey::DECK ) ) as $none ) {
			self::assertSame( array(), $none['swaps'] );
			self::assertSame( array(), $none['asked'], 'nothing looked up' );
		}
		self::assertSame( array(), $this->answer( Shop::COMPLETE, State::REVIEW )['swaps'], 'none without the swaps' );
		$review = $this->answer( Shop::COMPLETE, State::REVIEW );
		self::assertSame( array( '', 0 ), array( $review['dearest'], $review['step_parts'] ), 'the review lists no part, so keeps no room (D-2781)' );
	}

	// #135: the board for less takes, in a later slot, a part the build's own picks hid. The 58 mm wheels need the 1/4"
	// risers, which hide the 1" bolts; once the board drops to the 52s and the 1/8" risers, the 1" bolts fit and cost less.
	public function test_the_board_for_less_takes_a_part_the_picks_it_changes_had_hidden(): void {
		$picks  = array(
			SlotKey::WHEELS   => 303,
			SlotKey::RISERS   => 402,
			SlotKey::HARDWARE => 602,
		) + Shop::COMPLETE;
		$review = $this->swapping( $picks, State::REVIEW );
		self::assertSame( 'board', $review['swaps'][0]['kind'] );
		self::assertSame(
			array(
				SlotKey::WHEELS   => 301,
				SlotKey::RISERS   => 401,
				SlotKey::HARDWARE => 601,
			),
			array_column( $review['swaps'][0]['parts'], 'part', 'slot' )
		);
	}

	// #135: a part for less whose saving the build discount rounds away is no saving to offer, alone or on the board.
	// A better one is offered whatever it costs.
	public function test_a_part_for_less_whose_saving_rounds_to_nothing_is_not_offered(): void {
		$parts                      = Shop::parts();
		$parts[ SlotKey::WHEELS ][] = Shop::priced( Builds::wheel( '52', 305 ), 2999 );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$picks = array( SlotKey::WHEELS => 301 ) + Shop::COMPLETE;
		$kinds = static fn( array $answer ): array => array_map( static fn( array $swap ): string => $swap['kind'] . ' ' . implode( ',', array_column( $swap['parts'], 'part', 'slot' ) ) . ' ' . $swap['change']['amount'], $answer['swaps'] );

		self::assertSame( array( 'board 305 -1', 'less 305 -1', 'better 302 200', 'better 602 50' ), $kinds( $this->swapping( $picks, State::REVIEW ) ), 'a cent less is a saving' );
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '50' ) );
		self::assertSame( array( 'better 302 100', 'better 602 25' ), $kinds( $this->swapping( $picks, State::REVIEW ) ), 'half a cent less rounds to the same total' );
	}

	// #135: the kit's Offer smart swaps, and a plugin's answer to cbuild_swaps, turn the swaps off on a build that has some.
	public function test_a_plugin_that_turns_the_swaps_off_leaves_a_build_none(): void {
		self::assertNotSame( array(), $this->swapping( Shop::COMPLETE, State::REVIEW )['swaps'] );
		$GLOBALS['cbuild_test_filters']['cbuild_swaps'] = static fn( bool $offers, int $kit ): bool => ! ( $offers && self::KIT === $kit );
		self::assertSame( array(), $this->swapping( Shop::COMPLETE, State::REVIEW )['swaps'] );
	}

	// The 1.14.0 audit's TUNIT-9: the kit's own Offer smart swaps, off, is the filter's default, so the build has none.
	public function test_a_kit_that_turns_the_swaps_off_leaves_a_build_none(): void {
		$this->kits->add( self::KIT, KitDocuments::kit( KitDocuments::slotsDefaulting( array() ), null, null, null, null, null, array( 'schema_version' => 1, SettingsKeys::SWAPS => false ) ), Shop::parts() );
		self::assertSame( array(), $this->swapping( Shop::COMPLETE, State::REVIEW )['swaps'] );
	}

	// C-70 (D-1134): whether swaps are offered is SwapsOffer's, and a plugin's answer counts only where it is true.
	public function test_swaps_are_offered_where_a_slot_can_swap_and_the_plugin_answers_true(): void {
		$review = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, Shop::COMPLETE, null, State::REVIEW, null );
		$start  = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, array(), null, SlotKey::DECK, null );
		self::assertNotNull( $review );
		self::assertNotNull( $start );
		self::assertTrue( SwapsOffer::wanted( $review ) );
		self::assertFalse( SwapsOffer::wanted( $start ), 'nothing to swap' );
		$GLOBALS['cbuild_test_filters']['cbuild_swaps'] = static fn(): int => 1;
		self::assertFalse( SwapsOffer::wanted( $review ), 'an answer that is not true' );
	}

	// L3-17 (S3-8): a build with nothing to swap does not ask a plugin whether to offer swaps.
	public function test_a_build_with_nothing_to_swap_asks_no_plugin_about_swaps(): void {
		$asked = 0;
		$GLOBALS['cbuild_test_filters']['cbuild_swaps'] = static function ( bool $offers ) use ( &$asked ): bool {
			++$asked;
			return $offers;
		};
		self::assertSame( array(), $this->swapping( array(), SlotKey::DECK )['swaps'] );
		self::assertSame( 0, $asked );
		$this->swapping( Shop::COMPLETE, State::REVIEW );
		self::assertSame( 1, $asked, 'a build with swaps asks once' );
	}
}
