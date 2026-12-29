<?php
/**
 * What a deck's page does when the deck is sold only with artwork.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\ArtworkStartAnswer;
use CreativeBranding\SkateboardBuilder\Front\DeckPageForm;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #373 and #374 (D-3808, D-3812): the rule `Front\ArtworkStart`'s hooks act on, in a class that takes plain values (the
 * M23 audit's F4, D-4013): which form a deck's page loses, and what its start button says and opens.
 */
#[CoversClass( ArtworkStartAnswer::class )]
#[CoversClass( DeckPageForm::class )]
final class ArtworkStartAnswerTest extends TestCase {

	public function test_a_deck_sold_only_with_artwork_loses_its_forms_button_by_its_type(): void {
		self::assertSame( DeckPageForm::Kept, DeckPageForm::of( false, false ), 'a plain blank keeps its form' );
		self::assertSame( DeckPageForm::Kept, DeckPageForm::of( false, true ) );
		self::assertSame( DeckPageForm::Simple, DeckPageForm::of( true, false ) );
		self::assertSame( DeckPageForm::Variable, DeckPageForm::of( true, true ) );
		// 1.13.0's ArtworkStart compares the strings (D-208, FRT-107).
		self::assertSame( 'kept', ArtworkStartAnswer::form( false, true ) );
		self::assertSame( ArtworkStartAnswer::SIMPLE, ArtworkStartAnswer::form( true, false ) );
		self::assertSame( ArtworkStartAnswer::VARIABLE, ArtworkStartAnswer::form( true, true ) );
		self::assertSame( array( 'simple', 'variable' ), array( ArtworkStartAnswer::SIMPLE, ArtworkStartAnswer::VARIABLE ) );
	}

	public function test_the_button_says_add_artwork_and_opens_the_kit_chosen_on_its_deck_step_alone(): void {
		$button = ArtworkStartAnswer::button( self::button( 7 ), self::kits( array( 8, 7 ) ), self::unordered( ... ) );
		self::assertSame(
			array(
				'part'  => 101,
				'kit'   => 7,
				'slot'  => 'trucks',
				'text'  => 'Add artwork to this board',
				'step'  => SlotKey::DECK,
				'alone' => true,
			),
			$button,
			'the kit chosen sells it so: kept, with its slot'
		);
	}

	public function test_where_the_kit_chosen_does_not_the_first_that_does_by_the_shops_order(): void {
		$button = ArtworkStartAnswer::button( self::button( 9 ), self::kits( array( 7, 8 ) ), static fn( array $kits ): array => array_reverse( $kits ) );
		self::assertSame( 8, $button['kit'] ?? null, 'the first by the order given' );
		self::assertSame( SlotKey::DECK, $button['slot'] ?? null, 'opened on its deck slot' );
		self::assertSame( true, $button['alone'] ?? null );
	}

	public function test_a_deck_no_kit_sells_only_with_artwork_and_no_button_are_left_as_they_are(): void {
		self::assertSame( self::button( 7 ), ArtworkStartAnswer::button( self::button( 7 ), self::kits( array() ), self::unordered( ... ) ) );
		self::assertFalse( ArtworkStartAnswer::button( false, static fn(): array => array( 7 ), self::unordered( ... ) ), 'no button: none, whatever the kits' );
	}

	/**
	 * A start button, as `StartButton` makes it.
	 *
	 * @param int $kit The kit chosen.
	 * @return array<string, mixed>
	 */
	private static function button( int $kit ): array {
		return array(
			'part' => 101,
			'kit'  => $kit,
			'slot' => 'trucks',
			'text' => 'Build a complete with this deck',
		);
	}

	/**
	 * The kits that sell part 101 only with artwork; any other part, none.
	 *
	 * @param list<int> $kits The kits.
	 * @return \Closure(int): list<int>
	 */
	private static function kits( array $kits ): \Closure {
		return static fn( int $part ): array => 101 === $part ? $kits : array();
	}

	/**
	 * Kits in the order they came.
	 *
	 * @param list<int> $kits The kits.
	 * @return list<int>
	 */
	private static function unordered( array $kits ): array {
		return $kits;
	}

	// The 1.14.0 whole read's FRT-107: the hook compares the enum's cases, not the answer's string constants.
	public function test_the_hook_compares_the_forms_cases(): void {
		$code = SourceCode::code( 'src/Front/ArtworkStart.php' );
		self::assertStringContainsString( 'DeckPageForm::of(', $code );
		self::assertDoesNotMatchRegularExpression( '/ArtworkStartAnswer::(form\(|KEPT|SIMPLE|VARIABLE)/', $code );
	}
}
