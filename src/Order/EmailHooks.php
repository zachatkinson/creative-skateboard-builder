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
 * The class is CustomerOrderHooks since 1.7.0 (C-98); this name is the same class. No request reaches it: 1.6.0's
 * container registers EmailHooks in `Scope::Everywhere` (`src/Container.php:567` at v1.6.0), so `Plugin::boot()` loads
 * 1.6.0's own class in every request before any file is replaced, and the autoloader never reads this file then
 * (`loaded.json`). It stays only for the update checks, PreviousContainerTest and `tools/upgrade/graph.php`, which
 * build each of 1.6.0's services from this release's classes whatever a request had loaded, and read no
 * `boot-only.json` (D-1613). It goes when they do, or once the previous release is 1.7.0.
 */
class_alias( CustomerOrderHooks::class, __NAMESPACE__ . '\\EmailHooks' );
