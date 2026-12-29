<?php
/**
 * The globals the plugin reads: WordPress's and WooCommerce's own, where their hooks pass nothing.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 rotation read's ROT-F-203 (D-4216): docs/STANDARDS.md and docs/AUDIT.md say no globals, and the code
 * reads five, each the object WordPress or WooCommerce gives a hook that passes it nothing. Each is listed here with
 * the hook it serves, so a sixth, or one moved, fails until it is decided. It reads `global` statements; `$GLOBALS`
 * is gate 1's and the static-state test's.
 */
final class PageGlobalsTest extends TestCase {

	/**
	 * Each file's `global` statements' names.
	 */
	private const array DECIDED = array(
		// WooCommerce's `woocommerce_<type>_add_to_cart` and the classic theme's summary hooks pass no product.
		'Front/PageHooks.php'       => array( 'product' ),
		// `admin_enqueue_scripts` passes the screen's hook name, not its post; WooCommerce's product data panels pass
		// nothing and set `$product_object` for them (woocommerce/includes/admin/meta-boxes/class-wc-meta-box-product-data.php).
		'Admin/BuildTab.php'        => array( 'post', 'product_object' ),
		'Admin/PartSpecsPanel.php'  => array( 'product_object' ),
		// The update's stop takes the previous release's hooks off WordPress's own table, which no API lists by callback.
		'Plugin.php'                => array( 'wp_filter' ),
	);

	public function test_only_the_decided_globals_are_read(): void {
		$found = array();
		foreach ( SourceCode::files() as $file ) {
			$tokens = \PhpToken::tokenize( (string) file_get_contents( SourceCode::path( $file ) ) );
			foreach ( $tokens as $at => $token ) {
				if ( ! $token->is( T_GLOBAL ) ) {
					continue;
				}
				for ( $next = $at + 1; isset( $tokens[ $next ] ) && ';' !== $tokens[ $next ]->text; ++$next ) {
					if ( $tokens[ $next ]->is( T_VARIABLE ) && '$wpdb' !== $tokens[ $next ]->text ) {
						$found[ substr( $file, 4 ) ][] = substr( $tokens[ $next ]->text, 1 );
					}
				}
			}
		}
		ksort( $found );
		$decided = self::DECIDED;
		ksort( $decided );
		self::assertSame( $decided, array_map( static fn( array $names ): array => array_values( array_unique( $names ) ), $found ), 'A global WordPress or WooCommerce sets for a hook that passes nothing is read only as D-4216 lists it; any other is a defect (docs/STANDARDS.md: No globals).' );
	}
}
