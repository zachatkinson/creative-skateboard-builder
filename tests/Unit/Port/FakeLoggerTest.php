<?php
/**
 * The unit suite's log.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\PersonalText;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * docs/AUDIT.md asks for "a test that log lines written during the suites contain no email address or IP address";
 * the unit suite's lines go through FakeLogger, which fails the test that writes one (the 1.11.0 release audit's
 * ALL-K-8), by the rule LogCollector reads in the integration suite.
 */
#[CoversNothing]
final class FakeLoggerTest extends TestCase {

	/**
	 * Lines that name a person, in the message or the context.
	 *
	 * @return array<string, array{string, array<string, mixed>}>
	 */
	public static function personal(): array {
		return array(
			'an email in the message' => array( 'Sent to shopper+1@example.com.', array() ),
			'an email in the context' => array( 'Sent.', array( 'to' => 'shopper+2@example.com' ) ),
			'an IPv4 address'         => array( 'Refused.', array( 'from' => '192.0.2.10' ) ),
			'an IPv6 address'         => array( 'Refused from 2001:db8::1.', array() ),
		);
	}

	/**
	 * @param array<string, mixed> $context The context.
	 */
	#[DataProvider( 'personal' )]
	public function test_a_line_that_names_a_person_fails_the_test_that_writes_it( string $message, array $context ): void {
		$this->expectException( AssertionFailedError::class );
		$this->expectExceptionMessage( 'a log line names a person' );
		( new FakeLogger() )->log( 'warning', $message, $context );
	}

	public function test_a_line_with_none_is_kept_and_a_version_or_a_clock_is_no_address(): void {
		$log = new FakeLogger();
		$log->log( 'info', 'Updated to 1.11.0 at 12:30:45.', array( 'part' => 101 ) );
		self::assertCount( 1, $log->lines );
		self::assertFalse( PersonalText::names( 'Version 1.11.0 at 10:20:30, part 101' ), 'a version, a clock and an ID are no address' );
	}
}
