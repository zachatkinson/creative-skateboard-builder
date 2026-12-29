<?php
/**
 * What Site Health says of a data update that keeps failing.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\StuckWords;
use PHPUnit\Framework\TestCase;

/**
 * ROT-A-501 (D-4182): the note, the last failure's message where the update gave one, then where the log is.
 */
final class StuckWordsTest extends TestCase {

	private const string THEN = 'An update to the builder\'s data is tried again each hour until it finishes. Until then, the builder may show what it held before.';

	private const string LOGS = 'WooCommerce > Status > Logs names each failure by its step and its kind of error, under creative-skateboard-builder.';

	public function test_with_no_message_the_note_then_where_the_log_is(): void {
		self::assertSame( self::THEN . ' ' . self::LOGS, StuckWords::said( '' ) );
	}

	public function test_with_a_message_the_note_the_message_then_where_the_log_is(): void {
		self::assertSame( self::THEN . ' The last failure said: The index is locked. ' . self::LOGS, StuckWords::said( 'The index is locked.' ) );
	}
}
