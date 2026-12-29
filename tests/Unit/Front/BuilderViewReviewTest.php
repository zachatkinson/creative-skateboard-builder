<?php
/**
 * The builder's view: the review, the saved build's prices, Quick Look and the 3D view.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangedWords;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangesView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ThreeButtons;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderViewFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The review: the change panel's notices, prices said then and now, Quick Look's banner and the 3D view.
 */
final class BuilderViewReviewTest extends TestCase {

	use BuilderViewFixture;

	// #135, D-397: the change panel shows no swap's notice, though the address still holds the swap's Undo.
	public function test_the_change_panel_shows_no_swaps_notice(): void {
		$answer = array(
			'changes' => self::retnaChanged(),
		);
		$link   = new BuildLink( array( SlotKey::DECK => 101, SlotKey::WHEELS => 301 ), null, SlotKey::TRUCKS, undo: array( SlotKey::WHEELS => 302 ) );
		self::assertTrue( $this->view( array(), SlotKey::TRUCKS, $link )['swapped']['shown'], 'a step says the swap' );
		$panel = $this->view( $answer, SlotKey::TRUCKS, $link )['swapped'];
		self::assertFalse( $panel['shown'] );
		self::assertSame( 'Swapped: wheels.', $panel['text'], 'the rest as the step has it' );
	}

