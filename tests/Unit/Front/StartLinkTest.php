<?php
/**
 * The addresses the start button opens, apart from its hook.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\AloneMode;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StartLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 rotation read's ROT-F-202 and whole read's FRT-210: the `wp` callback built the button's address, its
 * step, each variation's and deck-alone mode, and StartChoice wrote the address again. It covers the addresses; where
 * the button prints is the integration suite's.
 */
#[CoversClass( StartLink::class )]
final class StartLinkTest extends TestCase {

	private const string BASE = 'https://shop.test/build/';

	/**
	 * A kit offering decks 102 and 103 in stock, and the button a filter chose on it.
	 *
	 * @param string $step  The step named, or empty.
	 * @param bool   $alone Whether deck-alone mode is asked.
	 * @return array{0: InMemoryKits, 1: array{kit: int, read: Kit, slot: \CreativeBranding\SkateboardBuilder\Domain\Kit\Slot, part: int, text: string, hook: string, priority: int, step: string, alone: bool}}
	 */
	private static function chosen( string $step = '', bool $alone = false ): array {
		$kits = new InMemoryKits();
		$kits->add(
			9,
			Shop::kit(),
			array(
				SlotKey::DECK => array(
					Shop::priced( Builds::deck( '8.25', 102 ), 6500 ),
					Shop::priced( Builds::deck( '8.5', 103 ), 7000 ),
				),
			)
		);
		$read = $kits->kits[9]['kit'];
		return array(
			$kits,
			array(
				'kit'      => 9,
				'read'     => $read,
				'slot'     => $read->slots->all()[0],
				'part'     => 102,
				'text'     => 'Build',
				'hook'     => 'woocommerce_after_add_to_cart_form',
				'priority' => 10,
				'step'     => $step,
				'alone'    => $alone,
			),
		);
	}

	public function test_the_button_opens_its_part_picked_on_the_step_named_or_the_one_after(): void {
		[ $kits, $chosen ] = self::chosen();
		$slots             = $chosen['read']->slots;
		self::assertSame(
			array(
				'url'    => ( new BuildLink() )->pick( SlotKey::DECK, 102 )->address( self::BASE, $slots ),
				'starts' => array(),
			),
			StartLink::placed( $chosen, $kits, null, self::BASE ),
			'a product that is not variable has no variations\' addresses'
		);
		[ $kits, $chosen ] = self::chosen( SlotKey::DECK );
		self::assertSame( ( new BuildLink() )->pick( SlotKey::DECK, 102 )->at( SlotKey::DECK )->address( self::BASE, $slots ), StartLink::placed( $chosen, $kits, null, self::BASE )['url'] );
		self::assertSame( StartLink::of( SlotKey::DECK, 102, SlotKey::DECK, self::BASE, $slots ), StartLink::placed( $chosen, $kits, null, self::BASE )['url'] );
	}

	public function test_a_variable_decks_variations_each_have_an_address_and_deck_alone_mode_marks_every_one(): void {
		[ $kits, $chosen ] = self::chosen( SlotKey::DECK, true );
		$slots             = $chosen['read']->slots;
		$placed            = StartLink::placed( $chosen, $kits, array( 103, 101 ), self::BASE );
		self::assertSame( AloneMode::onto( ( new BuildLink() )->at( SlotKey::DECK )->address( self::BASE, $slots ) ), $placed['url'], 'with no width chosen, no deck picked (#430)' );
		self::assertSame( array( 103 => AloneMode::onto( StartLink::of( SlotKey::DECK, 103, SlotKey::DECK, self::BASE, $slots ) ) ), $placed['starts'], 'each variation the slot offers, marked too' );
		self::assertStringContainsString( AloneMode::KEY, $placed['url'] );
		[ $kits, $chosen ] = self::chosen( SlotKey::DECK );
		$placed            = StartLink::placed( $chosen, $kits, array( 103 ), self::BASE );
		self::assertStringNotContainsString( AloneMode::KEY, $placed['url'] . ' ' . implode( ' ', $placed['starts'] ), 'not asked: none marked' );
	}

	// #430 (D-4235): in deck-alone mode on a variable deck's page, the button's own link, kept while no width is chosen,
	// picked the first variation, so the builder opened on a width the shopper never chose. It picks none, on the step
	// named, or on the builder's first where none is; a simple deck's, and a page not in the mode, keep the pick.
	public function test_deck_alone_mode_on_a_variable_decks_page_picks_no_deck_until_a_width_is_chosen(): void {
		[ $kits, $chosen ] = self::chosen( SlotKey::DECK, true );
		$slots             = $chosen['read']->slots;
		$own               = StartLink::placed( $chosen, $kits, array( 103 ), self::BASE )['url'];
		self::assertSame( AloneMode::onto( ( new BuildLink() )->at( SlotKey::DECK )->address( self::BASE, $slots ) ), $own );
		self::assertStringNotContainsString( 'deck%5D=', $own );
		self::assertSame( AloneMode::onto( StartLink::of( SlotKey::DECK, 102, SlotKey::DECK, self::BASE, $slots ) ), StartLink::placed( $chosen, $kits, null, self::BASE )['url'], 'a simple deck keeps its pick' );
		[ $kits, $chosen ] = self::chosen( '', true );
		self::assertSame( AloneMode::onto( ( new BuildLink() )->address( self::BASE, $slots ) ), StartLink::placed( $chosen, $kits, array( 103 ), self::BASE )['url'], 'no step named: the builder\'s first' );
		[ $kits, $chosen ] = self::chosen( SlotKey::DECK );
		self::assertSame( StartLink::of( SlotKey::DECK, 102, SlotKey::DECK, self::BASE, $slots ), StartLink::placed( $chosen, $kits, array( 103 ), self::BASE )['url'], 'not in the mode: the pick kept, beside Add to cart' );
	}

	public function test_the_hook_builds_no_address_and_no_link_is_written_twice(): void {
		$hook = SourceCode::code( 'src/Front/StartButton.php' );
		self::assertStringNotContainsString( 'new BuildLink', $hook );
		self::assertStringNotContainsString( 'AloneMode::onto', $hook );
		self::assertSame( array( 'Front/StartLink.php' ), array_values( array_filter( SourceCode::matching( '/\$link->at\(\s*\$step\s*\)/' ), static fn( string $file ): bool => str_starts_with( $file, 'Front/Start' ) ) ) );
	}
}
