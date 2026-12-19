<?php
/**
 * The builder's view: a step's cards, their notes and sizes, and what changed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangedWords;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProblemText;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShowMore;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ShelfAnswer;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderViewFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The cards: what a card says of fit, size and change, and show more.
 */
final class BuilderViewCardsTest extends TestCase {

	use BuilderViewFixture;

	/**
	 * What ChangedWords says of the wheels, by this name, changed for each reason: gone, sold out, blocked.
	 *
	 * @param string $name The wheels' name, empty for none.
	 * @return list<mixed>
	 */
	private static function wheelsChanged( string $name ): array {
		$change = static fn( string $reason ): array => array(
			'slot'    => 'wheels',
			'label'   => 'Wheels',
			'was'     => 1,
			'name'    => $name,
			'reason'  => $reason,
			'closest' => null,
		);
		$words  = ChangedWords::of(
			array(
				'changes' => array( $change( 'gone' ), $change( 'sold_out' ), $change( 'blocked' ) ),
				'prices'  => array(),
				'then'    => null,
				'now'     => '$100.00',
			)
		);
		return array_column( $words['changes'], 'text' );
	}

	// Spec: A step. The deck step asking its width lists nothing and says nothing is missing; a deck step with no
	// shelf that lists nothing says so.
	public function test_a_deck_step_with_no_shelf_and_nothing_to_list_says_so(): void {
		self::assertTrue( $this->step( array(), SlotKey::DECK )['empty'] );
	}

