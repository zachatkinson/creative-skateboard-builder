<?php
/**
 * NoteCount: the notes a run found, less the parts kept out on purpose.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Admin\Check\NoteCount;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 rotation read's ROT-A-202: the notice counted a part kept out as a note that keeps no part out.
 * CheckFindingsTest draws the notice in wp-env.
 */
final class NoteCountTest extends TestCase {

	public function test_the_parts_kept_out_listed_and_past_the_list_are_no_notes(): void {
		$lists = array(
			Findings::OUT => array(
				'rows' => array( 'one', 'two' ),
				'more' => 3,
			),
		);
		self::assertSame( 1, NoteCount::of( 6, $lists ) );
		self::assertSame( 6, NoteCount::of( 6, array() ), 'no list of parts kept out' );
	}
}
