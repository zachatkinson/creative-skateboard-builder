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
 * Those classes, each with its proof, are in `boot-only.json`, which PHPStan's `PreviousMethodsRule` reads too (D-1352).
 */
final class PreviousMembersTest extends TestCase {

	private const FIXTURE = __DIR__ . '/../Fixtures/previous-release/members.json';

	private const RULE = 'A release adds no constant and no static method to a class the previous release shipped; a new member goes on a new class, named for its one job (docs/STANDARDS.md, D-1351).';

	private const BOOT_ONLY = __DIR__ . '/../Fixtures/previous-release/boot-only.json';

	/**
	 * `src/` and every template, read by the same scanner as the previous release's scan (D-1559): a template is
	 * included at render time against whichever class the request already loaded. The admin's and the front's template
	 * tests (D-1482, D-1503) are folded into this one.
	 */
	public function test_no_class_reaches_a_constant_or_static_method_the_previous_releases_class_lacks(): void {
		self::assertSame( array(), self::missing( array( __DIR__ . '/../../src', __DIR__ . '/../../templates' ) ), self::RULE . ' Put each member on a new class, or prove the class reaching it is one the previous release loads at boot in every request.' );
	}

	public function test_a_class_exempt_as_never_loaded_is_the_previous_releases_and_none_of_what_it_loaded(): void {
		$never   = (array) json_decode( (string) file_get_contents( __DIR__ . '/../Fixtures/previous-release/never-loaded.json' ), true );
		$loaded  = (array) json_decode( (string) file_get_contents( __DIR__ . '/../Fixtures/previous-release/loaded.json' ), true );
		$members = (array) json_decode( (string) file_get_contents( self::FIXTURE ), true );
		self::assertNotSame( array(), $loaded, 'loaded.json is the measure of tools/upgrade/loaded-check.php' );
		foreach ( $never as $class => $reason ) {
			self::assertArrayHasKey( $class, $members, 'an exempt class is one the previous release shipped' );
			self::assertIsString( $reason );
			self::assertStringContainsString( 'D-1352', $reason, 'each with its reason' );
			self::assertNotContains( $class, $loaded, 'the previous release loads it before the update swaps the files, so its new methods go on a class of their own (D-1352)' );
		}
	}

	public function test_only_a_public_member_is_one_another_class_may_reach(): void {
		require_once __DIR__ . '/../../tools/upgrade/calls.php';
		$declared = cbuild_calls_members_in( '<?php namespace A; final class Card { public const SHOWN = 1; private const HIDDEN = 2; protected const KEPT = 3; const PLAIN = 4; public static function of() {} private static function on() {} public function label() {} final protected function kept() {} private function with() {} function plain() {} }' )['declared']['a\\card'];
		self::assertSame( array( 'SHOWN', 'PLAIN' ), $declared['constants'], 'a private or protected constant is not reachable' );
		self::assertSame( array( 'of', 'label', 'plain' ), $declared['methods'], 'nor is a private or protected method (D-1352)' );
	}

	public function test_a_method_named_as_a_keyword_is_recorded_and_reached(): void {
		require_once __DIR__ . '/../../tools/upgrade/calls.php';
		$read = cbuild_calls_members_in( '<?php namespace A; final class Page { public function print() {} public function for( $x ) {} public function empty( $w ) {} public static function list() {} } final class Other { public function f() { return Page::list(); } }' );
		self::assertSame( array( 'print', 'for', 'empty', 'list' ), $read['declared']['a\\page']['methods'], 'a keyword is a method\'s name after `function`' );
		self::assertSame( 'list', $read['reached'][0]['member'] ?? '', 'and after `::` (D-1352)' );
	}

