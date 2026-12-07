<?php
/**
 * A graphic that could not be recorded.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thrown by `GraphicStore::add()` when the record could not be written, so the upload removes the file it saved.
 *
 * @since 1.9.0
 */
final class GraphicNotKept extends RuntimeException {}
