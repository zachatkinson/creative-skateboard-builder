<?php
/**
 * The shoppers' graphics no order holds, as a query names them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A graphic no order holds is a private `cbuild_graphic` post with no parent (D-2220). `PostGraphics::unordered()`
 * counts by it and `tools/lane-reset.php` deletes by it, so the two cannot drift. A class of its own, since a release
 * adds no constant to a class the previous release shipped (D-1351; the 1.11.0 audit's ALL-I2-10, D-3520).
 *
 * @since 1.11.0
 */
final class UnorderedGraphics {

	/**
	 * The query's arguments that pick them out.
	 *
	 * @since 1.11.0
	 */
	public const array QUERY = array(
		'post_type'   => GraphicKeys::POST_TYPE,
		'post_status' => 'private',
		'post_parent' => 0,
	);
}
