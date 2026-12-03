<?php
/**
 * The state answer's words forwarders, kept for 1.6.0's callers alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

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
}
