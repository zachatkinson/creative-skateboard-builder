<?php
/**
 * Whether the site's key is the one the graphics' folder was stored under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The day's sweep and Site Health ask whether the site's key is the folder's (A4's lane audit, F2, D-2705), and staff
 * may make it so (D-2715). The folder answers through `GraphicStems`, beside `GraphicFiles`, which 1.9.0 shipped and
 * which gains no member, so the question is asked through the port typed to it (D-1351). One job, apart from
 * `GraphicStemsFound`'s (the lane audit of A4's fixes, should-fix 5, D-2716).
 *
 * @since 1.10.0
 */
final class NameKeyHolds {

	/**
	 * Whether the site's key is the one the folder's files were stored under: true for 1.9.0's folder, which keeps no
	 * key.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFiles $files The graphics' folder.
	 */
	public static function of( GraphicFiles $files ): bool {
		return ! $files instanceof GraphicStems || self::held( $files );
	}

	/**
	 * Mark the folder with the site's key, as staff choose to use it: whether it was marked. 1.9.0's folder is never.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFiles $files The graphics' folder.
	 */
	public static function adopted( GraphicFiles $files ): bool {
		return $files instanceof GraphicStems && self::marked( $files );
	}

	/**
	 * Through the port that has it (D-1351).
	 *
	 * @param GraphicStems $stems The folder.
	 */
	private static function held( GraphicStems $stems ): bool {
		return $stems->keyHolds();
	}

	/**
	 * Through the port that has it (D-1351).
	 *
	 * @param GraphicStems $stems The folder.
	 */
	private static function marked( GraphicStems $stems ): bool {
		return $stems->adopt();
	}
}
