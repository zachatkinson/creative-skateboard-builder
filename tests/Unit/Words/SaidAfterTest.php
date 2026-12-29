<?php
/**
 * A note's sentence, then what WooCommerce said.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\SaidAfter;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-75: the refund's two notes each wrote the rule that no empty "It said:" is left.
 */
final class SaidAfterTest extends TestCase {

	public function test_what_was_said_follows_and_nothing_said_leaves_the_sentence(): void {
		self::assertSame( 'It failed. It said: Card declined', SaidAfter::of( 'It failed.', 'Card declined' ) );
		self::assertSame( 'It failed.', SaidAfter::of( 'It failed.', '' ) );
	}

	public function test_no_other_words_write_it_said(): void {
		// ReviewWords::notRefunded() is 1.10.0's whole note, kept for the call that still passes it (D-3871).
		self::assertSame( array( 'Words/ReviewWords.php', 'Words/SaidAfter.php' ), SourceCode::holding( 'It said: %s' ) );
	}
}
