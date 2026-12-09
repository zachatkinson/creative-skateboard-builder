<?php
/**
 * The keys of a kit's settings document that its reader and its writer share.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The `_cbuild_settings` document's switches, named once for `KitSettings`, which reads them, and the kit editor's
 * `SettingsDocument`, which writes them (the 1.9.0 release audit's COH-A3, D-2335). A class of its own, as
 * `KitSettings` shipped in 1.8.0 takes no new constant (D-1612).
 *
 * @since 1.9.0
 */
final class SettingsKeys {

	/**
	 * Show "Build a complete with this deck" on its parts' pages (#115).
	 *
	 * @since 1.9.0
	 */
	public const string START_BUTTON = 'start_button';

	/**
	 * Smart swaps (#135, D-397).
	 *
	 * @since 1.9.0
	 */
	public const string SWAPS = 'swaps';

	/**
	 * Help me choose (1.3.0, D-409).
	 *
	 * @since 1.9.0
	 */
	public const string GUIDE = 'guide';

	/**
	 * The cards' picks (1.3.0, D-409).
	 *
	 * @since 1.9.0
	 */
	public const string PICKS = 'picks';

	/**
	 * The cards' ratings (1.3.0, D-409).
	 *
	 * @since 1.9.0
	 */
	public const string RATINGS = 'ratings';

	/**
	 * The 3D view (1.4.0, D-474), which a rollback to 1.4.0 reads beside the board's view.
	 *
	 * @since 1.9.0
	 */
	public const string VIEW_3D = 'view_3d';

	/**
	 * The 3D view's tricks (1.4.0, D-474).
	 *
	 * @since 1.9.0
	 */
	public const string TRICKS = 'tricks';

	/**
	 * See it at real size (1.6.0, D-909).
	 *
	 * @since 1.9.0
	 */
	public const string AR = 'ar';

	/**
	 * Save build (1.5.0, D-650).
	 *
	 * @since 1.9.0
	 */
	public const string SAVE_BUILD = 'save_build';

	/**
	 * The build's link (1.5.0, D-650).
	 *
	 * @since 1.9.0
	 */
	public const string BUILD_LINK = 'build_link';

	/**
	 * The boxes the tab sends 0 for unticked, each on where the document leaves it out but the 3D view, which is off.
	 *
	 * @since 1.9.0
	 */
	public const array BOXES = array( self::SWAPS, self::GUIDE, self::PICKS, self::RATINGS, self::VIEW_3D, self::TRICKS, self::AR, self::SAVE_BUILD, self::BUILD_LINK );
}
