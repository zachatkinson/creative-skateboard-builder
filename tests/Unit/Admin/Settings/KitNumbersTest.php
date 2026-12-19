<?php
/**
 * The numbers the admin kit draws.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\ProblemWords;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Admin\Settings\WholeNumberWords;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use PHPUnit\Framework\TestCase;

/**
 * I18N-2 (the 1.12.0 release audit, D-3742): the admin kit draws every refusal, help and note as text, so a French
 * range of 10 to 6 000 must not carry WordPress's `&nbsp;` entity.
 */
final class KitNumbersTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_thousands'] );
	}

	public function test_a_whole_number_problem_has_no_entity(): void {
		self::assertSame( "Type a whole number from 10 to 6\u{A0}000.", WholeNumberWords::problem( 10, 6000 ) );
	}

	public function test_the_rates_problem_has_no_entity(): void {
		self::assertStringNotContainsString( '&', ProblemWords::of( SettingsEditor::RATE_INVALID ) );
	}

	public function test_no_described_field_has_an_entity(): void {
		self::assertStringNotContainsString( '&nbsp;', (string) json_encode( Terms::described() ) );
	}
}
