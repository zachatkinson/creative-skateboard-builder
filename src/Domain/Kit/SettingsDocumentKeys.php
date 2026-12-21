<?php
/**
 * The keys of a kit's settings document that name a section or a value of their own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The stored kit-settings document's keys that `SettingsKeys` does not name: its sections and values beside the
 * switches, each read where the document is written or read, so a key is spelled once (the whole service read's
 * W2-15, D-3929). The form's field names, the views' keys and the order snapshot's keys share some spellings and are
 * other things, left out. A class of its own, as `SettingsKeys` and `KitSettings` are 1.12.0's (D-1612), modelled on
 * `CommonWidth::KEY`.
 *
 * @since 1.13.0
 */
final class SettingsDocumentKeys {

	/**
	 * The width guide's section (D-400).
	 *
	 * @since 1.13.0
	 */
	public const string WIDTH_GUIDE = 'width_guide';

	/**
	 * The wheel guide's section (#134).
	 *
	 * @since 1.13.0
	 */
	public const string WHEEL_GUIDE = 'wheel_guide';

	/**
	 * The Builder page's ID (#113).
	 *
	 * @since 1.13.0
	 */
	public const string BUILDER_PAGE = 'builder_page';

	/**
	 * The assembly time, in business days (#142).
	 *
	 * @since 1.13.0
	 */
	public const string LEAD_DAYS = 'lead_days';

	/**
	 * Each slot's question, by slot (D-652).
	 *
	 * @since 1.13.0
	 */
	public const string SLOT_QUESTIONS = 'slot_questions';
}
