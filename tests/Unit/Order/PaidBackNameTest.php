<?php
/**
 * The review's decisions are each named in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\ReviewForms;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's A-8 (D-3548): `'paid_back'`, the mark's form, button value and notice code, was written in
 * five places across the review box, its actions, its forms and its template. `ReviewForms::PAID_BACK` is its one home.
 * Its after-fixes review's N-1 (D-3620): its siblings `approve`, `refuse` and `again` were still written in four to
 * seven places each, so a renamed value would leave the handler matching a button no longer sent. Each has its own
 * constant beside `PAID_BACK`, which the actions, the notice, the view and the template read.
 */
final class PaidBackNameTest extends TestCase {

	/**
	 * Each decision, and the folders where its name may be written as a word in quotes or after an ID's hyphen. `again`
	 * also names the shopper's order again and the index's second run, so it is held where the review lives.
	 *
	 * @return iterable<string, array{string, list<string>}>
	 */
	public static function decisions(): iterable {
		yield 'approve' => array( ReviewForms::APPROVE, array( 'src', 'templates' ) );
		yield 'refuse' => array( ReviewForms::REFUSE, array( 'src', 'templates' ) );
		yield 'again' => array( ReviewForms::AGAIN, array( 'src/Order', 'templates/admin' ) );
		yield 'paid back' => array( ReviewForms::PAID_BACK, array( 'src', 'templates' ) );
	}

	/**
	 * @param string       $decision The decision's name.
	 * @param list<string> $folders  Where it may not be written but in ReviewForms.
	 */
	#[DataProvider( 'decisions' )]
	public function test_each_decisions_name_is_written_in_review_forms_alone( string $decision, array $folders ): void {
		$written = array();
		foreach ( $folders as $folder ) {
			foreach ( SourceCode::files( $folder ) as $file ) {
				if ( 1 === preg_match( '/[\'"-]' . preg_quote( $decision, '/' ) . '[\'"-]/', SourceCode::code( $file ) ) ) {
					$written[] = $file;
				}
			}
		}
		self::assertSame( array( 'src/Order/ReviewForms.php' ), $written );
	}
}
