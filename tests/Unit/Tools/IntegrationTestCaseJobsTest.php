<?php
/**
 * The integration tests' base class holds the reset around each test, and its helpers are traits by job.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-18 (D-3581): `IntegrationTestCase` had grown to 686 lines and 31 functions, holding the
 * queue's, WP-CLI's, the network's and a request's helpers beside the reset around each test, a class with several
 * jobs (D-1085). Each job is a trait of its own; the base declares its reset and the container alone.
 */
final class IntegrationTestCaseJobsTest extends TestCase {

	/**
	 * What the base class declares itself: the reset around each test, and the container.
	 */
	private const BASE = array( 'container', 'freshMailer', 'leftoversRemoved', 'now', 'onDisk', 'registerTaxonomy', 'restoreOptions', 'service', 'set_up', 'tear_down', 'withRealTables' );

	/**
	 * Each trait and the helpers it holds.
	 */
	private const TRAITS = array(
		'AsksTheSite'  => array( 'dispatched', 'restRoutes', 'signedInAs', 'summary' ),
		'OnTheNetwork' => array( 'dropLeftoverSites', 'networkTakes' ),
		'RunsTheQueue' => array( 'clearQueues', 'drained', 'pendingJobs', 'queueGroup', 'waiting', 'work', 'workAll' ),
		'RunsWpCli'    => array( 'dropSite', 'finishWp', 'hasWpCli', 'onFreshSite', 'readySecondSite', 'startWp', 'wp', 'wpEval' ),
	);

	/**
	 * The functions a file of the tests' support declares, sorted.
	 *
	 * @param string $name The file's name in tests/Support, without `.php`.
	 * @return list<string>
	 */
	private static function declared( string $name ): array {
		preg_match_all( '/\bfunction\s+(\w+)\s*\(/', SourceCode::code( 'tests/Support/' . $name . '.php' ), $found );
		$names = $found[1];
		sort( $names );
		return $names;
	}

	public function test_the_base_class_declares_its_reset_and_the_container_alone(): void {
		self::assertSame( self::BASE, self::declared( 'IntegrationTestCase' ) );
	}

	public function test_each_trait_holds_its_own_job(): void {
		foreach ( self::TRAITS as $trait => $helpers ) {
			self::assertSame( $helpers, self::declared( $trait ), $trait );
		}
	}

	public function test_only_the_classes_that_spawn_wp_cli_use_its_trait(): void {
		$base = SourceCode::code( 'tests/Support/IntegrationTestCase.php' );
		foreach ( array( 'AsksTheSite', 'OnTheNetwork', 'RunsTheQueue' ) as $trait ) {
			self::assertStringContainsString( "\tuse " . $trait . ';', $base );
		}
		self::assertStringNotContainsString( 'RunsWpCli', $base );
		// The 1.14.0 audit's TUNIT-18: and each test class that takes the trait calls one of its helpers.
		$idle = array();
		foreach ( SourceCode::files( 'tests/Integration' ) as $file ) {
			$code = SourceCode::code( $file );
			if ( str_contains( $code, "\tuse RunsWpCli;" ) && 1 !== preg_match( '/(?:self|static)::(?:' . implode( '|', self::TRAITS['RunsWpCli'] ) . ')\(/', $code ) ) {
				$idle[] = $file;
			}
		}
		self::assertSame( array(), $idle );
	}
}
