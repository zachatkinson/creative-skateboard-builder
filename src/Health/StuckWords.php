<?php
/**
 * What Site Health says of a data update that keeps failing.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The background jobs test's note on a data update that has failed twice or more (D-2035). It said the log held each
 * failure's reason, but the log holds the step and the error's class and code alone (D-1111): the reason, the error's
 * message, is kept only in the step's stored state, `cbuild_migrations`. So the note says it, and says what the log
 * holds (the 1.14.0 rotation read's ROT-A-501, D-4182). Site Health shows it only to who may view Site Health, and
 * prints it as text.
 *
 * @since 1.14.0
 */
final class StuckWords {

	/**
	 * The note, with the last failure's message where the step kept one.
	 *
	 * @since 1.14.0
	 *
	 * @param string $error The last failure's message, '' where none was kept.
	 */
	public static function said( string $error ): string {
		/* translators: %s: the log's source, creative-skateboard-builder. */
		$logs = sprintf( __( 'WooCommerce > Status > Logs names each failure by its step and its kind of error, under %s.', 'creative-skateboard-builder' ), Options::LOG_SOURCE );
		$then = __( 'An update to the builder\'s data is tried again each hour until it finishes. Until then, the builder may show what it held before.', 'creative-skateboard-builder' );
		if ( '' === $error ) {
			/* translators: 1: that the update is tried again, and what the builder shows until then. 2: where the log is. */
			return sprintf( _x( '%1$s %2$s', 'a data update that keeps failing: its note, then where the log is', 'creative-skateboard-builder' ), $then, $logs );
		}
		/* translators: 1: that the update is tried again, and what the builder shows until then. 2: the last failure's message, as the update gave it. 3: where the log is. */
		return sprintf( __( '%1$s The last failure said: %2$s %3$s', 'creative-skateboard-builder' ), $then, $error, $logs );
	}
}
