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
		'CreativeBranding\\SkateboardBuilder\\Wiring\\ServiceWiring' => 'Only this release\'s Container reads it (Container::factories()), and a request that began on 1.6.0 holds 1.6.0\'s Container, which Plugin::boot() builds before any file is replaced.',
	);

	/**
	 * What the merged lanes still owe the rule, each moved in its own commit; empty, and gone, once they land.
	 *
	 * @var list<string>
	 */
	private const OWED = array(
		'admin\\buildtab reaches admin\\buildtab\\assembly::title()',
		'admin\\buildtab reaches admin\\buildtab\\layout::title()',
		'admin\\buildtab reaches admin\\buildtab\\picture::title()',
		'admin\\buildtab reaches admin\\buildtab\\presets::title()',
		'admin\\buildtab reaches admin\\buildtab\\rules::title()',
		'admin\\buildtab reaches admin\\buildtab\\save::fromPost()',
		'admin\\buildtab reaches admin\\buildtab\\save::kept()',
		'admin\\buildtab reaches admin\\buildtab\\slots::title()',
		'admin\\buildtab\\refusalplaces reaches admin\\buildtab\\assembly::FIRST',
		'admin\\buildtab\\refusalplaces reaches admin\\buildtab\\layout::FIRST',
		'admin\\buildtab\\refusalplaces reaches admin\\buildtab\\picture::FIRST',
		'admin\\buildtab\\refusalplaces reaches admin\\buildtab\\rules::FIRST',
		'admin\\buildtab\\refusalplaces reaches admin\\buildtab\\rules::RISERS',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\assembly::title()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\layout::title()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\page::label()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\picture::label()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\picture::title()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\presets::label()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\presets::title()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\rules::label()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\rules::title()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\slots::label()',
		'admin\\buildtab\\refusals reaches admin\\buildtab\\slots::title()',
		'admin\\buildtab\\save reaches admin\\buildtab\\refusals::typedOver()',
		'admin\\buildtab\\save reaches admin\\buildtab\\refusals::unoffered()',
		'admin\\buildtab\\save reaches admin\\buildtab\\refusals::unsized()',
		'admin\\check\\findings reaches service\\checkfinding::parts()',
		'admin\\check\\findingsentence reaches admin\\labels::specNamed()',
		'admin\\check\\findingsentence reaches admin\\labels::valueNamed()',
		'admin\\import\\cells reaches admin\\labels::specNamed()',
		'admin\\import\\cells reaches admin\\labels::valueNamed()',
		'order\\buildwriter reaches support\\options::ORDER_ASSEMBLY',
		'order\\buildwriter reaches support\\options::ORDER_TOLD',
		'order\\orderlinewords reaches order\\orderlines::kitOf()',
		'order\\orderlinewords reaches order\\workshopview::label()',
		'order\\orderlinewords reaches support\\options::ORDER_ASSEMBLY',
		'order\\orderlinewords reaches support\\options::ORDER_TOLD',
		'service\\health reaches service\\checkfinding::parts()',
	);

	public function test_no_class_reaches_a_constant_or_static_method_the_previous_releases_class_lacks(): void {
		$missing = self::missing();
		self::assertSame( array(), array_values( array_diff( $missing, self::OWED ) ), self::RULE . ' Put each member on a new class, or prove the class reaching it is one the previous release loads at boot in every request.' );
		self::assertSame( array(), array_values( array_diff( self::OWED, $missing ) ), 'Moved: take these out of OWED.' );
	}

	public function test_a_callback_names_a_static_call_as_the_scanner_reads_it(): void {
		require_once __DIR__ . '/../../tools/upgrade/calls.php';
		$reached = cbuild_calls_members_in( '<?php namespace A; use B\\Card; final class Tab { public function f( array $k ): array { return array_map( array( Card::class, \'label\' ), $k ) + array_map( [ Card::class, \'title\' ], $k ) + array( Card::class, \'x\', 1 ); } }' )['reached'];
		$named   = array_map( static fn( array $reach ): string => $reach['class'] . '::' . $reach['member'] . ( $reach['method'] ? '()' : '' ), $reached );
		self::assertSame( array( 'b\\card::label()', 'b\\card::title()' ), $named, 'a callback is a static call made later; an array that goes on is not one' );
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
