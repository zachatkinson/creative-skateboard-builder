<?php
/**
 * The link to the Catalogue check.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The link to the Catalogue check that Site Health's tests give where a part needs fixing: one place, as `SiteHealth`
 * and its verdicts share it (the 1.10.0 audit's ALL-G-3).
 *
 * @since 1.11.0
 */
final class CheckLink {

	/**
	 * The link to the Catalogue check, where each test's findings are listed and fixed (the 1.6.0 audit's S3-22).
	 *
	 * @since 1.11.0
	 */
	public static function html(): string {
		return sprintf( '<a href="%s">%s</a>', esc_url( CheckScreen::url() ), esc_html__( 'Open the Catalogue check', 'creative-skateboard-builder' ) );
	}
}
