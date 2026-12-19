<?php
/**
 * What My builds is called.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The name of the saved builds' page, in the account's menu, as its title and as its address's field: written once,
 * where it was written four times (the 1.12.0 release audit's DRY finding 11, D-3730).
 *
 * @since 1.12.0
 */
final class MyBuildsName {

	/**
	 * The name, in the shop's language.
	 *
	 * @since 1.12.0
	 */
	public static function text(): string {
		return __( 'My builds', 'creative-skateboard-builder' );
	}
}
