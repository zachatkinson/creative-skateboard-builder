<?php
/**
 * What Support\Posted::text() reads.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\Posted;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-3571: a field sent as text is unslashed and cleaned; one not sent, or sent as a list, is empty.
 */
#[CoversClass( Posted::class )]
final class PostedReadTest extends TestCase {

	protected function tearDown(): void {
		$_POST = array();
	}

	/**
	 * @return iterable<string, array{array<string, mixed>, string}>
	 */
	public static function sent(): iterable {
		yield 'text, slashed and spaced' => array( array( 'name' => "  O\\'Brien's <b>deck</b>  " ), "O'Brien's deck" );
		yield 'not sent' => array( array( 'other' => 'x' ), '' );
		yield 'a list' => array( array( 'name' => array( 'x' ) ), '' );
		yield 'empty' => array( array( 'name' => '' ), '' );
	}

	/**
	 * @param array<string, mixed> $post What the form sent.
	 * @param string               $read What is read.
	 */
	#[DataProvider( 'sent' )]
	public function test_a_field_is_read_as_text_or_empty( array $post, string $read ): void {
		$_POST = $post;
		self::assertSame( $read, Posted::text( 'name' ) );
	}
}
