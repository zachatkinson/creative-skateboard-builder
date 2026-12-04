<?php
/**
 * Settings' refusals name each field as the screen labels it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\ProblemWords;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 audit's DOCS-12 (D-1797): 1.7.0 labels the field "Assembly time" (S11-20), and its refusal still said
 * "The lead time is too long."
 */
final class ProblemWordsTest extends TestCase {

	public function test_a_long_assembly_time_is_refused_by_the_name_its_field_has(): void {
		self::assertSame( 'The assembly time is too long. Use 200 characters or fewer.', ProblemWords::of( SettingsEditor::LEAD_TIME_LONG ) );
	}
}
