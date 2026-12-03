<?php
/**
 * The customer's order hooks, under the name 1.6.0 built them by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * 1.6.0's container builds `new Order\EmailHooks( ... )` and registers it (`src/Container.php:347` at v1.6.0), and its
 * code may run on this release's classes in the update's request (D-208, D-1450). The class is CustomerOrderHooks
 * since 1.7.0 (C-98); this name is the same class, and goes once the previous release is 1.7.0.
 */
class_alias( CustomerOrderHooks::class, __NAMESPACE__ . '\\EmailHooks' );
