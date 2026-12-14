<?php
/**
 * PHPStan's check of the methods this release calls on the previous release's classes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tools\PHPStan\PreviousMethodsRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * D-1352: `SavedBuild::toArray()` is no method of the previous release's, `WooPartLooks::withPrices()` was new in
 * 1.7.0, and `with()` and `looks()` were 1.6.0's. With 1.7.0 the previous release (D-1950) its members hold
 * `withPrices()`, so the rule reads 1.7.0's members with the two methods the cases call as new taken out.
 *
 * @extends RuleTestCase<PreviousMethodsRule>
 */
final class PreviousMethodsRuleTest extends RuleTestCase {

	private const FIXTURES = __DIR__ . '/../../Fixtures/previous-release/';

	/**
	 * The classes never loaded by the previous release, a JSON file, or none.
	 */
	private string $never = '';

	/**
	 * The previous release's members without the two methods the cases call as new, in a file of its own.
	 *
	 * @return string The file's path.
	 */
	private static function members(): string {
		$members = (array) json_decode( (string) file_get_contents( self::FIXTURES . 'members.json' ), true );
		foreach ( array(
			'CreativeBranding\\SkateboardBuilder\\Domain\\Saved\\SavedBuild' => 'toArray',
			'CreativeBranding\\SkateboardBuilder\\Adapter\\WooPartLooks' => 'withPrices',
		) as $class => $method ) {
			$found             = (array) $members[ $class ];
			$found['methods']  = array_values( array_diff( (array) $found['methods'], array( strtolower( $method ) ) ) );
			$members[ $class ] = $found;
		}
		$file = self::membersFile();
		file_put_contents( $file, (string) json_encode( $members ) );
		return $file;
	}

	private static function membersFile(): string {
		return sys_get_temp_dir() . '/cbuild-members-' . getmypid() . '.json';
	}

	// The members file and a never-loaded list are removed whether a case passes or fails (ALL-K5-26).
	protected function tearDown(): void {
		foreach ( array( self::membersFile(), $this->never ) as $file ) {
			if ( '' !== $file && is_file( $file ) ) {
				unlink( $file );
			}
		}
		parent::tearDown();
	}

	protected function getRule(): Rule {
		return new PreviousMethodsRule( self::members(), self::FIXTURES . 'boot-only.json', $this->never );
	}

	public function test_a_method_the_previous_releases_class_lacks_is_reported_and_one_it_had_is_not(): void {
		$said = 'CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild::toArray() is not a method of the previous release\'s CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild. ' . PreviousMethodsRule::RULE;
		$looks = 'CreativeBranding\SkateboardBuilder\Adapter\WooPartLooks::withPrices() is not a method of the previous release\'s CreativeBranding\SkateboardBuilder\Adapter\WooPartLooks. ' . PreviousMethodsRule::RULE;
		$this->analyse( array( __DIR__ . '/data/Caller.php' ), array( array( $said, 29 ), array( $said, 31 ), array( $looks, 32 ), array( $looks, 33 ) ) );
	}

	// The 1.9.0 audit's ALL-H2-9 (D-2430): a fixture missing or unreadable gave an empty map, and the rule passed every call.
	public function test_a_members_file_it_cannot_read_stops_the_analysis(): void {
		$this->expectException( \RuntimeException::class );
		$this->expectExceptionMessageMatches( '/no-such-members\.json/' );
		new PreviousMethodsRule( self::FIXTURES . 'no-such-members.json', self::FIXTURES . 'boot-only.json' );
	}

	public function test_a_file_that_is_no_json_object_stops_the_analysis(): void {
		$file = (string) tempnam( sys_get_temp_dir(), 'members' );
		file_put_contents( $file, 'not json' );
		try {
			$this->expectException( \RuntimeException::class );
			new PreviousMethodsRule( self::members(), $file );
		} finally {
			unlink( $file );
		}
	}

	// The cohesion review's P-17 (D-3026): a value narrowed to a new interface that has the method was reported for
	// the previous release's interface it was declared as, so each such call went through a private method typed to
	// the new interface, nine of them.
	public function test_a_value_narrowed_to_a_new_interface_that_has_the_method_is_not_reported(): void {
		$said = static fn( string $port ): string => 'CreativeBranding\\SkateboardBuilder\\Port\\' . $port . '::fresh() is not a method of the previous release\'s CreativeBranding\\SkateboardBuilder\\Port\\' . $port . '. ' . PreviousMethodsRule::RULE;
		$this->analyse( array( __DIR__ . '/data/Narrowed.php' ), array( array( $said( 'GraphicFiles' ), 41 ), array( $said( 'GraphicStore' ), 41 ), array( $said( 'GraphicFiles' ), 51 ) ) );
	}

	public function test_a_call_on_a_class_the_previous_release_never_loads_is_not_reported(): void {
		$this->never = (string) tempnam( sys_get_temp_dir(), 'never' );
		file_put_contents( $this->never, '{"CreativeBranding\\\\SkateboardBuilder\\\\Domain\\\\Saved\\\\SavedBuild": "measured", "CreativeBranding\\\\SkateboardBuilder\\\\Adapter\\\\WooPartLooks": "measured"}' );
		$this->analyse( array( __DIR__ . '/data/Caller.php' ), array() );
	}
}
