<?php
/**
 * The Catalogue check's one notice of a run.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\RunNotice;
use CreativeBranding\SkateboardBuilder\Admin\Check\RunResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F7-5: the template drew the notice's kind and words itself, beside CheckResultWords' half of
 * the rule. One notice (D-1063): the result, when it ran, and the stale run's sentence.
 */
#[CoversClass( RunNotice::class )]
final class RunNoticeTest extends TestCase {

	private const string WHEN = 'It ran on 1 December.';

	private const string STALE = 'The catalogue has changed since this run, so some of what it found may be fixed, or new. Run the check again to see it as it is now.';

	public function test_nothing_found_is_a_success_with_when_it_ran(): void {
		self::assertSame(
			array(
				'kind'  => 'success',
				'lines' => array( 'The check found nothing to fix.', self::WHEN ),
			),
			RunNotice::of( RunResult::NOTHING, 0, 0, self::WHEN, false )
		);
	}

	public function test_notes_alone_are_a_success_that_keeps_no_part_out(): void {
		self::assertSame(
			array(
				'kind'  => 'success',
				'lines' => array( 'Nothing the check found keeps a part out of the builder.' ),
			),
			RunNotice::of( RunResult::NOTES, 0, 3, '', false )
		);
	}

	public function test_fixes_are_a_warning_with_the_notes_beside_them_and_the_stale_run_said(): void {
		self::assertSame(
			array(
				'kind'  => 'warning',
				'lines' => array( 'The check found 2 things to fix.', self::WHEN, self::STALE ),
			),
			RunNotice::of( RunResult::FIXES, 2, 0, self::WHEN, true )
		);
		self::assertSame( array( 'The check found 2 things to fix.', self::STALE ), RunNotice::of( RunResult::FIXES, 2, 0, '', true )['lines'], 'a list, no gap where no time is said' );
		self::assertSame( 'The check found 1 thing to fix. It also found 1 note that keeps no part out, such as a part with no layer image.', RunNotice::of( RunResult::FIXES, 1, 1, '', false )['lines'][0] );
		self::assertSame( 'The check found 1 thing to fix. It also found 1,200 notes that keep no part out, such as parts with no layer image.', RunNotice::of( RunResult::FIXES, 1, 1200, '', false )['lines'][0] );
	}
}
