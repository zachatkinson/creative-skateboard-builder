<?php
/**
 * One call with PHP's warnings held off the page.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\Quietly;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The 1.11.0 audit's ALL-E-4 (D-3413): four adapters held PHP's error handler for one call in a copy of their own each.
 */
final class QuietlyTest extends TestCase {

	public function test_a_warning_is_held_off_and_the_answer_comes_back(): void {
		$answer = Quietly::run(
			static function (): string {
				trigger_error( 'a decode PHP warns of', E_USER_WARNING ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error -- the warning held off.
				return 'read';
			}
		);
		self::assertSame( 'read', $answer );
	}

	public function test_the_sites_handler_is_put_back_after_an_answer_and_after_a_throw(): void {
		$mine = static fn(): bool => false;
		set_error_handler( $mine ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- the site's own, put back below.
		try {
			Quietly::run( static fn(): int => 1 );
			self::assertSame( $mine, self::held(), 'after an answer' );
			try {
				Quietly::run( static fn(): never => throw new RuntimeException( 'stopped' ) );
				self::fail( 'The throw went on.' );
			} catch ( RuntimeException $stopped ) {
				self::assertSame( 'stopped', $stopped->getMessage() );
			}
			self::assertSame( $mine, self::held(), 'after a throw' );
		} finally {
			restore_error_handler();
		}
	}

	/**
	 * The handler PHP holds now, read without changing it.
	 */
	private static function held(): mixed {
		$held = set_error_handler( static fn(): bool => false ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- read, and put back on the next line.
		restore_error_handler();
		return $held;
	}

	public function test_the_handler_is_held_in_one_place(): void {
		$root  = dirname( __DIR__, 3 );
		$found = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( str_ends_with( (string) $file, '.php' ) && str_contains( (string) file_get_contents( (string) $file ), 'set_error_handler(' ) ) {
				$found[] = substr( (string) $file, strlen( $root ) + 1 );
			}
		}
		self::assertSame( array( 'src/Support/Quietly.php' ), $found );
	}
}
