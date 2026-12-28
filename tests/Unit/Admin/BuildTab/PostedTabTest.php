<?php
/**
 * The Build tab as it was posted, read and cleaned, and the refusal a save kept for the next page.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\KeptRefusal;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\PostedTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Save;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140). The nonce and the capability before either is read are Save's, proven by
 * BuildTabSaveReadTest in wp-env.
 */
#[CoversClass( PostedTab::class )]
#[CoversClass( KeptRefusal::class )]
final class PostedTabTest extends TestCase {

	protected function tearDown(): void {
		unset( $_POST[ BuildTab::FIELD ], $GLOBALS['cbuild_test_transients'] );
	}

	public function test_no_tab_posted_is_none_read(): void {
		self::assertNull( PostedTab::read() );
		$_POST[ BuildTab::FIELD ] = 'not the tab';
		self::assertNull( PostedTab::read() );
	}

	public function test_each_value_is_unslashed_and_cleaned_a_help_and_a_returns_notice_keeping_their_lines(): void {
		$_POST[ BuildTab::FIELD ] = array(
			'name'           => "  Street\\'s \n kit ",
			'help'           => "Line one\nLine <b>two</b>",
			'returns_notice' => "Kept\nfor 30 days",
			'fee'            => 15,
			'lead_time'      => "two\nweeks",
			'rows'           => array(
				'help' => "x\ny",
				'note' => "p\nq",
				7      => array( 'returns_notice' => "a\nb" ),
			),
		);
		self::assertSame(
			array(
				'name'           => "Street's kit",
				'help'           => "Line one\nLine two",
				'returns_notice' => "Kept\nfor 30 days",
				'fee'            => '',
				// An assembly field described as one line loses its lines (the 1.14.0 audit's ADM-211).
				'lead_time'      => 'two weeks',
				'rows'           => array(
					'help' => "x\ny",
					'note' => 'p q',
					7      => array( 'returns_notice' => "a\nb" ),
				),
			),
			PostedTab::read()
		);
	}

	public function test_a_kept_refusal_is_taken_once_with_its_fields_and_its_problems(): void {
		$key                                       = Save::transient( 12 );
		$GLOBALS['cbuild_test_transients'][ $key ] = array(
			'refused'  => array( 'fee' => 'Too much.' ),
			'problems' => array( array( 'code' => 'x' ) ),
		);
		self::assertSame( array( array( 'fee' => 'Too much.' ), array( array( 'code' => 'x' ) ) ), KeptRefusal::take( 12 ) );
		self::assertArrayNotHasKey( $key, $GLOBALS['cbuild_test_transients'], 'taken, so the next page shows none' );
		self::assertSame( array( array(), array() ), KeptRefusal::take( 12 ), 'none kept' );
		$GLOBALS['cbuild_test_transients'][ $key ] = array(
			'refused'  => 'not a list',
			'problems' => 'nor this',
		);
		self::assertSame( array( array(), array() ), KeptRefusal::take( 12 ), 'what is not a list is none' );
		$GLOBALS['cbuild_test_transients'][ $key ] = 'not a refusal';
		self::assertSame( array( array(), array() ), KeptRefusal::take( 12 ) );
	}
}
