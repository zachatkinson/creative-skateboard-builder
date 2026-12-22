<?php
/**
 * What Support\Queried reads.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\FieldValue;
use CreativeBranding\SkateboardBuilder\Support\Queried;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-3621: a field the address carries as text is unslashed and cleaned as text, a key or a whole number; one it does
 * not carry, or carries as a list, is empty or 0.
 */
#[CoversClass( Queried::class )]
#[CoversClass( FieldValue::class )]
final class QueriedReadTest extends TestCase {

	protected function tearDown(): void {
		$_GET = array();
	}

	/**
	 * @return iterable<string, array{array<string, mixed>, string, string, int}>
	 */
	public static function sent(): iterable {
		yield 'text, slashed and spaced' => array( array( 'name' => "  O\\'Brien's <b>Deck</b>  " ), "O'Brien's Deck", 'obriensbdeckb', 0 );
		yield 'a number' => array( array( 'name' => '42' ), '42', '42', 42 );
		yield 'a number below 0' => array( array( 'name' => '-7' ), '-7', '-7', 7 );
		yield 'not sent' => array( array( 'other' => 'x' ), '', '', 0 );
		yield 'a list' => array( array( 'name' => array( '3' ) ), '', '', 0 );
		yield 'empty' => array( array( 'name' => '' ), '', '', 0 );
	}

	/**
	 * @param array<string, mixed> $get    What the address carried.
	 * @param string               $text   Read as text.
	 * @param string               $key    Read as a key.
	 * @param int                  $number Read as a number.
	 */
	#[DataProvider( 'sent' )]
	public function test_a_field_is_read_as_text_a_key_or_a_number( array $get, string $text, string $key, int $number ): void {
		$_GET = $get;
		self::assertSame( $text, Queried::text( 'name' ), 'text' );
		self::assertSame( $key, Queried::key( 'name' ), 'key' );
		self::assertSame( $number, Queried::number( 'name' ), 'number' );
	}
}
