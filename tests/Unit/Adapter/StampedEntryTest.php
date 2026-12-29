<?php
/**
 * What a part's kept entry holds while its stamp is the part's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\StampedEntry;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-38: `KeptCardLayer` restated `StampedKeep`'s test, with a `'cards'` of its own.
 */
final class StampedEntryTest extends TestCase {

	public function test_an_entry_holds_its_kind_while_its_stamp_is_the_parts(): void {
		$entry = array(
			'stamp' => 's1',
			'cards' => array( 'ctx' => array( 'layer' => 4 ) ),
		);
		self::assertSame( array( 'ctx' => array( 'layer' => 4 ) ), StampedEntry::held( $entry, 's1', 'card' ) );
		self::assertSame( array(), StampedEntry::held( $entry, 's2', 'card' ), 'another stamp' );
		self::assertSame( array(), StampedEntry::held( $entry, 's1', 'look' ), 'no looks kept' );
		self::assertSame( array(), StampedEntry::held( 'gone', 's1', 'card' ) );
		self::assertSame( array(), StampedEntry::held( array( 'stamp' => 's1', 'cards' => 'x' ), 's1', 'card' ) );
	}

	public function test_the_card_layer_asks_it(): void {
		self::assertStringNotContainsString( "'cards'", SourceCode::code( 'src/Adapter/KeptCardLayer.php' ) );
	}
}
