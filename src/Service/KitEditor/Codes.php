<?php
/**
 * The kit's documents' names and the codes of what the editor finds wrong.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The names the editor, the schemas and the Build tab know the kit's documents by, and the codes the editor gives what
 * it finds wrong, which the Build tab words. Every piece of the editor and the tab reads them here, so none reaches
 * back into `KitEditor` (the 1.6.0 cohesion review's §1.4, D-1182). Each was `KitEditor`'s from its `@since` to 1.6.0.
 *
 * @since 1.7.0
 */
final class Codes {

	/**
	 * The kit's four documents, by the names this service and the schemas know them by. Where each is stored is
	 * the caller's to know.
	 *
	 * @since 0.4.0
	 */
	public const string SLOTS    = 'slots';
	public const string RULES    = 'rules';
	public const string PRESETS  = 'presets';
	public const string ASSEMBLY = 'assembly';
	public const string PICTURE  = 'picture';
	public const string LAYOUT   = 'layout';

	/**
	 * The kit's settings from 1.2.0 on: the Builder page, the start button and the width guide (D-354). A new kit
	 * setting goes in this document, which the release before never reads, never as a new key in an older one.
	 *
	 * @since 1.2.0
	 */
	public const string SETTINGS = 'settings';

	/**
	 * The picture's wheelbase anchor is outside what a deck has: 10 to 20 in.
	 *
	 * @since 0.7.0
	 */
	public const string WHEELBASE_RANGE = 'picture_wheelbase_range';

	/**
	 * A slot's units per build are not a whole number from 1 to `Slot::MAX_UNITS` (the 1.6.0 audit's S11-2, D-1193).
	 *
	 * @since 1.7.0
	 */
	public const string UNITS_RANGE = 'slot_units_range';

	/**
	 * A kit has no slots, or more than `Slots::MAX` (the 1.6.0 audit's S11-2, D-1193).
	 *
	 * @since 1.7.0
	 */
	public const string SLOTS_COUNT = 'kit_slots_count';

	/**
	 * A kit has more presets than `Kit::MAX_PRESETS` (the 1.6.0 audit's S11-2, D-1193).
	 *
	 * @since 1.7.0
	 */
	public const string PRESETS_COUNT = 'kit_presets_count';

	/**
	 * A width guide's row names a deck width outside 5 to 12 in (#114).
	 *
	 * @since 1.2.0
	 */
	public const string GUIDE_WIDTH = 'width_guide_width_range';

	/**
	 * A width guide names a shoe size twice (#114).
	 *
	 * @since 1.2.0
	 */
	public const string GUIDE_SHOE_TWICE = 'width_guide_shoe_twice';

	/**
	 * A wheel guide's row names a wheel size outside 40 to 90 mm (#134).
	 *
	 * @since 1.3.0
	 */
	public const string WHEEL_SIZE = 'wheel_guide_size_range';

	/**
	 * The assembly time is not a count of business days or a range of them, the fewer first (#142).
	 *
	 * @since 1.2.0
	 */
	public const string LEAD_DAYS_FORM = 'settings_lead_days_form';

	/**
	 * The assembly time names more than 60 business days (#142).
	 *
	 * @since 1.2.0
	 */
	public const string LEAD_DAYS_RANGE = 'settings_lead_days_range';

	/**
	 * A document the domain read and its schema still refused. The schemas and the domain agree
	 * (`KitSchemasTest`), so this is a guard and not a path a person should meet.
	 *
	 * @since 0.4.0
	 */
	public const string SCHEMA = 'document_schema';

	/**
	 * Presets were sent for a kit that has no slots that read, stored or sent.
	 *
	 * @since 0.4.0
	 */
	public const string NO_SLOTS = 'presets_without_slots';

	/**
	 * The slots sent would be saved beside presets that are not being saved with them, and a stored preset names
	 * a slot they leave out, or leaves empty one a build must now have.
	 *
	 * @since 0.4.0
	 */
	public const string LEAVE_PRESETS = 'slots_leave_presets';

	/**
	 * A preset names a part its slot does not take, or one the rules block beside the preset's other parts.
	 *
	 * @since 0.4.0
	 */
	public const string NOT_IN_SLOT = 'preset_part_not_in_slot';
	public const string BLOCKED     = 'preset_part_blocked';

	/**
	 * A note, not a refusal: parts in a slot that takes more than one unit have no set size, so R7 cannot say how
	 * many a build takes and they are not offered (D-062).
	 *
	 * @since 0.4.0
	 */
	public const string SET_SIZE = 'set_size_missing';

	/**
	 * The settings name a Builder page the tab does not offer: not a published page that holds the kit's Builder
	 * block, nor the one the kit has (1.2.0, #113).
	 *
	 * @since 1.2.0
	 */
	public const string BUILDER_PAGE = 'layout_builder_page_not_offered';

	/**
	 * The settings field a problem's path is in: its key before the first "." or "[", "width_guide" for
	 * "width_guide.rows[0].from" (D-385). The editor refuses that field alone, and the Build tab names it.
	 *
	 * @since 1.2.0 On `KitEditor` until 1.6.0, where it stays for the update's request.
	 *
	 * @param string $path A problem's path in the settings.
	 */
	public static function fieldOf( string $path ): string {
		return (string) preg_replace( '/[.\[].*\z/s', '', $path );
	}
}
