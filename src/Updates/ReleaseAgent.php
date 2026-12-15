<?php
/**
 * The user agent the update requests send.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress's default user agent names the site (wp-includes/class-wp-http.php:211). The manifest's request and the
 * package's download name only the plugin, and both read it here (D-1760).
 *
 * @since 1.7.0
 */
final class ReleaseAgent {

	/**
	 * The user agent: the plugin's name and version.
	 *
	 * @since 1.7.0
	 */
	public const string NAME = 'Creative Skateboard Builder/' . CBUILD_VERSION;
}
