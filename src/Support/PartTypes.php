<?php
/**
 * The post types a part has.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part is a WooCommerce product or a variation. The two types were written in five files, the cards', the index's,
 * the specs' and the charts' queries (the 1.14.0 audit's SRV-11, D-4158); each reads them here.
 *
 * @since 1.14.0
 */
final class PartTypes {

	/**
	 * The post types a part has.
	 *
	 * @since 1.14.0
	 */
	public const array ALL = array( 'product', 'product_variation' );
}
