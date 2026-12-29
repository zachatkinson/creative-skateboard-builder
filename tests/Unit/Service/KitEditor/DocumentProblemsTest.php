<?php
/**
 * The keys `DocumentProblems` writes into its patterns.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read put the settings' keys in place of their spellings in the refusals' patterns. Each is word
 * characters alone, which a pattern reads as themselves, so the patterns write them unquoted: a key with a dot or a
 * bracket would fail here before it matched a path it should not.
 */
final class DocumentProblemsTest extends TestCase {

	public function test_each_key_in_a_pattern_is_word_characters_alone(): void {
		foreach ( array( SettingsDocumentKeys::WIDTH_GUIDE, SettingsDocumentKeys::WHEEL_GUIDE, CommonWidth::KEY ) as $key ) {
			self::assertMatchesRegularExpression( '/\A\w+\z/', $key );
		}
	}
}
