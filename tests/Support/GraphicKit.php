<?php
/**
 * A kit whose Your own graphic switch is on, for the upload's tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product_Simple;

/**
 * An upload names the kit it is for, and is taken only where that kit's switch is on (D-2220).
 */
trait GraphicKit {

	/**
	 * A product holding a kit's settings with the switch on or off: all the upload reads of a kit.
	 *
	 * @param bool $on Whether the switch is on.
	 */
	protected static function graphicKit( bool $on = true ): int {
		$kit = new WC_Product_Simple();
		$kit->set_name( 'A kit that offers a graphic' );
		$kit->set_status( 'publish' );
		$kit->update_meta_data(
			Options::META_KIT_SETTINGS,
			(string) wp_json_encode(
				array(
					'schema_version' => 1,
					'own_graphic'    => $on,
				)
			)
		);
		return $kit->save();
	}
}
