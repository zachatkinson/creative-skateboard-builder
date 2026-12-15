<?php
/**
 * The builder's script module printed before every other module on the page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * So the Interactivity API runs as part of the builder's module and the builder's store is there before the first
 * region is hydrated (#93, D-2080).
 *
 * The runtime hydrates on DOMContentLoaded, or at once where the page's navigation timing says the event has been
 * dispatched (WordPress 7.1.5, wp-includes/js/dist/script-modules/interactivity/index.js:1288, `onDOMReady`, called
 * at :3355). Firefox sometimes gives a `domContentLoadedEventStart` of 1 ms, not 0, before the event, and the
 * runtime then hydrates as soon as the first module that imports it runs: a theme's or WooCommerce's, in the head.
 * The builder's module, printed in the footer (wp-includes/blocks.php:212), ran after, and each of its
 * `data-wp-init` and `data-wp-watch` found no callback.
 *
 * Module scripts run in the order they are printed, each once its imports have loaded. With the builder's first,
 * the runtime runs in its graph, and the store is registered in the same job as the runtime ends, before
 * hydration's first `scheduler.yield()` returns. WordPress prints the queue in the order modules were enqueued
 * (class-wp-script-modules.php:537 and :564 in 7.2, D-2399), in the head for a block theme and in the footer for a
 * classic one, so the modules enqueued before the builder's are enqueued again after it, and the builder's goes in the
 * head. Every module still loads, and none runs before its turn.
 *
 * `PageHooks::storeFirst()` held this; the hook now calls it (the 1.11.0 release audit's D-15, D-3547).
 *
 * @since 1.11.0
 */
final class ModuleOrder {

	/**
	 * Put the builder's module first, where the page has it.
	 *
	 * @since 1.11.0
	 */
	public static function builderFirst(): void {
		$modules = wp_script_modules();
		$queue   = $modules->get_queue();
		$at      = array_search( BuilderPage::MODULE, $queue, true );
		if ( false === $at ) {
			return;
		}
		$modules->set_in_footer( BuilderPage::MODULE, false );
		foreach ( array_slice( $queue, 0, (int) $at ) as $before ) {
			wp_dequeue_script_module( $before );
			wp_enqueue_script_module( $before );
		}
	}
}
