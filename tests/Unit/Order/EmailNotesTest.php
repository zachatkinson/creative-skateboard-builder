<?php
/**
 * The builds' lead time and returns notice after an email's order table.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\EmailNotes;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 walkthrough's WALK-2 (D-1804): the customer's email printed the assembly time bare ("Two business days" on
 * a line of its own), where the review says "Assembly time: Two business days".
 */
final class EmailNotesTest extends TestCase {

	public function test_the_assembly_time_is_said_as_the_review_says_it_and_each_note_once(): void {
		$notes = array(
			array(
				'lead_time'      => 'Two business days',
				'returns_notice' => 'An assembled board comes back as a whole.',
			),
			array( 'lead_time' => 'Two business days' ),
		);
		self::assertSame( array( 'Assembly time: Two business days', 'An assembled board comes back as a whole.' ), EmailNotes::sentences( $notes, false ) );
		self::assertSame( array( 'Assembly time: Two business days' ), EmailNotes::sentences( $notes, true ), 'the shop is not told the returns notice (D-596)' );
		self::assertSame( array(), EmailNotes::sentences( array( array( 'lead_time' => '' ) ), false ), 'an empty time says nothing' );
		self::assertSame(
			array( 'Assembly time: Two business days' ),
			EmailNotes::sentences(
				array(
					array(
						'returns_notice' => 'An assembled board comes back as a whole.',
						'lead_time'      => 'Two business days',
					),
				),
				true
			),
			'the notice left out of the shop\'s email leaves the notes after it in'
		);
	}
}
