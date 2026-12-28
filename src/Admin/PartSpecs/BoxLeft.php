<?php
/**
 * Whether a save leaves a box of the part's panel as it is.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A box not ticked sends nothing, so on a form that held it, it is unticked, and a save of no such form leaves it. The
 * "not offered" and "takes a graphic" boxes each wrote that test and its sentence (the 1.14.0 audit's ADM-310). A class
 * of its own, as `Ticked` is 1.9.0's (D-1351).
 *
 * @since 1.14.0
 */
final class BoxLeft {

	/**
	 * Whether the box is left as it is: its form was not sent and it sent nothing, as another plugin's save of the
	 * product is.
	 *
	 * @since 1.14.0
	 *
	 * @param bool  $form Whether the form the box is on was sent.
	 * @param mixed $sent What the box sent, unslashed, or null.
	 */
	public static function of( bool $form, mixed $sent ): bool {
		return ! $form && null === $sent;
	}
}
