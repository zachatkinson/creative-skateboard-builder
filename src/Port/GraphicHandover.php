<?php
/**
 * A visitor's graphics handed to their account.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives every graphic one owner has to another: a visitor's, owned by their session's token, to the account they sign
 * in to (#296, D-2739).
 *
 * @since 1.10.0
 */
interface GraphicHandover {

	/**
	 * Every graphic the first owner has becomes the second's. How many did.
	 *
	 * @since 1.10.0
	 *
	 * @param string $from The owner's key they have now.
	 * @param string $to   The owner's key they go to.
	 */
	public function give( string $from, string $to ): int;
}
