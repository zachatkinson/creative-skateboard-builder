<?php
/**
 * Which of the kit's settings are saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings are read field by field: a field that is wrong is refused alone and keeps what the kit has, and the
 * rest is saved (D-385). A Builder page the tab does not offer is refused the same way (#113). The 1.6.0 cohesion
 * review's §1.5 (D-1182).
 *
 * @since 1.7.0 From 1.7.0's first split, part of `KitEditor\Reading`.
 */
final class SettingsAcceptance {

	/**
	 * The settings' fields refused alone where wrong (D-385). The start button is a box, which is never wrong.
	 */
	private const array OWN_FIELDS = array( SettingsDocumentKeys::WIDTH_GUIDE, SettingsDocumentKeys::WHEEL_GUIDE, SettingsDocumentKeys::BUILDER_PAGE, SettingsDocumentKeys::LEAD_DAYS, SettingsDocumentKeys::SLOT_QUESTIONS, CommonWidth::KEY );

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param DocumentProblems $problems What is wrong with a document.
	 */
	public function __construct( private DocumentProblems $problems ) {}

	/**
	 * The settings to save, and what is wrong with them. The settings (D-354) hold what the Layout and 3D view cards show,
	 * the width and wheel guides, the slots' questions and the assembly time (D-2390). A field that is wrong is refused
	 * alone and keeps what the kit has, and the rest is saved (D-385). The domain names one problem at a time, so each
	 * wrong field is put back in turn until the rest reads. A problem that is no one field's refuses them all.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>      $built  The settings as sent.
	 * @param array<string, mixed>|null $stored The settings as stored.
	 * @param list<int>|null            $pages  The pages the Builder page may be; null checks none.
	 * @return array{0: array<string, mixed>|null, 1: list<array{document: string, code: string, path: string, values: array<string, string>}>}
	 */
	public function settled( array $built, ?array $stored, ?array $pages ): array {
		$saving   = $built;
		$problems = array();
		$back     = array();
		while ( true ) {
			$found = $this->problems->problems( Codes::SETTINGS, $saving );
			if ( array() === $found ) {
				break;
			}
			$field = Codes::fieldOf( $found[0]['path'] );
			// What the kit has for a field put back fails too: the problem is the field's, named once already.
			if ( in_array( $field, $back, true ) ) {
				return array( null, $problems );
			}
			// The domain names one problem at a time, and the schema's refusal is one.
			$problems[] = $found[0];
			if ( ! in_array( $field, self::OWN_FIELDS, true ) ) {
				return array( null, $problems );
			}
			$back[] = $field;
			$saving = self::kept( $saving, $stored, $field );
		}
		$page = $saving[ SettingsDocumentKeys::BUILDER_PAGE ] ?? null;
		// The page the kit has is kept while the owner leaves it, though it may be one the tab offers no longer: it is
		// checked again each time it is used.
		$has = $stored[ SettingsDocumentKeys::BUILDER_PAGE ] ?? null;
		if ( null !== $pages && is_int( $page ) && $has !== $page && ! in_array( $page, $pages, true ) ) {
			$problems[] = DocumentProblems::problem( Codes::SETTINGS, Codes::BUILDER_PAGE, SettingsDocumentKeys::BUILDER_PAGE );
			$saving     = self::kept( $saving, $stored, SettingsDocumentKeys::BUILDER_PAGE );
		}
		return array( $saving, $problems );
	}

	/**
	 * The settings with one field as the kit has it, in its place, or without it where the kit has none.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>      $settings The settings.
	 * @param array<string, mixed>|null $stored   The settings as stored.
	 * @param string                    $field    The field.
	 * @return array<string, mixed>
	 */
	public static function kept( array $settings, ?array $stored, string $field ): array {
		if ( is_array( $stored ) && array_key_exists( $field, $stored ) ) {
			$settings[ $field ] = $stored[ $field ];
		} else {
			unset( $settings[ $field ] );
		}
		return $settings;
	}
}
