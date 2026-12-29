<?php
/**
 * Whether this request is a POST.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The request's method read once: My builds' forms (`Front\SavedBuildForms`) and the plain graphic form emptied by PHP
 * (`Front\OverflowedUpload`) each wrote the line (the 1.14.0 whole read's FRT-211).
 *
 * @since 1.14.0
 */
final class PostRequest {

	/**
	 * Whether this request is a POST.
	 *
	 * @since 1.14.0
	 */
	public static function is(): bool {
		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
	}
}
