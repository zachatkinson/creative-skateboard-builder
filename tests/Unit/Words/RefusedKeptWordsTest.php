<?php
/**
 * How long the shop keeps a refused graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\RefusedKeptWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #409 (D-4096): the staff box's sentence, with the shop's days counted.
 */
#[CoversClass( RefusedKeptWords::class )]
final class RefusedKeptWordsTest extends TestCase {

	public function test_it_says_the_days_and_the_date(): void {
		self::assertSame( 'The shop keeps a refused graphic 7 days after its refusal, until December 30, 2026, then deletes it.', RefusedKeptWords::of( 7, 'December 30, 2026' ) );
		self::assertSame( 'The shop keeps a refused graphic 1 day after its refusal, until December 24, 2026, then deletes it.', RefusedKeptWords::of( 1, 'December 24, 2026' ) );
	}
}
