<?php
/**
 * The log port.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where failures go: WooCommerce's log under the source `creative-skateboard-builder` in the shop
 * (Adapter\WooCommerceLogger), a list in tests. The levels are PSR-3's, which WooCommerce shares. Messages are
 * plain English for the log, never shown to a shopper, and carry no personal data (docs/PRIVACY.md). The plugin
 * logs at three of PSR-3's levels; another comes back, one line, when code first logs at it (D-1444).
 */
interface Logger {

	public const string ERROR   = 'error';
	public const string WARNING = 'warning';
	public const string INFO    = 'info';

	/**
	 * Write one line.
	 *
	 * @since 0.1.0
	 *
	 * @param string               $level   One of the level constants.
	 * @param string               $message The line.
	 * @param array<string, mixed> $context Values worth keeping beside it.
	 */
	public function log( string $level, string $message, array $context = array() ): void;

	/**
	 * Write one line, at most once an hour for a key: for a failure every request would meet again, which would
	 * otherwise fill the log with the one line.
	 *
	 * @since 0.4.0
	 *
	 * @param string               $key     What failed, such as `kit_unread_12`: letters, digits and underscores.
	 * @param string               $level   One of the level constants.
	 * @param string               $message The line.
	 * @param array<string, mixed> $context Values worth keeping beside it.
	 */
	public function hourly( string $key, string $level, string $message, array $context = array() ): void;
}
