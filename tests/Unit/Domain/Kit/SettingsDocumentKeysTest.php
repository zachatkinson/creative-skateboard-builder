<?php
/**
 * The keys of a kit's settings document.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W2-15 (D-3929): the settings document's keys were literal wherever it is written and read.
 * The keys the Build tab's writer names are those the settings are read by, and they are stored, so they never change.
 */
final class SettingsDocumentKeysTest extends TestCase {

	public function test_the_keys_written_are_the_keys_read(): void {
		$settings = KitSettings::fromDocument(
			array(
				'schema_version'                     => 1,
				SettingsDocumentKeys::BUILDER_PAGE   => 12,
				SettingsDocumentKeys::LEAD_DAYS      => '2-4',
				SettingsDocumentKeys::SLOT_QUESTIONS => array( 'deck' => 'Which deck?' ),
			)
		);
		self::assertSame( 12, $settings->builderPage );
		self::assertNotNull( $settings->leadDays );
		self::assertSame( 'Which deck?', $settings->question( 'deck' ) );
		self::assertSame(
			array( 'width_guide', 'wheel_guide', 'builder_page', 'lead_days', 'slot_questions' ),
			array( SettingsDocumentKeys::WIDTH_GUIDE, SettingsDocumentKeys::WHEEL_GUIDE, SettingsDocumentKeys::BUILDER_PAGE, SettingsDocumentKeys::LEAD_DAYS, SettingsDocumentKeys::SLOT_QUESTIONS ),
			'stored keys, as 1.12.0 wrote them'
		);
	}
}
