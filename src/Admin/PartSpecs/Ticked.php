<?php
/**
 * A box ticked on the part's panel.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A box on the part's panel posts `1` when ticked and nothing when not. The "not offered", "takes a graphic" and
 * "mixed pack" boxes each read it from the post by the same test (the 1.9.0 release audit's COH-B2-7, D-2348).
 *
 * @since 1.9.0
 */
final class Ticked {

	/**
	 * What a ticked box posts.
	 *
	 * @since 1.9.0
	 */
	public const string ON = '1';

	/**
	 * Whether what a box posted, unslashed, says it was ticked.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $sent What the box posted, or null.
	 */
	public static function sent( mixed $sent ): bool {
		return is_string( $sent ) && self::ON === sanitize_text_field( $sent );
	}
}
