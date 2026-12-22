<?php
/**
 * What Support\PostedField reads.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\FieldValue;
use CreativeBranding\SkateboardBuilder\Support\PostedField;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-3980: a field the form posted as text is unslashed and cleaned as a key or a whole number; one it did not post, or
 * posted as a list, is empty or 0.
 */
#[CoversClass( PostedField::class )]
#[CoversClass( FieldValue::class )]
final class PostedFieldReadTest extends TestCase {

	protected function tearDown(): void {
		$_POST = array();
	}

	/**
	 * @return iterable<string, array{array<string, mixed>, string, int}>
	 */
	public static function sent(): iterable {
		yield 'text, slashed and spaced' => array( array( 'name' => "  O\\'Brien's <b>Deck</b>  " ), 'obriensbdeckb', 0 );
		yield 'a number' => array( array( 'name' => '42' ), '42', 42 );
		yield 'a number below 0' => array( array( 'name' => '-7' ), '-7', 7 );
		yield 'a slashed number' => array( array( 'name' => '4\\2' ), '42', 42 );
		yield 'not sent' => array( array( 'other' => 'x' ), '', 0 );
		yield 'a list' => array( array( 'name' => array( '3' ) ), '', 0 );
		yield 'empty' => array( array( 'name' => '' ), '', 0 );
	}

	/**
	 * @param array<string, mixed> $post   What the form posted.
	 * @param string               $key    Read as a key.
	 * @param int                  $number Read as a number.
	 */
	#[DataProvider( 'sent' )]
	public function test_a_field_is_read_as_a_key_or_a_number( array $post, string $key, int $number ): void {
		$_POST = $post;
		self::assertSame( $key, PostedField::of( 'name' )->key(), 'key' );
		self::assertSame( $number, PostedField::of( 'name' )->number(), 'number' );
	}
}
