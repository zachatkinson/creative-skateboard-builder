<?php
/**
 * The slots' questions, kept in the kit's settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each slot's question (C1, D-652) is typed in its row and kept in the settings, by the key the row is saved with, so
 * the slots document stays as 1.4.0 reads it. Slots refused keep the kit's questions, since a new slot's key is made
 * only once it is saved (the 1.6.0 cohesion review's §1.4, D-1182).
 *
 * @since 1.7.0 From 1.2.0 to 1.6.0, part of `KitEditor`.
 */
final class SlotQuestions {

	/**
	 * The documents with the slots' questions in the settings, and the settings they are in. Settings not sent are the
	 * kit's, with the questions, and are written only where the questions change them.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, array<string, mixed>> $built     The documents made.
	 * @param array<string, mixed>|null           $stored    The settings as stored.
	 * @param array<string, string>               $questions Each slot's question, by its key.
	 * @return array{0: array<string, array<string, mixed>>, 1: array<string, mixed>}
	 */
	public static function into( array $built, ?array $stored, array $questions ): array {
		$had    = $stored ?? array( 'schema_version' => 1 );
		$asking = $built[ Codes::SETTINGS ] ?? $had;
		unset( $asking[ SettingsDocumentKeys::SLOT_QUESTIONS ] );
		if ( array() !== $questions ) {
			$asking[ SettingsDocumentKeys::SLOT_QUESTIONS ] = $questions;
		}
		if ( isset( $built[ Codes::SETTINGS ] ) || $had !== $asking ) {
			$built[ Codes::SETTINGS ] = $asking;
		}
		return array( $built, $asking );
	}

	/**
	 * The settings to save where the slots are refused: the kit's questions kept, or none at all where the settings
	 * were not sent, as nothing else of them changes.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>      $saving The settings to save.
	 * @param array<string, mixed>|null $stored The settings as stored.
	 * @param bool                      $sent   Whether the settings were sent.
	 * @return array<string, mixed>|null
	 */
	public static function whenSlotsRefused( array $saving, ?array $stored, bool $sent ): ?array {
		return $sent ? SettingsAcceptance::kept( $saving, $stored, SettingsDocumentKeys::SLOT_QUESTIONS ) : null;
	}
}
