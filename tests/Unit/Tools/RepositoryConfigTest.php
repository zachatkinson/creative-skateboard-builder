<?php
/**
 * The repository's own configuration holds what its gates and documents say of it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's ALL-I-2, ALL-I-3, ALL-I-5, ALL-I-6 and ALL-I-14 (D-3352): what a workflow's step runs
 * under, what Dependabot reads, what Infection leaves out and what a pull request is asked for.
 */
#[Group( 'tools' )]
final class RepositoryConfigTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	/**
	 * Each workflow's file.
	 *
	 * @return array<string, array{string}>
	 */
	public static function workflows(): array {
		$found = array();
		foreach ( (array) glob( self::ROOT . '.github/workflows/*.yml' ) as $file ) {
			$found[ basename( (string) $file ) ] = array( (string) $file );
		}
		return $found;
	}

	/**
	 * ALL-I-2 and ALL-I-3: GitHub's default shell is `bash -e`, without pipefail, so a failing command piped into `tee`
	 * left a step green (release.yml's plan); gate 24 reads the workflows as running with pipefail.
	 *
	 * @param string $file The workflow.
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider( 'workflows' )]
	public function test_every_workflows_steps_run_in_bash_with_pipefail( string $file ): void {
		self::assertMatchesRegularExpression( '/^defaults:\n  run:\n    shell: bash\n/m', (string) file_get_contents( $file ) );
	}

	/**
	 * ALL-I-5: Dependabot reads a composite action only in a folder it is given, so the pinned actions in
	 * .github/actions/ were never offered an update.
	 */
	public function test_dependabot_reads_the_composite_actions_too(): void {
		$config = (string) file_get_contents( self::ROOT . '.github/dependabot.yml' );
		self::assertSame( 1, preg_match( '/package-ecosystem: github-actions\n(?:    .*\n)*?    directories:\n((?:      - .*\n)+)/', $config, $found ), 'the github-actions entry lists directories' );
		self::assertStringContainsString( '- "/.github/actions/*"', $found[1] );
		self::assertStringContainsString( '- "/"', $found[1] );
		self::assertNotEmpty( glob( self::ROOT . '.github/actions/*/action.yml' ) );
	}

	/**
	 * ALL-I-6: Infection's excludes name files that exist, so a stale one can't later hide a new file of its name from
	 * mutation testing.
	 */
	public function test_every_file_infection_leaves_out_exists(): void {
		$config = (string) file_get_contents( self::ROOT . 'infection.json5' );
		self::assertSame( 1, preg_match( '/"excludes":\s*\[(.*?)\]/s', $config, $list ) );
		preg_match_all( '/"([^"]+\.php)"/', $list[1], $files );
		self::assertNotEmpty( $files[1] );
		$gone = array_values( array_filter( $files[1], static fn( string $file ): bool => ! is_file( self::ROOT . 'src/' . $file ) ) );
		self::assertSame( array(), $gone );
	}

	/**
	 * ALL-I-11 (D-3355): the branch report and the floor run one list of the domain's tests. domain-branches.sh wrote
	 * its own flags, which had drifted from coverage.sh's.
	 */
	public function test_the_domains_branch_report_runs_the_floors_own_tests(): void {
		foreach ( array( 'tools/coverage.sh', 'tools/domain-branches.sh' ) as $script ) {
			$code = (string) file_get_contents( self::ROOT . $script );
			self::assertStringContainsString( 'source tools/domain-phpunit.sh', $code, $script );
			self::assertStringContainsString( '"${domain_phpunit[@]}"', $code, $script );
			self::assertStringNotContainsString( 'phpunit-domain.xml.dist', $code, $script );
		}
	}

	/**
	 * ALL-I-14: a pull request is asked for its changelog, as CLAUDE.md's step 4 and D-464 ask of each milestone's.
	 */
	public function test_the_pull_request_template_asks_for_the_changelog(): void {
		$template = (string) file_get_contents( self::ROOT . '.github/pull_request_template.md' );
		self::assertMatchesRegularExpression( '/^- \[ \] .*`changelog\.d\/`.*`CHANGELOG\.md`/m', $template );
	}
}
