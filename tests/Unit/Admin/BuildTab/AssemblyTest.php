<?php
/**
 * The Assembly card's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Assembly;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyFields;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S11-5 and S11-20: the note under Who chooses assembly named "Always" and "Never" alone, so read
 * by itself its second sentence said Never assembled leaves assembly out of every build in words that read as the
 * opposite; and the owner's "Lead time" is what the shopper reads after "Assembly time:".
 */
final class AssemblyTest extends TestCase {

	public function test_the_note_names_each_choice_it_speaks_of_by_its_label(): void {
		$note = AssemblyFields::note();
		self::assertStringContainsString( 'Always assembled adds the fee to every build.', $note );
		self::assertStringContainsString( 'Never assembled leaves out assembly, its fee, the assembly time and the returns notice.', $note );
	}

	public function test_the_time_the_shopper_reads_is_labelled_as_the_shopper_reads_it(): void {
		self::assertSame( 'Assembly time', AssemblyFields::timeLabel() );
	}
}
