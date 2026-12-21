<?php
/**
 * How much of a typed budget Help me choose reads, and lets a shopper type.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BudgetTyped;
use CreativeBranding\SkateboardBuilder\Front\GuideAnswers;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F7-3: the budget field's `maxlength` and the most `GuideAnswers` reads are one number,
 * `BudgetTyped::MOST`, so they cannot drift; no template writes a length of its own.
 */
final class BudgetTypedTest extends TestCase {

	public function test_no_template_writes_a_length_of_its_own(): void {
		$root  = dirname( __DIR__, 3 );
		$found = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/templates', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 1 === preg_match( '/maxlength="\d/', (string) file_get_contents( (string) $file ) ) ) {
				$found[] = substr( (string) $file, strlen( $root ) + 1 );
			}
		}
		self::assertSame( array(), $found );
		self::assertStringContainsString( 'maxlength="<?php echo esc_attr( (string) \CreativeBranding\SkateboardBuilder\Front\BudgetTyped::MOST ); ?>"', (string) file_get_contents( $root . '/templates/builder/guide.php' ) );
	}

	public function test_the_guide_reads_a_budget_up_to_the_length_and_none_past_it(): void {
		$at   = str_pad( '150', BudgetTyped::MOST, ' ', STR_PAD_LEFT );
		$past = ' ' . $at;
		self::assertSame( 150, GuideAnswers::read( array( 'budget' => $at ) )->budget );
		self::assertNull( GuideAnswers::read( array( 'budget' => $past ) )->budget );
		self::assertTrue( GuideAnswers::read( array( 'budget' => $past ) )->budgetLeftOut );
	}
}
