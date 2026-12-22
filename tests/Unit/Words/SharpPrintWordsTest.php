<?php
/**
 * The least size for a sharp print, in words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\SharpPrintWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #378 (D-3824): the editor names the least size for a sharp print before the upload; the sentence is said in a words
 * class, the view words none (the M23 audit's F3, D-4012).
 */
#[CoversClass( SharpPrintWords::class )]
final class SharpPrintWordsTest extends TestCase {

	public function test_the_sentence_names_the_size(): void {
		self::assertSame( 'For a sharp print that fills this deck, use an image of at least 1,650 by 6,400 pixels.', SharpPrintWords::least( 1650, 6400 ) );
	}
}