	public function test_a_callback_names_a_static_call_as_the_scanner_reads_it(): void {
		require_once __DIR__ . '/../../tools/upgrade/calls.php';
		$reached = cbuild_calls_members_in( '<?php namespace A; use B\\Card; final class Tab { public function f( array $k ): array { return array_map( array( Card::class, \'label\' ), $k ) + array_map( [ Card::class, \'title\' ], $k ) + array( Card::class, \'x\', 1 ) + array_map( array( Card::class, \'name\', ), $k ) + array_map( \'B\\Card::kind\', $k ) + array_map( Card::class . \'::size\', $k ); } }' )['reached'];
		$named   = array_map( static fn( array $reach ): string => $reach['class'] . '::' . $reach['member'] . ( $reach['method'] ? '()' : '' ), $reached );
		self::assertSame( array( 'b\\card::label()', 'b\\card::title()', 'b\\card::name()', 'b\\card::kind()', 'b\\card::size()' ), $named, 'a callback is a static call made later, with a trailing comma, as a string or joined to its class; an array that goes on is not one (D-1559)' );
	}

	public function test_a_class_has_the_members_it_inherits_from_the_releases_own_classes(): void {
		require_once __DIR__ . '/../../tools/upgrade/calls.php';
		$root = sys_get_temp_dir() . '/cbuild-members-' . uniqid();
		mkdir( $root . '/src', 0777, true );
		file_put_contents( $root . '/src/Probe.php', '<?php namespace A; abstract class Base { public const KEPT = 1; public static function made() {} private static function hidden() {} } interface Named { public const NAME = 2; } trait Sized { public static function size() {} } final class Child extends Base implements Named { use Sized; public function own() {} }' );
		$members = cbuild_calls_members( $root );
		unlink( $root . '/src/Probe.php' );
		rmdir( $root . '/src' );
		rmdir( $root );
		self::assertSame( array( 'KEPT', 'NAME' ), $members['A\\Child']['constants'], 'a constant from its parent or an interface is the class\'s too (D-1559)' );
		self::assertSame( array( 'made', 'own', 'size' ), $members['A\\Child']['methods'], 'and a public static method from its parent or a trait' );
	}

	public function test_a_template_that_reaches_a_member_the_previous_releases_class_lacks_is_reported(): void {
		$folder = sys_get_temp_dir() . '/cbuild-templates-' . uniqid();
		mkdir( $folder );
		file_put_contents( $folder . '/probe.php', '<?php use CreativeBranding\\SkateboardBuilder\\Front\\BuildLink; ?><a data-w="<?php echo (int) BuildLink::NOT_IN_ONE_SIX; ?>" data-p="<?php echo esc_attr( BuildLink::PARAM ); ?>"></a>' );
		$missing = self::missing( array( $folder ) );
		unlink( $folder . '/probe.php' );
		rmdir( $folder );
		self::assertSame( array( 'probe.php reaches front\\buildlink::NOT_IN_ONE_SIX' ), $missing, 'a template is read as the classes are, as the previous release\'s scan reads it (D-1559)' );
	}

	/**
	 * Each reach in the folders of a member the previous release's class lacks, from a class not loaded at boot, without
	 * the plugin's namespace, lower case but for the member.
	 *
	 * @param list<string> $folders The folders read: `src/` unless others are given.
	 * @return list<string>
	 */
	private static function missing( array $folders = array( __DIR__ . '/../../src' ) ): array {
		require_once __DIR__ . '/../../tools/upgrade/calls.php';
		$previous = array();
		foreach ( (array) json_decode( (string) file_get_contents( self::FIXTURE ), true ) as $class => $members ) {
			$previous[ strtolower( (string) $class ) ] = (array) $members;
		}
		self::assertNotSame( array(), $previous, 'the previous release\'s classes' );
		$boot    = array_change_key_case( (array) json_decode( (string) file_get_contents( self::BOOT_ONLY ), true ) );
		$missing = array();
		$files = array();
		foreach ( $folders as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() ) {
					$files[] = $file;
				}
			}
		}
		foreach ( $files as $file ) {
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
