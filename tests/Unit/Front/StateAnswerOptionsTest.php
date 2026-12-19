<?php
/**
 * The state route's answer: the options a step lists, with their cards, ready builds and the owner's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Service\Phases;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, How it fits: the options a step lists, each with its card, the ready builds that pick it and what a plugin says of it.
 */
final class StateAnswerOptionsTest extends TestCase {

	use StateAnswerFixture;

	/**
	 * The auditor's second pass on M12, should-fix 2: `withPhases()` times a copy, and the answer it was called on
	 * times nothing, as an earlier release's container builds it (#125, D-365).
	 */
	public function test_with_phases_times_a_copy_and_leaves_the_answer_it_was_called_on_untimed(): void {
		$state = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, array(), null, SlotKey::DECK, null );
		self::assertNotNull( $state );
		$phases = new Phases( new FakeClock() );
		$plain  = Answers::state( $this->kits, $this->cards );
		$timed  = $plain->withPhases( $phases );
		$plain->of( $state );
		self::assertSame( array(), $phases->took(), 'the answer withPhases() was called on times nothing' );
		$timed->of( $state );
		self::assertArrayHasKey( 'shelf', $phases->took(), 'its copy times its phases' );
	}

	public function test_with_nothing_picked_the_first_step_lists_its_parts_each_with_its_card(): void {
		$answer = $this->answer();

		self::assertSame( array( 'kit', 'step', 'ready', 'texts', 'presets', 'steps', 'options', 'hidden', 'filters', 'matching', 'more', 'dearest', 'step_parts', 'refused', 'problems', 'changes', 'swaps', 'total', 'picture', 'delivery', 'notes', 'shelf', 'bearings_included', 'currency' ), array_keys( $answer ) );
		// How the shop writes a price, for a page that formats a total itself (milestone 11, sent from 1.0.0).
		self::assertSame(
			array(
				'code'               => 'CAD',
				'symbol'             => '$',
				'decimals'           => 2,
				'decimal_separator'  => '.',
				'thousand_separator' => ',',
				'format'             => '%1$s%2$s',
			),
			$answer['currency']
		);
		self::assertFalse( $answer['bearings_included'] );
		self::assertSame( self::KIT, $answer['kit'] );
		self::assertSame( SlotKey::DECK, $answer['step'] );
		self::assertFalse( $answer['ready'] );
		self::assertSame( array( 101, 102, 103 ), self::ids( $answer['options'] ) );
		self::assertSame( array(), $answer['hidden'] );
		self::assertSame(
			array(
				'id'          => 101,
				'brand'       => Builds::deck( '8.0', 101 )->brand,
				'size'        => array(
					'value' => '8in',
					'text'  => '8″',
				),
				'delta'       => array(
					'kind'   => 'more',
					'amount' => 6000,
					'text'   => '+$60.00',
					'change' => '',
				),
				'fit'         => 'fits',
				'in_stock'    => true,
				'available'   => true,
				'quantity'    => 1,
				'picked'      => false,
				'recommended' => false,
				'messages'    => array(),
				'card'        => InMemoryPartCards::listed( 101 ),
				'board'       => null,
				// From 1.3.0 (#137): no ready build picks it.
				'presets'     => array(),
			),
			$answer['options'][0]
		);
		self::assertSame(
			array(
				'slot'        => SlotKey::DECK,
				'label'       => 'Deck',
				'help'        => '',
				'required'    => true,
				'units'       => 1,
				'picked'      => null,
				'recommended' => null,
				'offered'     => 3,
				'hidden'      => 0,
				'groups'      => array(),
				'against'     => array(),
			),
			$answer['steps'][0]
		);
		self::assertSame( array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::RISERS, SlotKey::BEARINGS, SlotKey::HARDWARE, SlotKey::GRIP ), array_column( $answer['steps'], 'slot' ) );
		self::assertNull( $answer['changes'] );
		self::assertSame( array(), $answer['refused'] );
		self::assertSame( 'slot_empty', $answer['problems'][0]['code'] );
		self::assertSame( 'Deck: nothing is chosen yet. Choose a part.', $answer['problems'][0]['message'] );
		self::assertNull( $answer['problems'][0]['part'] );
		self::assertSame(
			array(
				'lines'    => array(),
				'parts'    => self::money( 0, '$0.00' ),
				'saved'    => self::money( 0, '$0.00' ),
				'assembly' => false,
				'fee'      => self::money( 0, '$0.00' ),
				'total'    => self::money( 0, '$0.00' ),
				'estimate' => null,
			),
			$answer['total']
		);
		self::assertSame( array( array( 101, 102, 103 ) ), $this->cards->asked, 'One call, for the step on show and for no other.' );
	}

	public function test_the_owners_own_words_are_in_the_answer_as_typed(): void {
		$bare = $this->answer();
		self::assertSame(
			array(
				'lead_time'      => '',
				'returns_notice' => '',
			),
			$bare['texts']
		);
		self::assertSame( array(), $bare['presets'] );

		$this->worded();
		$answer = $this->answer();
		self::assertSame(
			array(
				'lead_time'      => 'Two working days.',
				'returns_notice' => 'An assembled board goes back whole.',
			),
			$answer['texts']
		);
		self::assertSame(
			array(
				array(
					'name'        => 'Street',
					'description' => 'For ledges and stairs.',
					'picks'       => self::listed( self::STREET ),
				),
				array(
					'name'        => 'Park',
					'description' => '',
					'picks'       => self::listed( self::PARK ),
				),
			),
			array_map( static fn( array $preset ): array => array_intersect_key( $preset, array_flip( array( 'name', 'description', 'picks' ) ) ), $answer['presets'] ),
			'its total and readiness are tested on their own'
		);
		self::assertSame( 'Sold in pairs.', self::step( $answer, SlotKey::TRUCKS )['help'] );
	}

	// #137 (D-392): each option names the ready builds shown that pick it, by their places among the kit's, and its card
	// has the rating the shop shows, said in words, or none.
	public function test_an_option_names_the_ready_builds_that_pick_it_and_its_card_has_its_rating(): void {
		$this->worded();
		$this->cards->rated[301] = array(
			'average' => 4.5,
			'count'   => 12,
		);
		$wheels                  = array();
		foreach ( $this->answer( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139 ), SlotKey::WHEELS )['options'] as $option ) {
			$wheels[ $option['id'] ] = $option;
		}
		self::assertSame( array( 0 ), $wheels[301]['presets'], 'Street picks it' );
		self::assertSame( array( 1 ), $wheels[302]['presets'], 'Park picks it' );
		self::assertSame(
			array(
				'average' => 4.5,
				'count'   => 12,
				'text'    => '4.5 out of 5, 12 reviews',
			),
			$wheels[301]['card']['rating']
		);
		self::assertNull( $wheels[302]['card']['rating'], 'no reviews, or the shop shows no ratings' );

		$bearings = $this->answer( self::STREET, SlotKey::BEARINGS )['options'];
		self::assertSame( array( array( 0, 1 ) ), array_values( array_column( array_filter( $bearings, static fn( array $option ): bool => 501 === $option['id'] ), 'presets' ) ), 'both pick it, in the kit\'s order' );

		// No ready build shown, none named: the kit's Show ready builds off (#104).
		$this->kits->add(
			self::KIT,
			Kit::fromDocuments(
				KitDocuments::slots(),
				KitDocuments::rules(),
				array(
					'schema_version' => 1,
					'presets'        => array(
						array(
							'name'  => 'Street',
							'picks' => self::STREET,
						),
					),
				),
				KitDocuments::assembly(),
				null,
				array(
					'schema_version' => 1,
					'show_presets'   => false,
				)
			),
			Shop::parts()
		);
		$decks = $this->answer( array(), SlotKey::DECK )['options'];
		self::assertContains( 101, array_column( $decks, 'id' ) );
		self::assertSame( array( array() ), array_values( array_column( array_filter( $decks, static fn( array $option ): bool => 101 === $option['id'] ), 'presets' ) ) );
	}

	// Spec, Presets: each tile shows its total, and one holding a sold-out part says so.
	// D-252: "Without one, the tile shows the build's composed picture (milestone 7), not the first part's photo."
	public function test_a_presets_tile_shows_its_rider_photo_else_the_builds_picture_once_made(): void {
		$this->worded( 81 );
		$photo                   = array(
			'src'    => 'https://example.com/rider.jpg',
			'width'  => 300,
			'height' => 400,
			'srcset' => '',
			'sizes'  => '',
		);
		$this->cards->photos[81] = $photo;
		$asked                   = array();
		$state                   = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, array(), null, null, null );
		self::assertNotNull( $state );
		$answer = ( Answers::state( $this->kits, $this->cards ) )
			->withPictures(
				static function ( int $kit, array $picks ) use ( &$asked ): ?string {
					$asked[] = $picks;
					return self::PARK === $picks ? 'https://example.com/pictures/park.webp' : null;
				}
			);
		$presets = $answer->of( $state )['presets'];
		self::assertSame( $photo, $presets[0]['image'], 'the rider photo the preset names' );
		self::assertSame(
			array(
				'src'    => 'https://example.com/pictures/park.webp',
				'width'  => 480,
				'height' => 480,
				'srcset' => '',
				'sizes'  => '',
			),
			$presets[1]['image'],
			'the build\'s picture'
		);
		self::assertSame( array( self::PARK ), $asked, 'asked for the preset with no photo' );
		// F41 (#164): the build's picture is drawn from the parts' layers, so it is marked drawn, as a card's layer image
		// is; a rider photo is not.
		self::assertSame( array( false, true ), array_column( $presets, 'drawn' ) );

		unset( $this->cards->photos[81] );
		$asked = array();
		$presets = $answer->of( $state )['presets'];
		self::assertSame( InMemoryPartCards::card( 101 )['large'], $presets[0]['image'], 'a photo gone, the picture not made: the deck\'s photo' );
		self::assertFalse( $presets[0]['drawn'] );
		self::assertSame( array( self::STREET, self::PARK ), $asked );
		// A deck with no photo: its card picture is its layer image (D-282), marked drawn.
		$this->cards->layered[101] = $photo;
		self::assertSame( array( $photo, true ), array( $answer->of( $state )['presets'][0]['image'], $answer->of( $state )['presets'][0]['drawn'] ) );
		$this->cards->layered = array();

		$asked = array();
		$on    = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, array( SlotKey::DECK => 101 ), null, null, null );
		self::assertNotNull( $on );
		$answer->of( $on );
		self::assertSame( array(), $asked, 'a build begun shows no presets, and asks for none' );

		// The 1.9.0 release audit's COH-B3-1 (D-2333): a link's pick the shop refused leaves the first step with nothing
		// counted, and the page draws no tiles (BuildStart::is()), so the answer asks for no picture either.
		$asked = array();
		$answer->of( $state, new BuildLink( array( SlotKey::DECK => 999999 ) ) );
		self::assertSame( array(), $asked, 'a link with a pick is no start, whatever the shop kept of it' );
		$answer->of( $state, new BuildLink( array(), null, null, null, 1 ) );
		self::assertSame( array(), $asked, 'nor a link that names a preset' );
	}

	// Spec, Presets: each tile says its total. #104 (R1): one a part keeps from the cart, Park with its wheels sold out,
	// is listed in the answer and not shown, and the Catalogue check lists it for the owner. Spec, Presets: "A preset or
	// link that holds one names it", so what keeps Park from the cart carries the wheels' name from their card.
	public function test_each_preset_says_its_total_and_one_a_part_keeps_from_the_cart_is_not_shown(): void {
		$this->worded();
		$parts                    = Shop::parts();
		$parts[ SlotKey::WHEELS ] = array_map( static fn( Part $part ): Part => 302 === $part->id ? Shop::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::WHEELS ] );
		$this->kits->add( self::KIT, $this->kits->kit( self::KIT ), $parts );

		$answer = $this->answer();
		$street = $answer['presets'][0];
		self::assertSame( $this->answer( self::STREET )['total']['total'], $street['total'], "the total of the build it starts, at the kit's own assembly setting" );
		self::assertTrue( $street['ready'] );
		self::assertSame( array(), $street['problems'] );
		self::assertSame( InMemoryPartCards::card( 101 )['large'], $street['image'], "its picture, for now its deck's photo" );
		self::assertCount( 2, $answer['presets'], 'Park is listed, at its place' );
		self::assertSame( array( true, false ), array_column( $answer['presets'], 'shown' ), 'and not shown' );
		self::assertFalse( $answer['presets'][1]['ready'] );
		self::assertSame(
			array(
				array(
					'code'     => 'part_sold_out',
					'slot'     => SlotKey::WHEELS,
					'part'     => 302,
					'message'  => 'Wheels: the part chosen is sold out. Choose another part.',
					'messages' => array(),
					'name'     => 'Part 302',
				),
			),
			$answer['presets'][1]['problems'],
			'what keeps it from the cart, the part named as its card names it'
		);
	}

	public function test_a_plugins_answer_to_each_filter_is_what_the_answer_says(): void {
		$this->worded();
		$asked                           = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_slot_label'   => static function ( string $label, string $slot, int $kit ) use ( &$asked ): string {
				$asked[] = array( 'cbuild_slot_label', $label, $slot, $kit );
				return "[fr] {$label}";
			},
			'cbuild_preset_label' => static function ( string $name, int $position, int $kit ) use ( &$asked ): string {
				$asked[] = array( 'cbuild_preset_label', $name, $position, $kit );
				return "[fr] {$name}";
			},
			'cbuild_kit_text'     => static function ( string $text, string $field, int $kit, string $of ) use ( &$asked ): string {
				$asked[] = array( 'cbuild_kit_text', $text, $field, $kit, $of );
				return "[fr] {$field} {$of}";
			},
		);
		$answer = $this->answer(
			array(
				SlotKey::DECK   => 103,
				SlotKey::TRUCKS => 139,
				'sail'          => 5,
			),
			null,
			array(
				SlotKey::DECK   => 101,
				SlotKey::TRUCKS => 139,
			)
		);

		self::assertSame( array( '[fr] Deck', '[fr] Trucks', '[fr] Wheels', '[fr] Risers', '[fr] Bearings', '[fr] Hardware', '[fr] Grip' ), array_column( $answer['steps'], 'label' ) );
		self::assertSame( '[fr] slot_help trucks', self::step( $answer, SlotKey::TRUCKS )['help'] );
		self::assertSame( '[fr] slot_help deck', self::step( $answer, SlotKey::DECK )['help'] );
		self::assertSame( array( '[fr] Street', '[fr] Park' ), array_column( $answer['presets'], 'name' ) );
		self::assertSame( array( '[fr] preset_description 0', '[fr] preset_description 1' ), array_column( $answer['presets'], 'description' ) );
		self::assertSame(
			array(
				'lead_time'      => '[fr] lead_time ',
				'returns_notice' => '[fr] returns_notice ',
			),
			$answer['texts']
		);
		// The label a plugin gave is the one every sentence and the change list name the slot by.
		self::assertSame( '[fr] Trucks', $answer['changes']['changes'][0]['label'] );
		self::assertContains( '[fr] Trucks: the part chosen does not fit the rest of the build. Choose another part, or change the parts it does not fit.', array_column( $answer['problems'], 'message' ) );
		self::assertSame( 'This kit has no slot called "sail". Start the build again.', $answer['refused'][0]['message'] );

		self::assertContains( array( 'cbuild_slot_label', 'Trucks', SlotKey::TRUCKS, self::KIT ), $asked );
		self::assertContains( array( 'cbuild_preset_label', 'Park', 1, self::KIT ), $asked );
		self::assertContains( array( 'cbuild_kit_text', 'Sold in pairs.', 'slot_help', self::KIT, SlotKey::TRUCKS ), $asked );
		self::assertContains( array( 'cbuild_kit_text', 'For ledges and stairs.', 'preset_description', self::KIT, '0' ), $asked );
		self::assertContains( array( 'cbuild_kit_text', 'Two working days.', 'lead_time', self::KIT, '' ), $asked );
		self::assertContains( array( 'cbuild_kit_text', 'An assembled board goes back whole.', 'returns_notice', self::KIT, '' ), $asked );
		self::assertCount( 7, array_filter( $asked, static fn( array $call ): bool => 'cbuild_slot_label' === $call[0] ), 'Each label is asked for once.' );
	}

	// The forwarder kept for a caller of an earlier release: Words\OwnerWords says the owner's words, and no code of
	// this release asks StateAnswer for them (StateAnswerForwardersTest; the 1.11.0 release audit's ALL-K4-9).
	public function test_a_kits_text_may_be_asked_for_by_itself(): void {
		self::assertSame( 'Ships in a week', StateAnswer::text( 'Ships in a week', 'lead_time', 77 ) );
		$GLOBALS['cbuild_test_filters']['cbuild_kit_text'] = static fn( string $text, string $field, int $kit, string $of ): string => "{$text}|{$field}|{$kit}|{$of}";
		self::assertSame( 'Ships in a week|lead_time|77|', StateAnswer::text( 'Ships in a week', 'lead_time', 77 ) );
		$GLOBALS['cbuild_test_filters']['cbuild_kit_text'] = static fn(): int => 7;
		self::assertSame( 'Ships in a week', StateAnswer::text( 'Ships in a week', 'lead_time', 77 ) );
	}

	public function test_an_answer_to_a_filter_that_is_no_text_leaves_the_owners_words(): void {
		$this->worded();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_slot_label'   => static fn(): ?string => null,
			'cbuild_preset_label' => static fn(): array => array( 'Street' ),
			'cbuild_kit_text'     => static fn(): bool => false,
		);
		$answer                          = $this->answer();

		self::assertSame( 'Trucks', self::step( $answer, SlotKey::TRUCKS )['label'] );
		self::assertSame( 'Sold in pairs.', self::step( $answer, SlotKey::TRUCKS )['help'] );
		self::assertSame( 'Street', $answer['presets'][0]['name'] );
		self::assertSame( 'For ledges and stairs.', $answer['presets'][0]['description'] );
		self::assertSame( 'Two working days.', $answer['texts']['lead_time'] );
		self::assertSame( 'An assembled board goes back whole.', $answer['texts']['returns_notice'] );
	}
}