	// #136, D-254: what changed in a saved build, in words My builds' compare and the reopened build both say: each new
	// price by its slot, then and now; the reopened build's panel lists the prices' words alone.
	public function test_a_saved_builds_new_prices_are_said_by_slot_then_and_now(): void {
		$reopened = array(
			'changes' => array(),
			'prices'  => array(
				array(
					'slot'  => 'trucks',
					'label' => 'Truck set',
					'part'  => 149,
					'name'  => 'Indy 149',
					'then'  => '$54.00',
					'now'   => '$59.00',
				),
			),
			'then'    => '$184.00',
			'now'     => '$189.00',
		);
		self::assertSame(
			array(
				'changes' => array(),
				'prices'  => array(
					array(
						'slot' => 'trucks',
						'text' => 'Indy 149: $54.00 when you saved, $59.00 now',
					),
				),
				'totals'  => 'Total: $184.00 when you saved, $189.00 now',
			),
			ChangedWords::of( $reopened )
		);
		$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, array(), null, State::REVIEW );
		self::assertNotNull( $state );
		$view = ChangesView::reopened(
			array(),
			$reopened + array(
				'picks' => array( SlotKey::DECK => 101 ),
				'first' => SlotKey::TRUCKS,
			),
			$state,
			null
		);
		self::assertSame( array( array( 'text' => 'Indy 149: $54.00 when you saved, $59.00 now' ) ), $view['changes']['prices'] );
		self::assertTrue( $view['changes']['hasPrices'] );
	}

	// Milestone 16 (D-1039, D-1044): Quick Look's Add to cart banner, where the kit offers See it at real size and the
	// build can go to the cart: the add's own words, the kit's name and the total, each plain text for a URL's fragment.
	public function test_quick_looks_banner_is_the_adds_words_the_kits_name_and_the_total_where_the_build_can_go_to_the_cart(): void {
		$banner = function ( ?array $settings, array $answer, ?BuildLink $link = null ): mixed {
			$kit = KitDocuments::kit( settings: null === $settings ? null : array( 'schema_version' => 1 ) + $settings );
			$this->kits->add( self::KIT, $kit, Shop::parts() );
			$link ??= new BuildLink( array( SlotKey::DECK => 101 ), null, State::REVIEW );
			$state  = ( Answers::buildState( $this->kits ) )->of( self::KIT, $link->picks, null, State::REVIEW );
			self::assertNotNull( $state );
			$view = ( new BuilderView() )->of( $state->at( State::REVIEW ), $answer + array( 'steps' => self::steps() ), $link, self::BASE, $state->kit->slots->keys(), null );
			self::assertIsArray( $view['review'] );
			return $view['review']['banner'];
		};
		// The title as WordPress gives it: entities, a quote among them, and tags.
		$GLOBALS['cbuild_test_titles'] = array( self::KIT => 'Kim&#039;s rock &amp; roll <em>complete</em>' );
		$ready                         = array(
			'ready' => true,
			'total' => array( 'total' => array( 'text' => '$184.00' ) ),
		);
		self::assertSame(
			array(
				'action' => 'Add to cart',
				'title'  => "Kim's rock & roll complete",
				'price'  => '$184.00',
			),
			$banner( array( 'view_3d' => true ), $ready )
		);
		// From Edit build the add saves the cart's build, and says so.
		self::assertSame( 'Save changes', $banner( array( 'view_3d' => true ), $ready, new BuildLink( array( SlotKey::DECK => 101 ), null, State::REVIEW, replace: 'abc123' ) )['action'] ?? null );
		self::assertNull( $banner( array( 'view_3d' => true ), array( 'ready' => false ) + $ready ), 'a build that can not go to the cart has none' );
		self::assertNull(
			$banner(
				array(
					'view_3d' => true,
					'ar'      => false,
				),
				$ready
			),
			'none where the kit offers no AR'
		);
		self::assertNull( $banner( array( 'view_3d' => false ), $ready ), 'none without the 3D view' );
	}

	// #380 (D-3891): the review's add carries who the board is for where the link holds an answer; Save build never does.
	// #420 (D-4124): no add carries who the board is for, whatever a link from 1.13.0 says.
	public function test_the_reviews_add_carries_no_answer_of_who_the_board_is_for(): void {
		$picks = array( SlotKey::DECK => 101 );
		foreach ( array( 'gift', 'first', 'skate', 'skip', '' ) as $answer ) {
			$review = Cast::map( $this->view( array(), 'review', new BuildLink( $picks, null, 'review', boardFor: $answer ) )['review'] ?? null );
			$fields = array_column( Cast::items( $review['fields'] ?? null ), 'value', 'name' );
			self::assertSame( array( 'add-to-cart', 'cbuild[assembly]' ), array_keys( $fields ), 'the add, for ' . $answer );
			self::assertNotContains( 'cbuild[for]', array_column( Cast::items( $review['saveFields'] ?? null ), 'name' ), 'Save build, for ' . $answer );
		}
	}

	// Walkthrough D-4 (D-2771, D-2825): a deck sold from a kit with the deck required and the rest optional is a deck
	// until a part besides it is picked: the picture is "Your deck", the 3D view offers no tricks, and the summary
	// neither offers nor names assembly. With wheels on it, it is a board again.
	public function test_a_deck_alone_is_a_deck_with_no_tricks_and_no_assembly(): void {
		$slots = KitDocuments::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			$slots['slots'][ $at ]['required'] = 'deck' === $slot['key'];
		}
		$kit = Kit::fromDocuments( $slots, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'view_3d' => true ) );
		$this->kits->add( self::KIT, $kit, Shop::parts() );
		$seen = function ( array $picks ): array {
			$link  = new BuildLink( $picks, null, SlotKey::DECK );
			$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, $link->picks, null, SlotKey::DECK );
			self::assertNotNull( $state );
			$lines = array();
			foreach ( $picks as $slot => $part ) {
				$lines[] = array(
					'slot' => $slot,
					'part' => $part,
				);
			}
			$view = ( new BuilderView() )->of( $state, array( 'total' => array( 'lines' => $lines, 'assembly' => true, 'fee' => array( 'amount' => 1500, 'text' => '$15.00' ) ) ), $link, self::BASE, $state->kit->slots->keys(), null );
			$three   = Cast::map( $view['three'] ?? null );
			$summary = Cast::map( $view['summary'] ?? null );
			return array( Cast::map( $view['picture'] ?? null )['heading'] ?? null, $three['tricks'] ?? null, Cast::map( $three['controls'] ?? null )['tricks'] ?? null, Cast::map( $summary['toggle'] ?? null )['shown'] ?? null, $summary['hasAssembly'] ?? null );
		};
		self::assertSame( array( 'Your deck', false, array(), false, false ), $seen( array( 'deck' => 103 ) ), 'the deck alone' );
		self::assertSame( array( 'Your board', true, array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ), true, true ), $seen( array( 'deck' => 103, 'wheels' => 301 ) ), 'with wheels on it' );
	}

	// Milestone 14 (#139, D-497): the view says whether the kit offers the 3D view, the trick buttons only with it, and
	// the canvas's classes, with what a plugin gives the deck picked, as the board's layers have them.
	public function test_the_3d_view_is_offered_by_the_kits_switches_and_its_canvas_takes_the_decks_classes(): void {
		$three = function ( ?array $settings, BuildLink $link ): array {
			$slots = KitDocuments::slots();
			$kit   = Kit::fromDocuments( $slots, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, null === $settings ? null : array( 'schema_version' => 1 ) + $settings );
			$this->kits->add( self::KIT, $kit, Shop::parts() );
			$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, $link->picks, null, (string) $link->step );
			self::assertNotNull( $state );
			// The answer's total counts the deck picked, as the route's does.
			$lines = array();
			foreach ( $link->picks as $slot => $part ) {
				$lines[] = array(
					'slot' => $slot,
					'part' => $part,
				);
			}
			$view = ( new BuilderView() )->of( $state, array( 'total' => array( 'lines' => $lines ) ), $link, self::BASE, $state->kit->slots->keys(), null );
			self::assertIsArray( $view['three'] );
			return $view['three'];
		};
		$start = new BuildLink( array(), null, SlotKey::DECK );
		foreach ( array(
			'no settings'    => array( null, false, false ),
			'off'            => array( array( 'view_3d' => false ), false, false ),
			'off, tricks on' => array(
				array(
					'view_3d' => false,
					'tricks'  => true,
				),
				false,
				false,
			),
			'on'             => array( array( 'view_3d' => true ), true, true ),
			'on, tricks off' => array(
				array(
					'view_3d' => true,
					'tricks'  => false,
				),
				true,
				false,
			),
			// From 1.5.0 the place it opens on, as its buttons name it (D-660).
			'on the graphic' => array(
				array(
					'view_3d'       => true,
					'view_3d_opens' => 'graphic',
				),
				true,
				true,
				'graphic',
			),
			// From 1.5.0 the board's view (D-690): the 3D view opens first; both offers View in 3D; the 2D picture none.
			'the 3D view'    => array(
				array(
					'view_3d'    => true,
					'board_view' => '3d',
				),
				true,
				true,
				'reset',
				true,
			),
			'both'           => array(
				array(
					'view_3d'    => true,
					'board_view' => 'both',
				),
				true,
				true,
			),
			'the 2D picture' => array(
				array(
					'view_3d'    => false,
					'board_view' => '2d',
				),
				false,
				false,
			),
			// From 1.6.0 See it at real size (D-909, D-910): offered with the 3D view unless the kit turns it off, and never
			// with the 2D picture, whatever the kit says.
			'3D, AR off'     => array(
				array(
					'view_3d'    => true,
					'board_view' => '3d',
					'ar'         => false,
				),
				true,
				true,
				'reset',
				true,
				false,
			),
			'both, AR off'   => array(
				array(
					'view_3d' => true,
					'ar'      => false,
				),
				true,
				true,
				'reset',
				false,
				false,
			),
			'2D, AR on'      => array(
				array(
					'view_3d'    => false,
					'board_view' => '2d',
					'ar'         => true,
				),
				false,
				false,
			),
		) as $case => $expected ) {
			[ $settings, $shown, $tricks ] = $expected;
			self::assertSame(
				array(
					'shown'  => $shown,
					'first'  => $expected[4] ?? false,
					'tricks' => $tricks,
					'ar'     => $expected[5] ?? $shown,
					'canvas' => 'cbuild-3d__canvas',
					'opens'    => $expected[3] ?? 'reset',
					'veiled'   => false,
					'controls' => array(
						'tricks' => false === ( $settings['tricks'] ?? true ) ? array() : array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ),
						'views'  => array( 'top', 'under', 'side', 'graphic' ),
						'zoom'   => true,
						'pan'    => true,
					),
					'buttons'  => ThreeButtons::of(
						array( 'top', 'under', 'side', 'graphic' ),
						false === ( $settings['tricks'] ?? true ) ? array() : array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' )
					),
				),
				$three( $settings, $start ),
				$case
			);
		}
		// 1.8.0 (D-1951): the kit's controls, each its own switch; with every trick off the group is off too.
		$none = $three( array( 'view_3d' => true ) + array_fill_keys( array( 'trick_ollie', 'trick_kickflip', 'trick_heelflip', 'trick_shove_it', 'trick_360_flip' ), false ), $start );
		self::assertFalse( $none['tricks'], 'every trick off' );
		self::assertSame( array(), $none['controls']['tricks'] );
		$some = $three(
			array(
				'view_3d'      => true,
				'trick_ollie'  => false,
				'view_zoom'    => false,
				'view_graphic' => false,
			),
			$start
		);
		self::assertTrue( $some['tricks'], 'some tricks on' );
		self::assertSame(
			array(
				'tricks' => array( 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ),
				'views'  => array( 'top', 'under', 'side' ),
				'zoom'   => false,
				'pan'    => true,
			),
			$some['controls'],
			'each switch off leaves its control out'
		);
		self::assertSame( array( 'Top', 'Underside', 'Side' ), array_column( $some['buttons']['views'], 'text' ), 'and its button, with words (D-2351)' );
		self::assertSame( array( 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ), array_column( $some['buttons']['tricks'], 'value' ) );
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static fn( array $classes, int $part, string $slot ): array => 102 === $part && SlotKey::DECK === $slot ? array( 'is-flagged' ) : $classes;
		self::assertSame( 'cbuild-3d__canvas is-flagged', $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::TRUCKS ) )['canvas'] );
		// The options audit's N2 (M16): a canvas a plugin veils is not shown sharp at real size, so the view says so.
		self::assertTrue( $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::TRUCKS ) )['veiled'] );
		self::assertFalse( $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['veiled'] );
		self::assertSame( 'cbuild-3d__canvas', $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['canvas'] );
		// Each part the canvas draws gives its classes, the deck's first, the grip's and the wheels' after (D-584).
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static fn( array $classes, int $part ): array => array( 102 => array( 'is-flagged' ), 701 => array( 'is-grip' ), 301 => array( 'is-wheel' ) )[ $part ] ?? $classes;
		self::assertSame(
			'cbuild-3d__canvas is-flagged is-grip is-wheel',
			$three(
				array( 'view_3d' => true ),
				new BuildLink(
					array(
						SlotKey::DECK   => 102,
						SlotKey::WHEELS => 301,
						SlotKey::GRIP   => 701,
					),
					null,
					SlotKey::TRUCKS
				)
			)['canvas']
		);
	}

	// TEST-1 (D-2140): the members BuilderView keeps for the previous release's container (D-208) answer as the pieces
	// they moved to.
	public function test_the_members_kept_for_the_previous_release_answer_as_their_pieces(): void {
		$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, array(), null, State::REVIEW );
		self::assertNotNull( $state );
		$link     = new BuildLink();
		$answer   = array( 'currency' => array( 'symbol' => '$' ) );
		$reopened = array(
			'changes' => array(
				array(
					'slot'    => 'wheels',
					'label'   => 'Wheels',
					'was'     => 1,
					'name'    => 'Red wheels',
					'reason'  => 'gone',
					'closest' => null,
				),
			),
			'prices'  => array(),
			'then'    => null,
			'now'     => '$100.00',
			'picks'   => array( SlotKey::DECK => 101 ),
			'first'   => SlotKey::WHEELS,
		);
		$view     = array(
			'isStep'    => true,
			'isReview'  => true,
			'isChanges' => false,
		);
		self::assertSame( ChangesView::reopened( $view, $reopened, $state, true ), ( new BuilderView() )->reopened( $view, $reopened, $state, true ) );
		self::assertTrue( ( new BuilderView() )->reopened( $view, $reopened, $state, true )['isChanges'] );
	}

	// The 1.11.0 audit's ALL-D-6 (D-3408): the review, which has no step, gives the step's part every field a step's has,
	// at every depth, so the template binds the same paths.
	public function test_the_reviews_empty_step_has_every_field_a_step_has(): void {
		self::assertSame( self::shape( $this->view( array(), SlotKey::DECK )['step'] ), self::shape( $this->view( array(), 'review' )['step'] ) );
	}

	// The 1.14.0 rotation's ROT-F-402 (D-4132): the error summary takes the page's focus where it stopped the shopper's
	// move, and only there: errors on a page the shopper reached, as a part a link brought that the kit refused, are
	// listed without taking it.
	public function test_the_error_summary_takes_focus_only_where_it_stopped_the_shoppers_move(): void {
		$link    = new BuildLink( array(), null, SlotKey::DECK );
		$state   = ( Answers::buildState( $this->kits ) )->of( self::KIT, $link->picks, null, SlotKey::DECK );
		$refused = array(
			'refused' => array(
				array(
					'slot'    => SlotKey::TRUCKS,
					'message' => 'This truck is no longer offered.',
				),
			),
		);
		self::assertNotNull( $state );
		foreach ( array( 'stopped' => true, 'reached' => false ) as $how => $focus ) {
			$stopped = $focus ? new BuildProblem( Problem::SlotEmpty, SlotKey::DECK ) : null;
			$view    = ( new BuilderView() )->of( $state, $refused + array( 'steps' => self::steps() ), $link, self::BASE, $state->kit->slots->keys(), $stopped );
			$errors  = Cast::map( $view['errors'] ?? null );
			self::assertTrue( $errors['shown'] ?? null, $how );
			self::assertSame( $focus, $errors['focus'] ?? null, $how );
		}
	}
}
