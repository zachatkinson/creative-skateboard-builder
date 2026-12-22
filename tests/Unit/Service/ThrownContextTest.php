<?php
/**
 * A failure as the log says it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\ThrownContext;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The whole service read's W1-14 (D-3928): a failure's class and code, never its message, written by hand at each log.
 */
final class ThrownContextTest extends TestCase {

	public function test_a_failure_is_said_by_its_class_and_code_alone(): void {
		self::assertSame(
			array(
				'class' => RuntimeException::class,
				'code'  => 42,
			),
			ThrownContext::of( new RuntimeException( 'shopper+1@example.com said this', 42 ) )
		);
	}

	public function test_no_other_class_writes_a_failures_class_into_a_log_by_hand(): void {
		$writing = array();
		foreach ( SourceCode::files( 'src' ) as $file ) {
			if ( 1 === preg_match( '/\'class\'\s*=>\s*\$\w+::class/', SourceCode::code( $file ) ) ) {
				$writing[] = $file;
			}
		}
		// The rest of W1-14, in wave 2 (D-3957): Order\PrintFileJob and Rest\RouteGuard.
		self::assertSame( array( 'src/Service/ThrownContext.php' ), $writing );
	}
}