	// #81: only the picked deck's card, and only against a width asked, says it is picked in another width.
	public function test_only_the_picked_decks_card_says_the_width_asked_is_not_its_own(): void {
		$sized  = static fn( int $id, string $value, string $text ): array => array(
			'part' => array( 'size' => compact( 'value', 'text' ) ) + self::option( $id, 'fits' ),
			'name' => 'Part ' . $id,
		);
		$width  = static fn( string $value, string $text, bool $selected ): array => array(
			'value'    => $value,
			'text'     => $text,
			'in_stock' => 1,
			'selected' => $selected,
		);
		$notes  = function ( array $widths ) use ( $sized ): array {
			$answer = array(
				'total' => array( 'lines' => array( array( 'slot' => 'deck', 'part' => 102 ) ) ),
				'shelf' => array(
					'looks'  => array( $sized( 102, '8.25in', '8.25″' ), $sized( 103, '8.5in', '8.5″' ) ),
					'widths' => $widths,
				),
			);
			$cards  = $this->step( $answer, SlotKey::DECK, new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::DECK ) )['options'];
			return array_map( static fn( array $card ): array => array_column( $card['notes'], 'text' ), array_column( $cards, null, 'id' ) );
		};
		$asked  = $notes( array( $width( '8.25in', '8.25″', false ), $width( '8.5in', '8.5″', true ) ) );
		self::assertSame( array( 'Picked in 8.25″. Not made in 8.5″.' ), $asked[102] );
		self::assertSame( array(), $asked[103], 'a card in the width asked that is not picked says nothing' );
		self::assertSame( array( 102 => array(), 103 => array() ), $notes( array( $width( '8.25in', '8.25″', false ), $width( '8.5in', '8.5″', false ) ) ), 'no width asked, nothing to say' );
	}

	// Spec: A step, P9; Cowork's review, minors 5 and 14. A fitting card names what it was checked against by the
	// slot's label inside a sentence.
	public function test_a_fitting_card_names_the_parts_before_it_by_their_labels(): void {
		self::assertSame( 'Fits your truck set', $this->cards( array( self::option( 301, 'fits' ) ) )[301]['fit'] );
	}

	// Spec: A step. A note the owner's to fix is kept quiet on a card that fits, and said on one that warns.
	public function test_a_card_says_its_notes_but_keeps_an_assumed_spec_quiet_where_it_fits(): void {
		$assumed = array(
			'severity' => 'fits',
			'text'     => 'The usual pattern is taken.',
		);
		$warning = array(
			'severity' => 'warn',
			'text'     => 'The bolts are long.',
		);
		$cards   = $this->cards( array( self::option( 302, 'warn', array( $assumed ) ), self::option( 303, 'fits', array( $assumed, $warning ) ) ) );
		self::assertSame( array( 'The usual pattern is taken.' ), array_column( $cards[302]['notes'], 'text' ), 'it may be the reason' );
		self::assertSame( 'Fits, with a note', $cards[302]['fit'], 'a warning with no short label of its own' );
		self::assertSame( array( 'The bolts are long.' ), array_column( $cards[303]['notes'], 'text' ) );
	}

	// Spec: Risers, "Before the pick". A short label is a warning's; a card that does not fit says so.
	public function test_a_card_that_does_not_fit_says_so_whatever_short_label_it_has(): void {
		$message = array(
			'severity' => 'block',
			'text'     => 'Too big.',
			'short'    => 'Needs ⅛″ risers with your trucks',
		);
		self::assertSame( 'Does not fit', $this->cards( array( self::option( 304, 'block', array( $message ) ) ) )[304]['fit'] );
	}

	// D-279 and D-273: the picked card's sizes follow it as picks of the step, a sold-out size said and not offered,
	// and its brand is said first by its own ID.
	public function test_the_picked_cards_sizes_are_radios_of_their_own_and_a_sold_out_one_cannot_be_picked(): void {
		$sized  = static fn( int $part, string $text, bool $stock, bool $picked ): array => array(
			'part'     => $part,
			'text'     => $text,
			'in_stock' => $stock,
			'picked'   => $picked,
		);
		$answer = array(
			'total' => array( 'lines' => array( array( 'slot' => 'wheels', 'part' => 301 ) ) ),
			'shelf' => array(
				'looks' => array(
					array(
						'part'  => self::option( 301, 'fits' ),
						'name'  => 'Retna',
						'brand' => 'Spitfire',
						'sized' => array( $sized( 301, '52 mm', true, true ), $sized( 305, '54 mm', true, false ), $sized( 306, '56 mm', false, false ) ),
					),
				),
			),
		);
		$card   = $this->step( $answer, SlotKey::WHEELS, new BuildLink( array( SlotKey::WHEELS => 301 ), null, SlotKey::WHEELS ) )['options'][0];
		self::assertSame( 'cbuild-77-301-brand', $card['brandId'] );
		$inputs = $card['sizeGroup']['inputs'];
		self::assertSame( array( 'cbuild-77-301-size-301', 'cbuild-77-301-size-305', 'cbuild-77-301-size-306' ), array_column( $inputs, 'id' ) );
		self::assertSame( array( false, false, true ), array_column( $inputs, 'disabled' ) );
		self::assertSame( array( '52 mm', '54 mm', '56 mm, sold out' ), array_column( $inputs, 'label' ) );
	}

	/**
	 * The 1.6.0 audit's S11-10: a part with no name is said by a sentence of its own for each reason, not by "a part"
	 * put in the named sentence's slot, which a language with gender and agreement cannot word.
	 */
	public function test_a_changed_part_with_no_name_is_said_by_a_sentence_of_its_own(): void {
		self::assertSame(
			array( 'Wheels: the part chosen is no longer in the shop.', 'Wheels: the part chosen is sold out.', 'Wheels: the part chosen no longer fits.' ),
			self::wheelsChanged( '' )
		);
	}

	// A named part says why it changed in a sentence for each reason, as one with no name does.
	public function test_a_changed_part_with_a_name_says_why_for_each_reason(): void {
		self::assertSame(
			array( 'Wheels: Bones is no longer in the shop.', 'Wheels: Bones is sold out.', 'Wheels: Bones no longer fits.' ),
			self::wheelsChanged( 'Bones' )
		);
	}

	/**
	 * The 1.9.0 release audit's COH-B3-5 (D-2344): the Show more button asks for the page after the one the answer
	 * pages the shelf at, at any size the link sends.
	 */
	public function test_show_more_asks_for_the_page_after_the_answers(): void {
		$shelf = array(
			'matching' => 200,
			'more'     => 1,
		);
		foreach ( array( 0, 7, Shelf::SHOWN, 90 ) as $sent ) {
			$link = ( new BuildLink( array(), null, SlotKey::WHEELS ) )->showing( $sent );
			self::assertSame( (string) ( ShelfAnswer::page( $link )->shown + Shelf::SHOWN ), ShowMore::page( $shelf, 30, $link )['value'], (string) $sent );
		}
	}

	// "0 of 0 parts shown" is not said: the step says why it lists nothing (#124). One part is counted as it is.
	public function test_show_more_counts_what_is_shown_only_where_something_matches(): void {
		self::assertSame( '', ShowMore::more( array( 'matching' => 0 ), 0 )['count'] );
		self::assertSame( '1 of 1 part shown', ShowMore::more( array( 'matching' => 1 ), 1 )['count'] );
		self::assertSame( array( false, '', '' ), array_values( array_intersect_key( ShowMore::none(), array_flip( array( 'shown', 'value', 'text' ) ) ) ) );
	}

	// Each of a part's messages is a reason of its own, in order.
	public function test_a_parts_reasons_are_each_of_its_messages(): void {
		self::assertSame(
			array( array( 'text' => 'Too wide.' ), array( 'text' => 'Sold out.' ) ),
			ProblemText::reasons( array( array( 'text' => 'Too wide.' ), array( 'text' => 'Sold out.' ) ) )
		);
	}

	// Spec: A saved build that has changed (D-254). Each changed part is named with why, one with no name in a sentence of its own.
	public function test_a_reopened_build_says_why_each_part_changed_and_its_total_now(): void {
		$change = static fn( string $slot, string $name, string $reason, ?array $closest ): array => array(
			'slot'    => $slot,
			'label'   => ucfirst( $slot ),
			'was'     => 1,
			'name'    => $name,
			'reason'  => $reason,
			'closest' => $closest,
		);
		$view   = $this->reopened(
			array(
				$change( 'wheels', '', 'gone', null ),
				$change(
					'trucks',
					'Indy',
					'blocked',
					array(
						'id'   => 139,
						'name' => 'Thunder',
					)
				),
			)
		);
		self::assertSame( array( 'Wheels: the part chosen is no longer in the shop.', 'Trucks: Indy no longer fits.' ), array_column( $view['changes']['items'], 'text' ) );
		self::assertSame( array( false, true, false, true ), array( $view['changes']['hasKept'], $view['changes']['hasItems'], $view['changes']['hasPrices'], $view['changes']['hasTotals'] ) );
		self::assertSame( 'Total now: $100.00', $view['changes']['totals'] );
		self::assertSame( array( 'Your build has changed', '', 'Changed since you saved it' ), array( $view['changes']['heading'], $view['changes']['keptHead'], $view['changes']['goneHead'] ), 'a saved build reopened keeps nothing by a pick' );
		self::assertSame( array( false, false, true ), array( $view['isStep'], $view['isReview'], $view['isChanges'] ) );

		self::assertFalse( $this->reopened( array() )['changes']['hasItems'], 'a build changed only in price has no items' );
	}
}
