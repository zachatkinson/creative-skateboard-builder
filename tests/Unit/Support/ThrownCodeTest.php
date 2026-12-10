<?php
/**
 * ThrownCode.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\ThrownCode;
use DomainException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The lane audit of A4's fixes, should-fix 4 (D-2717): a throw's log code is its class's short name, never its message.
 */
final class ThrownCodeTest extends TestCase {

	public function test_the_code_is_the_short_name_of_the_class_thrown_and_never_the_message(): void {
		self::assertSame( 'threw_RuntimeException', ThrownCode::of( new RuntimeException( '/tmp/x-secret' ) ) );
		self::assertSame( 'threw_DomainException', ThrownCode::of( new DomainException( 'shopper+1@example.com' ) ) );
		self::assertSame( 'threw_Thrown', ThrownCode::of( new Thrown() ) );
	}
}

/**
 * An exception in a namespace, whose code drops it.
 */
final class Thrown extends RuntimeException {}
