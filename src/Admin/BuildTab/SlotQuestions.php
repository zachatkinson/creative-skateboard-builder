<?php
/**
 * Each slot's question in a kit's settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each slot's question in the settings document (C1, D-652), as the Slots card shows them: a reader of the document,
 * which `BuildTab` held beside hooking and laying out the tab (the 1.13.0 release audit's ADM-6, D-3899).
 *
 * @since 1.13.0
 */
final class SlotQuestions {

	/**
	 * Each slot's question, by the slot's key. Anything else there is passed over.
	 *
	 * @since 1.13.0
	 *
	 * @param array<mixed>|null $settings The settings document to show.
	 * @return array<string, string>
	 */
	public static function of( ?array $settings ): array {
		$asked = array();
		foreach ( is_array( $settings[ SettingsDocumentKeys::SLOT_QUESTIONS ] ?? null ) ? $settings[ SettingsDocumentKeys::SLOT_QUESTIONS ] : array() as $key => $question ) {
			if ( is_string( $question ) ) {
				$asked[ (string) $key ] = $question;
			}
		}
		return $asked;
	}
}
