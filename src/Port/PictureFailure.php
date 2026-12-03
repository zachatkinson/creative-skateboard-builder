<?php
/**
 * The last picture that could not be drawn.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Why the last picture could not be drawn, kept until one is, for Site Health (the 1.6.0 audit's S12-2). A port of
 * its own beside `PictureFiles`, which 1.6.0's has without these, and a request that began on 1.6.0 can hold that
 * port's adapter (D-1352).
 *
 * @since 1.7.0
 */
interface PictureFailure {

	/**
	 * Why the last picture could not be drawn, one of `PictureFiles`' reasons, or an empty string once one is drawn.
	 *
	 * @since 1.7.0
	 */
	public function failure(): string;

	/**
	 * Keeps why a picture could not be drawn, or, with an empty string, that one was drawn.
	 *
	 * @since 1.7.0
	 *
	 * @param string $reason One of `PictureFiles`' reasons, or an empty string.
	 */
	public function failed( string $reason ): void;
}
