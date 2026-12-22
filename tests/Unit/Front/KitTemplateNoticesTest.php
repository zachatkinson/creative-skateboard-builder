<?php
/**
 * The kit's block template prints the shop's notices before the builder.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F7-10: an add to cart the server refuses says why with `wc_add_notice()`, and WooCommerce's
 * own single product template prints the notices before the product. The kit's printed them after the builder, below
 * the fold of a long page.
 */
final class KitTemplateNoticesTest extends TestCase {

	public function test_the_notices_come_first_in_the_main_before_the_builder(): void {
		$template = (string) file_get_contents( dirname( __DIR__, 3 ) . '/templates/block/kit.php' );
		$main     = (int) strpos( $template, '<main' );
		$notices  = (int) strpos( $template, '<!-- wp:woocommerce/store-notices /-->' );
		$builder  = (int) strpos( $template, '<!-- wp:creative-skateboard-builder/builder' );
		self::assertGreaterThan( $main, $notices, 'inside the main' );
		self::assertLessThan( $builder, $notices, 'before the builder' );
	}
}
