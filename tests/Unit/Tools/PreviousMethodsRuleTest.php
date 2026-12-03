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
 * D-1352: `SavedBuild::toArray()` is new in 1.7.0, and `with()` was 1.6.0's.
 *
 * @extends RuleTestCase<PreviousMethodsRule>
 */
final class PreviousMethodsRuleTest extends RuleTestCase {

	private const FIXTURES = __DIR__ . '/../../Fixtures/previous-release/';

	/**
	 * The calls still owed, a JSON file, or none.
	 */
	private string $owed = '';

	/**
	 * The classes never loaded by the previous release, a JSON file, or none.
	 */
	private string $never = '';

	protected function getRule(): Rule {
		return new PreviousMethodsRule( self::FIXTURES . 'members.json', self::FIXTURES . 'boot-only.json', $this->never, $this->owed );
	}

	public function test_a_method_the_previous_releases_class_lacks_is_reported_and_one_it_had_is_not(): void {
		$said = 'CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild::toArray() is not a method of the previous release\'s CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild. ' . PreviousMethodsRule::RULE;
		$this->analyse( array( __DIR__ . '/data/Caller.php' ), array( array( $said, 25 ), array( $said, 27 ) ) );
	}

	public function test_a_call_still_owed_is_not_reported(): void {
		$this->owed = (string) tempnam( sys_get_temp_dir(), 'owed' );
		file_put_contents( $this->owed, '["CreativeBranding\\\\SkateboardBuilder\\\\Domain\\\\Saved\\\\SavedBuild::toArray"]' );
		$this->analyse( array( __DIR__ . '/data/Caller.php' ), array() );
		unlink( $this->owed );
	}

	public function test_a_call_on_a_class_the_previous_release_never_loads_is_not_reported(): void {
		$this->never = (string) tempnam( sys_get_temp_dir(), 'never' );
		file_put_contents( $this->never, '{"CreativeBranding\\\\SkateboardBuilder\\\\Domain\\\\Saved\\\\SavedBuild": "measured"}' );
		$this->analyse( array( __DIR__ . '/data/Caller.php' ), array() );
		unlink( $this->never );
	}
}
