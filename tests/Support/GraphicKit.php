<?php
/**
 * A kit whose Your own graphic switch is on, for the upload's tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;

/**
 * An upload names the kit it is for, and is taken only where that kit's switch is on (D-2220).
 */
trait GraphicKit {

	/**
	 * A kit, published, holding its settings with the switch on or off: all the upload reads of a kit. A kit product,
	 * since one a visitor can't see takes no upload (SEC-6, D-2282).
	 *
	 * @param bool   $on     Whether the switch is on.
	 * @param string $status Its status.
	 */
	protected static function graphicKit( bool $on = true, string $status = 'publish' ): int {
		$kit = new KitProduct();
		$kit->set_name( 'A kit that offers a graphic' );
		$kit->set_status( $status );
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
