<?php
/**
 * Where the Builder block's sidebar links to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Controls;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The block's sidebar links to the chosen kit's features on its Build tab and to the shop's defaults (D-2492), each at
 * its first switch. The controls' IDs are the server's, made where the two forms draw them, so they are handed to the
 * block's editor script before it runs rather than written in it again (the 1.10.0 cohesion review's COH-T-9, D-3105),
 * and from 1.11.0 the kits' product types with them, which the block's kit chooser searches for (ALL-H-2, D-3348).
 * `BuilderHooks` hooks it, so no hookable more is built at boot.
 *
 * @since 1.10.0
 */
final class BlockLinks {

	/**
	 * The global the block's editor script reads the IDs from.
	 *
	 * @since 1.10.0
	 */
	public const string GLOBAL = 'cbuildBlockLinks';

	/**
	 * Hand the IDs to the block's editor script, where it is registered.
	 *
	 * @since 1.10.0
	 */
	public static function hand(): void {
		$handle = generate_block_asset_handle( Options::BLOCK, 'editorScript' );
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}
		wp_add_inline_script( $handle, sprintf( 'var %s = %s;', self::GLOBAL, wp_json_encode( self::ids() ) ), 'before' );
	}

	/**
	 * The two controls' IDs, the kit's first feature on its Build tab and the shop's default for it, and the kits'
	 * product types, which the block's kit chooser searches the Store API for (ALL-H-2, D-3348).
	 *
	 * @return array{kit: string, shop: string, types: list<string>}
	 */
	private static function ids(): array {
		return array(
			'kit'   => Cards::at( 'settings.' . SettingsKeys::START_BUTTON ),
			'shop'  => Controls::term( ShopSwitches::FIELD . SettingsKeys::START_BUTTON ),
			'types' => Options::productTypes(),
		);
	}
}
