<?php
/**
 * An image plugin's own Imagick editor, in the place of WordPress's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use WP_Image_Editor_Imagick;

require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
require_once ABSPATH . WPINC . '/class-wp-image-editor-imagick.php';

/**
 * WordPress's Imagick editor, extended and nothing changed: what an image plugin puts in `wp_image_editors` in place of
 * WordPress's own, as Interim Fixes for WP Core's `IFWC_GD_Editor` does on the demo (Cowork's 1.9.0 review, #294).
 */
final class OwnImagickEditor extends WP_Image_Editor_Imagick {}
