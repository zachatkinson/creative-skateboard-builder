<?php
/**
 * Whether a name may key a slot.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKeyName;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's DOM-29 and FRT-105: a kit's slots and a build link each checked a slot's name themselves,
 * the link twice.
 */
final class SlotKeyNameTest extends TestCase {

	public function test_a_key_that_is_no_kept_word_may_key_a_slot(): void {
		foreach ( array( 'deck', 'trucks', 'risers2', 'a', 'grip_tape' ) as $name ) {
			self::assertTrue( SlotKeyName::is( $name ), $name );
		}
		foreach ( array_keys( Slots::KEPT ) as $kept ) {
			self::assertFalse( SlotKeyName::is( $kept ), $kept . ' is the link\'s own' );
		}
		foreach ( array( '', 'Deck', '2deck', 'deck-tape', str_repeat( 'a', 33 ), 12, null, array( 'deck' ) ) as $other ) {
			self::assertFalse( SlotKeyName::is( $other ), var_export( $other, true ) );
		}
	}

	public function test_the_kept_words_are_read_here_alone(): void {
		self::assertSame( array( 'Domain/Kit/SlotKeyName.php', 'Install/Migrations/ReservedSlotKeys.php' ), SourceCode::holding( 'Slots::KEPT[' ) );
	}
}
