<?php
/**
 * The keys of a kit's layout document that its reader and its writer share.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The `_cbuild_layout` document's keys, named once for `KitLayout`, which reads them, and the kit editor's
 * `LayoutDocument`, which writes them (the 1.9.0 release audit's COH-A3, D-2335). A class of its own, as `KitLayout`
 * shipped in 1.8.0 takes no new constant (D-1612).
 *
 * @since 1.9.0
 */
final class LayoutKeys {

	/**
	 * The side the stage takes on a desktop.
	 *
	 * @since 1.9.0
	 */
	public const string STAGE_SIDE = 'stage_side';

	/**
	 * How much of the width the board takes.
	 *
	 * @since 1.9.0
	 */
	public const string BOARD_SIZE = 'board_size';

	/**
	 * Which search the steps use.
	 *
	 * @since 1.9.0
	 */
	public const string SEARCH = 'search';

	/**
	 * How the board moves (1.1.0).
	 *
	 * @since 1.9.0
	 */
	public const string MOTION = 'motion';

	/**
	 * Whether the kit's ready builds are shown (1.1.0).
	 *
	 * @since 1.9.0
	 */
	public const string SHOW_PRESETS = 'show_presets';

	/**
	 * The choices, each one of its own enum's values.
	 *
	 * @since 1.9.0
	 */
	public const array CHOICES = array( self::STAGE_SIDE, self::BOARD_SIZE, self::SEARCH, self::MOTION );
}
