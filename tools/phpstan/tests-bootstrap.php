<?php
/**
 * The integration side's analysis (phpstan-tests.neon, D-4020): PHPUnit 9.6 and the Yoast polyfills from
 * tools/integration/, as the suite runs on them, and the constants the main file defines.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

require_once __DIR__ . '/../integration/vendor/autoload.php';
require_once __DIR__ . '/../phpstan-bootstrap.php';
