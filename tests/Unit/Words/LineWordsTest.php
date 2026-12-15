<?php
/**
 * LineWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\LineWords;
use CreativeBranding\SkateboardBuilder\Words\NameWords;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-76 and C-90 (D-1225): a build's lines are worded in one place, the same in the carts and on
 * the order.
 */
final class LineWordsTest extends TestCase {

	public function test_a_part_is_named_with_its_slot(): void {
		self::assertSame( 'Deck: <a href="#">Katie</a>', LineWords::named( 'Deck', '<a href="#">Katie</a>' ) );
	}

	public function test_assembly_is_said_bare_and_after_its_name_with_the_fee_as_given(): void {
		$fee = '<span class="amount">$15.00</span>';
		self::assertSame(
			array( '', 'not added', 'free', $fee ),
			array_map( static fn( string $said ): string => LineWords::assembly( $said, $fee ), array( 'unsaid', 'none', 'free', 'fee' ) )
		);
		self::assertSame(
			array( '', 'Assembly: not added', 'Assembly: free', 'Assembly: ' . $fee ),
			array_map( static fn( string $said ): string => LineWords::assemblyLine( $said, $fee ), array( 'unsaid', 'none', 'free', 'fee' ) )
		);
	}

	public function test_the_builders_assembly_line_is_the_same_words_as_text_with_the_fee_as_given(): void {
		$fee = '$15.00 & up';
		self::assertSame(
			array( '', 'Assembly: not added', 'Assembly: free', 'Assembly: ' . $fee ),
			array_map( static fn( string $said ): string => LineWords::assemblyText( $said, $fee ), array( 'unsaid', 'none', 'free', 'fee' ) ),
			'C-90: the builder\'s summary says it as text, not HTML, so the fee is left as written'
		);
	}

	public function test_a_builds_parts_are_joined_by_their_slots_once_for_every_sentence_that_says_them(): void {
		self::assertSame( '', NameWords::parts( array() ) );
		self::assertSame(
			'Deck: Philly\'s, Rascals; Trucks: Stage 11, raw',
			NameWords::parts( array( array( 'Deck', 'Philly\'s, Rascals' ), array( 'Trucks', 'Stage 11, raw' ) ) ),
			'COH-3: the builder\'s description and the workshop\'s join the parts in one place'
		);
	}

	public function test_a_part_and_its_slot_are_worded_in_one_place(): void {
		$found = array();
		// Every file at any depth, read by SourceCode (the 1.11.0 release audit's ALL-K5-3), where a glob read four
		// folders deep.
		foreach ( array_merge( SourceCode::files(), SourceCode::files( 'templates' ) ) as $file ) {
			$count = substr_count( SourceCode::code( $file ), "__( '%1\$s: %2\$s'" );
			if ( $count > 0 ) {
				$found[ $file ] = $count;
			}
		}
		self::assertSame( array( 'src/Words/LineWords.php' => 1 ), $found, 'COH-3: a slot and its part are said by LineWords::named() alone' );
	}
}
