<?php
/**
 * A kept Catalogue check finding's code.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\KeptFindingCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-37: `SetupState` counted a kept finding's code as it was stored, where `LastRun` reads
 * only a word. A code that is no word is none in both.
 */
final class KeptFindingCodeTest extends TestCase {

	public function test_a_kept_code_is_a_word_or_none(): void {
		self::assertSame( 'slot_empty', KeptFindingCode::of( array( 'code' => 'slot_empty' ) ) );
		self::assertNull( KeptFindingCode::of( array( 'code' => '' ) ) );
		self::assertNull( KeptFindingCode::of( array( 'code' => 7 ) ) );
		self::assertNull( KeptFindingCode::of( array() ) );
	}
}
