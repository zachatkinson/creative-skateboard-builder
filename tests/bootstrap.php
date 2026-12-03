<?php
/**
 * Unit test bootstrap: no WordPress loaded.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/tests/Support/fake-abspath/' );
}
if ( ! defined( 'CBUILD_VERSION' ) ) {
	define( 'CBUILD_VERSION', '0.2.0' );
}
// A plugin folder with nothing built in it, the same in every checkout and in CI's unit job, which builds nothing:
// an inline stylesheet or script reads as empty (`Support\Inline`), and a test of its rules reads its source.
if ( ! defined( 'CBUILD_PATH' ) ) {
	define( 'CBUILD_PATH', dirname( __DIR__ ) . '/tests/Support/unbuilt-plugin/' );
}

require_once __DIR__ . '/Support/wp-shims.php';
require_once __DIR__ . '/Support/no-mbstring.php';
