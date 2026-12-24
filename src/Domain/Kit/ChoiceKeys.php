<?php
/**
 * The settings document's choices, named once for their reader and their writer.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The `_cbuild_settings` document's choices that are no switch, named once for `KitSettings`, which reads them, and
 * the kit editor's `SettingsDocument`, which writes them (the 1.14.0 audit's DOM-14), as `SettingsKeys` names the
 * switches (D-2335). The board's view is `ShopSwitches::BOARD`. A class of its own, as a release adds no constant to a
 * class the previous one shipped (D-1351).
 *
 * @since 1.14.0
 */
final class ChoiceKeys {

	/**
	 * Whether the shopper chooses assembly, or the shop does (`AssemblyChoice`).
	 *
	 * @since 1.14.0
	 */
	public const string ASSEMBLY = 'assembly';

	/**
	 * Where the 3D view opens (`ViewOpens`).
	 *
	 * @since 1.14.0
	 */
	public const string VIEW_OPENS = 'view_3d_opens';
}
