<?php
/**
 * The builds' lead time and returns notice after an email's order table.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\EmailNotes;
use CreativeBranding\SkateboardBuilder\Order\EmailNotesText;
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

	public function test_the_notes_are_written_as_plain_text_or_a_paragraph_each_and_none_as_nothing(): void {
		self::assertSame( "\nShips in 3 days.\n\nNo returns <b>once</b> built.\n\n", EmailNotesText::of( array( 'Ships in 3 days.', 'No returns <b>once</b> built.' ), true ) );
		self::assertSame( '<div class="cbuild-email-notes" style="margin-bottom:40px"><p>Ships in 3 days.</p><p>No returns &lt;b&gt;once&lt;/b&gt; built.</p></div>', EmailNotesText::of( array( 'Ships in 3 days.', 'No returns <b>once</b> built.' ), false ) );
		self::assertSame( '', EmailNotesText::of( array(), true ) );
		self::assertSame( '', EmailNotesText::of( array(), false ) );
	}
}
