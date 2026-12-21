<?php
/**
 * One rule judges a graphic's add, whichever answer asks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\KitPicks;
use CreativeBranding\SkateboardBuilder\Cart\SentConfirmations;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's SRV-1 (D-3872): the confirmations taken off a form from another site, the checkout's
 * verdict on them, and the build's picks read from the Store API's line or the form were each written in two of
 * `GraphicCartAnswer`, `DeckAloneAnswer` and `ArtRequiredAnswer`. A deck added alone is judged by the complete's own
 * rule (D-3810), so the rule has one home, and the three answers ask it.
 */
#[CoversClass( SentConfirmations::class )]
#[CoversClass( KitPicks::class )]
final class SentConfirmationsTest extends TestCase {

	protected function tearDown(): void {
		$_POST = array();
	}

	public function test_a_form_from_another_site_is_read_with_no_confirmation_and_the_rest_kept(): void {
		$sent = array(
			GraphicLineKeys::PROOF  => '1',
			GraphicLineKeys::RIGHTS => '1',
			GraphicSoftKey::SOFT    => '1',
			'alone'                 => '9',
			'picks'                 => array( 'deck' => '103' ),
		);
		self::assertSame( array( 'alone' => '9', 'picks' => array( 'deck' => '103' ) ), SentConfirmations::unticked( $sent ) );
		self::assertSame( array(), SentConfirmations::unticked( 'no add' ) );
	}

	public function test_the_picks_are_the_lines_build_where_it_is_this_kits_else_the_forms(): void {
		$line  = array( Options::CART_BUILD => ( new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false ) )->toArray() );
		$_POST = array( 'cbuild' => array( 'picks' => array( 'deck' => '12' ) ) );
		self::assertSame( array( 'deck' => 103 ), KitPicks::of( 900, $line ) );
		self::assertSame( array( 'deck' => '12' ), KitPicks::of( 901, $line ), 'another kit\'s build: the form\'s' );
		self::assertSame( array( 'deck' => '12' ), KitPicks::of( 900, array() ), 'no build on the line: the form\'s' );
	}

	public function test_the_answers_judge_by_the_one_rule_and_write_none_of_it(): void {
		foreach ( array( 'GraphicCartAnswer', 'DeckAloneAnswer', 'ArtRequiredAnswer' ) as $answer ) {
			$code = SourceCode::code( 'src/Cart/' . $answer . '.php' );
			self::assertStringNotContainsString( '->refusal(', $code, $answer . ' asks the checkout itself' );
			self::assertStringNotContainsString( 'unset(', $code, $answer . ' unticks the add itself' );
			self::assertStringNotContainsString( '$built->picks : PostedBuild::picks()', $code, $answer . ' reads the picks itself' );
		}
		foreach ( array( 'GraphicCartAnswer', 'DeckAloneAnswer' ) as $answer ) {
			self::assertStringContainsString( 'SentConfirmations', SourceCode::code( 'src/Cart/' . $answer . '.php' ) );
		}
		foreach ( array( 'GraphicCartAnswer', 'ArtRequiredAnswer' ) as $answer ) {
			self::assertStringContainsString( 'KitPicks::of(', SourceCode::code( 'src/Cart/' . $answer . '.php' ) );
		}
	}
}
