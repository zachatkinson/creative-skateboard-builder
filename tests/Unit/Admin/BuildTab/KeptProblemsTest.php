<?php
/**
 * The tab's readers of a refused save's problems and of the slots' questions.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\KeptProblems;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\SlotQuestions;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's ADM-6 (D-3899): `BuildTab` read the kept problems and the slots' questions beside hooking
 * and laying out the tab. Each reader is a class of its own, read as before.
 */
final class KeptProblemsTest extends TestCase {

	public function test_the_kept_problems_are_listed_by_document_and_field(): void {
		$problems = array(
			array( 'document' => 'slots', 'field' => 'a', 'error' => 'a-error', 'text' => 'Deck: choose.', 'said' => 'choose.' ),
			array( 'document' => 'slots', 'field' => 'a', 'error' => 'a-second', 'text' => 'Deck: again.' ),
			array( 'document' => 'rules', 'field' => 'b', 'error' => 'b-error', 'text' => 'Rule.' ),
			array( 'document' => 'rules', 'field' => 7, 'error' => 'x', 'text' => 'Not one.' ),
			array( 'document' => 3, 'field' => 'c', 'error' => 'x', 'text' => 'Not one.' ),
			array( 'document' => 'rules', 'field' => 'c', 'error' => null, 'text' => 'Not one.' ),
			array( 'document' => 'rules', 'field' => 'c', 'error' => 'x' ),
			'none',
		);
		self::assertSame(
			array(
				array(
					'slots' => array(
						array( 'error' => 'a-error', 'field' => 'a', 'text' => 'Deck: choose.' ),
						array( 'error' => 'a-second', 'field' => 'a', 'text' => 'Deck: again.' ),
					),
					'rules' => array( array( 'error' => 'b-error', 'field' => 'b', 'text' => 'Rule.' ) ),
				),
				array( 'a' => 'a-error', 'b' => 'b-error' ),
				array(
					array( 'field' => 'a', 'text' => 'Deck: choose.', 'said' => 'choose.' ),
					array( 'field' => 'a', 'text' => 'Deck: again.', 'said' => 'Deck: again.' ),
					array( 'field' => 'b', 'text' => 'Rule.', 'said' => 'Rule.' ),
				),
			),
			KeptProblems::of( $problems )
		);
	}

	public function test_each_slots_question_is_read_by_its_key(): void {
		self::assertSame( array( 'deck' => 'What do you ride?', '3' => 'Q' ), SlotQuestions::of( array( 'slot_questions' => array( 'deck' => 'What do you ride?', 'wheels' => 4, 3 => 'Q' ) ) ) );
		self::assertSame( array(), SlotQuestions::of( null ) );
		self::assertSame( array(), SlotQuestions::of( array( 'slot_questions' => 'no' ) ) );
	}

	public function test_the_tab_reads_neither_itself(): void {
		$tab = SourceCode::code( 'src/Admin/BuildTab.php' );
		self::assertStringContainsString( 'KeptProblems::of(', $tab );
		self::assertStringContainsString( 'SlotQuestions::of(', $tab );
		self::assertStringNotContainsString( 'function listed(', $tab );
		self::assertStringNotContainsString( 'function questions(', $tab );
	}
}
