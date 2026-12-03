<?php
/**
 * This release's code, held to the members of the previous release's classes it reaches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * D-1351: a request that began on the previous release keeps the classes it has already loaded, the previous
 * release's, and loads this release's for the rest once the files are replaced, as an Action Scheduler runner does
 * that started before an update (D-378). A class loaded then that reads a constant, or calls a static method, that the
 * previous release's class lacks stops with "Undefined constant" or "Call to undefined method": the 1.6.0 update's
 * composed picture job did, on `Options::PICTURE_FAILED`. PreviousContainerTest holds the other way, the previous
 * release's calls on this release's classes (D-208, D-1450).
 *
 * `members.json` is each class the previous release declared, with its constants and methods (an enum's `cases()`,
 * `from()` and `tryFrom()` with them), written by `php tools/upgrade/calls.php` from that release's archive, its fourth
 * argument. Each `Name::CONST` and `Name::m(` in `src/` that reaches one of those classes from another class must find
 * the member there, unless the class it is written in is one the previous release loads at boot in every request: the
 * request then holds the previous release's copy of it, which never runs this code.
 */
final class PreviousMembersTest extends TestCase {

	private const FIXTURE = __DIR__ . '/../Fixtures/previous-release/members.json';

	private const RULE = 'A release adds no constant and no static method to a class the previous release shipped; a new member goes on a new class, named for its one job (docs/STANDARDS.md, D-1351).';

	/**
	 * The classes this release's copy of which a request that began on the previous release never runs, each with the
	 * proof. Listed only with one: when in doubt, the member goes on a new class.
	 *
	 * @var array<string, string>
	 */
	private const BOOT_ONLY = array(
		'CreativeBranding\\SkateboardBuilder\\Hooks\\InstallHooks' => '1.6.0\'s container registers it in Scope::Everywhere (src/Container.php:542 at v1.6.0), so Plugin::boot() builds it in every request before any file is replaced.',
		'CreativeBranding\\SkateboardBuilder\\Cart\\PriceHooks'    => '1.6.0\'s container registers it in Scope::Everywhere (src/Container.php:558 at v1.6.0), so Plugin::boot() builds it in every request before any file is replaced.',
		'CreativeBranding\\SkateboardBuilder\\Order\\OrderHooks'   => '1.6.0\'s container registers it in Scope::Everywhere (src/Container.php:565 at v1.6.0), so Plugin::boot() builds it in every request before any file is replaced.',
		'CreativeBranding\\SkateboardBuilder\\Wiring\\ServiceWiring' => 'Only this release\'s Container reads it (Container::bindings()), and a request that began on 1.6.0 holds 1.6.0\'s Container, which Plugin::boot() builds before any file is replaced.',
	);

	/**
	 * What this release still owes the rule, each moved in its own commit; empty once milestone 17's moves land.
	 *
	 * @var list<string>
	 */
	private const OWED = array(
		'adapter\\creativesearchranking reaches support\\cast::id()',
		'adapter\\wppicturefiles reaches support\\options::PICTURE_FAILED',
		'admin\\buildtab\\guides reaches admin\\labels::labelled()',
		'admin\\buildtab\\picture reaches admin\\labels::labelled()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\assembly::label()',
		'admin\\buildtab\\rules reaches admin\\labels::labelled()',
		'admin\\check\\findings reaches service\\health::toFix()',
		'admin\\partspecs\\problemwords reaches admin\\sentences::specProblem()',
		'admin\\settings\\terms reaches admin\\buildtab\\assembly::timeLabel()',
		'admin\\spectables\\chartlist reaches admin\\sitetime::day()',
		'admin\\spectables\\chartwords reaches admin\\sentences::specProblem()',
		'cli\\checkcommand reaches service\\health::toFix()',
		'domain\\fit\\buildvalidator reaches domain\\rule\\bearingrule::fills()',
		'domain\\fit\\swapper reaches domain\\pricing\\pricer::cost()',
		'domain\\guide\\readybuilds reaches domain\\pricing\\pricer::cost()',
		'domain\\guide\\readybuilds reaches domain\\rule\\bearingrule::fills()',
		'front\\savedbuildforms reaches port\\uuids::PATTERN',
		'health\\sitehealth reaches service\\composedpictures::HEALTH_FAILED',
		'install\\uninstaller reaches support\\options::ERASED',
		'repository\\savedbuildrepository reaches domain\\saved\\savedbuild::fromArray()',
		'repository\\savedbuildrepository reaches support\\options::ERASED',
		'rest\\stateroute reaches support\\options::REST_NAMESPACE',
		'service\\undostore reaches domain\\saved\\savedbuild::fromArray()',
		'support\\kittype reaches support\\cast::id()',
	);

	public function test_no_class_reaches_a_constant_or_static_method_the_previous_releases_class_lacks(): void {
		$missing = self::missing();
		self::assertSame( array(), array_values( array_diff( $missing, self::OWED ) ), self::RULE . ' Put each member on a new class, or prove the class reaching it is one the previous release loads at boot in every request.' );
		self::assertSame( array(), array_values( array_diff( self::OWED, $missing ) ), 'Moved: take these out of OWED.' );
	}

	/**
	 * Each reach in `src/` of a member the previous release's class lacks, from a class not loaded at boot, without the
	 * plugin's namespace, lower case but for the member.
	 *
	 * @return list<string>
	 */
	private static function missing(): array {
		require_once __DIR__ . '/../../tools/upgrade/calls.php';
		$previous = array();
		foreach ( (array) json_decode( (string) file_get_contents( self::FIXTURE ), true ) as $class => $members ) {
			$previous[ strtolower( (string) $class ) ] = (array) $members;
		}
		self::assertNotSame( array(), $previous, 'the previous release\'s classes' );
		$boot    = array_change_key_case( self::BOOT_ONLY );
		$missing = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() ) {
				continue;
			}
			foreach ( cbuild_calls_members_in( (string) file_get_contents( $file->getPathname() ) )['reached'] as $reach ) {
				$was = $previous[ $reach['class'] ] ?? null;
				if ( null === $was || $reach['from'] === $reach['class'] || isset( $boot[ $reach['from'] ] ) ) {
					continue;
				}
				$has = $reach['method'] ? in_array( strtolower( $reach['member'] ), (array) $was['methods'], true ) : in_array( $reach['member'], (array) $was['constants'], true );
				if ( ! $has ) {
					$missing[] = str_replace( 'creativebranding\\skateboardbuilder\\', '', sprintf( '%s reaches %s::%s', '' === $reach['from'] ? $file->getFilename() : $reach['from'], $reach['class'], $reach['member'] . ( $reach['method'] ? '()' : '' ) ) );
				}
			}
		}
		$missing = array_values( array_unique( $missing ) );
		sort( $missing );
		return $missing;
	}
}
