<?php
/**
 * Plugin Name: Creative Skateboard Builder e2e admin kit
 * Description: Test fixture, mapped as a must-use plugin by .wp-env.json: loads the admin kit's fixture page from its own folder, admin-kit/, which a sibling plugin copies whole (docs/ADMIN-KIT.md, "Tests to copy"). WordPress loads only the must-use plugins at the folder's top. Never shipped.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test fixture outside the plugin.

require __DIR__ . '/admin-kit/fixture-page.php';
