<?php
/**
 * What the Catalogue check found, in its shared words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\CheckResultWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-3565: the screen, `wp cbuild check` and Site Health read these, each from another class, so each is called here
 * from outside, with a count grouped for the shop's language.
 */
#[CoversClass( CheckResultWords::class )]
final class CheckResultWordsTest extends TestCase {

	public function test_each_result_says_its_count_grouped(): void {
		self::assertSame(
			array(
				'The check found nothing to fix.',
				'The check found 1 thing to fix.',
				'The check found 1,200 things to fix.',
				'1 part the picture draws has no layer image. It is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.',
				'2,000 parts the picture draws have no layer image. Each is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.',
			),
			array( CheckResultWords::nothing(), CheckResultWords::found( 1 ), CheckResultWords::found( 1200 ), CheckResultWords::unlaid( 1 ), CheckResultWords::unlaid( 2000 ) )
		);
	}
}
