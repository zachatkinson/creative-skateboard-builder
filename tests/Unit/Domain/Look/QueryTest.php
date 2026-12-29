<?php
/**
 * Query.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Look;

use CreativeBranding\SkateboardBuilder\Domain\Look\Query;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * A step's search (SPEC-CONFIGURATOR, Search; D-248). Text comes folded, as the adapter folds it.
 */
final class QueryTest extends TestCase {

	public function test_words_are_runs_of_letters_and_digits(): void {
		self::assertSame( array( 'rascals', '8', '25', 'creme', 'brulee' ), Query::words( 'rascals - 8.25″, creme/brulee' ) );
		self::assertSame( array( 'été', '99a' ), Query::words( ' été  99a ' ), 'letters beyond ASCII are letters' );
		self::assertSame( array(), Query::words( ' -, ' ) );
		self::assertSame( array(), Query::words( "rascals \xff" ), 'text that is not UTF-8 has no words' );
	}

	public function test_every_word_of_the_query_must_start_a_word_of_the_look(): void {
		$look = array( 'rascals', 'retna cruiser deck', 'mint', '8.25″' );
		self::assertTrue( Query::matches( 'retna', $look ) );
		self::assertTrue( Query::matches( 'ret mi', $look ), 'the start of a word is enough' );
		self::assertTrue( Query::matches( 'mint rascals', $look ), 'in any order, across brand, name and look' );
		self::assertTrue( Query::matches( '8', $look ), 'the size is a word' );
		self::assertFalse( Query::matches( 'etna', $look ), 'a word must start, not sit inside' );
		self::assertFalse( Query::matches( 'retna blue', $look ), 'every word, not any' );
		self::assertFalse( Query::matches( 'retnа', $look ), 'no typos: the last letter is Cyrillic' );
	}

	public function test_a_query_with_no_words_matches_nothing(): void {
		self::assertFalse( Query::matches( ' - ', array( 'rascals' ) ) );
		self::assertFalse( Query::matches( 'rascals', array() ) );
	}

	public function test_creative_searchs_parents_keep_the_looks_whose_own_words_match(): void {
		$looks = array(
			10 => array(
				'10:1:0' => array( 'mint' ),
				'10:2:0' => array( 'black' ),
				'10:3:0' => array( 'mint', 'green' ),
			),
			20 => array(
				'20:4:0' => array( 'red' ),
				'20:5:0' => array( 'blue' ),
			),
		);
		self::assertSame( array( '20:4:0', '20:5:0', '10:1:0', '10:3:0' ), Query::narrow( array( 20, 10 ), $looks, 'cruiser mint', null ), 'Creative Search\'s order; the name matched the second, so all its looks' );
		self::assertSame( array( '10:2:0' ), Query::narrow( array( 10 ), $looks, 'blak', 'black' ), 'the corrected query counts' );
		self::assertSame( array( '10:3:0' ), Query::narrow( array( 10 ), $looks, 'gre', null ), 'the start of a word' );
		self::assertSame( array( '10:1:0', '10:3:0' ), Query::narrow( array( 10 ), $looks, 'mint green', null ), 'a look two words match is kept once' );
		self::assertSame( array( '10:1:0', '10:2:0', '10:3:0' ), Query::narrow( array( 10 ), $looks, 'een', null ), 'inside a word is no match, so all of them' );
		self::assertSame( array( '20:4:0', '20:5:0' ), Query::narrow( array( 30, 20 ), $looks, 'retna', null ), 'a parent the step lacks adds nothing' );
		self::assertSame( array(), Query::narrow( array(), $looks, 'mint', null ) );
	}

	/**
	 * Text a shopper may send, as bytes: letters and digits of several scripts, marks, spaces and stray bytes.
	 *
	 * @param Randomizer $random The walk's randomness.
	 */
	private static function text( Randomizer $random ): string {
		$pieces = array( 'a', 'Z', '7', ' ', '-', '.', '″', 'é', 'ß', 'ж', '٣', '漢', "\u{1D7D0}", "\t", "\n", "\xff", "\xc3", '/', '_' );
		$text   = '';
		for ( $at = $random->getInt( 0, 24 ); $at > 0; --$at ) {
			$text .= 0 === $random->getInt( 0, 9 ) ? $random->getBytes( 1 ) : $pieces[ $random->getInt( 0, count( $pieces ) - 1 ) ];
		}
		return $text;
	}

	/**
	 * The shopper's search text over any bytes (the 1.14.0 audit's TDOM-F2): a seeded walk (Mt19937, seed 71). words()
	 * never throws and gives runs of letters and digits alone; every start of a text's own word matches it; a look is
	 * kept only from the parents asked, and each parent asked keeps at least one of its looks. In the group `invariant`,
	 * which the domain's path coverage and Infection leave out (D-059); the tests above pin the cases.
	 */
	#[Group( 'invariant' )]
	public function test_any_text_reads_as_words_and_each_word_matches_by_its_start(): void {
		$random = new Randomizer( new Mt19937( 71 ) );
		for ( $run = 0; $run < 5000; ++$run ) {
			$text  = self::text( $random );
			$said  = "seed 71, run {$run}: " . bin2hex( $text );
			$words = Query::words( $text );
			foreach ( $words as $word ) {
				self::assertSame( 1, preg_match( '/\A[\p{L}\p{N}]+\z/u', $word ), $said );
				$letters = (array) preg_split( '//u', $word, -1, PREG_SPLIT_NO_EMPTY );
				$start   = implode( '', array_slice( $letters, 0, $random->getInt( 1, count( $letters ) ) ) );
				self::assertTrue( Query::matches( $start, array( $text ) ), $said . ': ' . $start );
			}
			$looks = array(
				1 => array(
					'1:1:0' => array( $text ),
					'1:2:0' => array( self::text( $random ) ),
				),
				2 => array( '2:3:0' => array( self::text( $random ) ) ),
			);
			$kept  = Query::narrow( array( 1, 2 ), $looks, self::text( $random ), 0 === $random->getInt( 0, 1 ) ? null : self::text( $random ) );
			self::assertSame( array(), array_diff( $kept, array( '1:1:0', '1:2:0', '2:3:0' ) ), $said );
			self::assertNotSame( array(), array_intersect( $kept, array( '1:1:0', '1:2:0' ) ), $said . ': the first parent keeps a look' );
			self::assertContains( '2:3:0', $kept, $said . ': the second its one' );
		}
	}
}
