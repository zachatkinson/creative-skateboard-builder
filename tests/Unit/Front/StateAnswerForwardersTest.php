<?php
/**
 * The state answer's words forwarders, kept for 1.6.0's callers alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use PHPUnit\Framework\TestCase;

/**
 * C-72 (D-1353): this release's code asks `OwnerWords` and `SizeWords` for words, not `StateAnswer`, whose forwarders
 * stay for a request that began on 1.6.0 (D-208).
 */
final class StateAnswerForwardersTest extends TestCase {

	public function test_no_code_asks_the_state_answer_for_words(): void {
		$root  = dirname( __DIR__, 3 ) . '/src';
		$found = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() && 1 === preg_match( '/\bStateAnswer::(sizeName|size|label|text)\(/', (string) file_get_contents( $file->getPathname() ) ) ) {
				$found[] = substr( $file->getPathname(), strlen( $root ) + 1 );
			}
		}
		sort( $found );
		self::assertSame( array(), $found );
	}

	public function test_a_caller_from_1_6_0_still_reads_a_slots_label_as_a_translation_plugin_says_it(): void {
		$GLOBALS['cbuild_test_filters']['cbuild_slot_label'] = static fn( string $label, string $slot, int $kit ): string => $label . ' (' . $slot . ', ' . $kit . ')';
		try {
			self::assertSame( 'Achsen (trucks, 77)', StateAnswer::label( 'Achsen', 'trucks', 77 ) );
		} finally {
			unset( $GLOBALS['cbuild_test_filters'] );
		}
	}
}
