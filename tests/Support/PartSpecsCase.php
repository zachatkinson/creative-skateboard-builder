<?php
/**
 * The Part specs panel's tests, drawn and saved as the product screen draws and saves them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Support\Options;

/**
 * The fixture the panel's two tests share, as `BuildTabCase` is the Build tab's (the whole-tests read's T3-8): WooCommerce's
 * meta box errors cleared, what the panel's fields sent taken back, and a maker's chart. The panel itself is drawn
 * through `PartSpecsPanels`, which each test uses, as its methods are the test's own.
 *
 * Its name leaves out "TestCase" on purpose, as `BuildTabCase`'s does: tools/focused.sh skips a `*TestCase.php` file
 * when it looks for the classes that use a changed class.
 */
abstract class PartSpecsCase extends IntegrationTestCase {

	/**
	 * The specs of a chart's first size, 149, where a test gives none.
	 */
	protected const array FIRST = array(
		'axle_width'   => '8.5',
		'truck_height' => '55',
	);

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-meta-boxes.php';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_specs'], $_POST['cbuild_spec_table'], $_POST['cbuild_variation_specs'], $_POST['cbuild_variation_spec_table'], $_POST['cbuild_not_offered'], $_POST['cbuild_rank'], $_POST['cbuild_layer'], $_POST['product-type'], $GLOBALS['product_object'] );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		delete_option( 'woocommerce_price_decimal_sep' );
		delete_option( Options::SETTINGS );
		parent::tear_down();
	}

	/**
	 * A maker's chart with two sizes, 149 and 159.
	 *
	 * @param string                $name  The maker.
	 * @param array<string, string> $first The specs of size 149.
	 */
	protected function chart( string $name = 'Independent', array $first = self::FIRST ): int {
		return $this->service( SpecTables::class )->create(
			$name,
			SpecTable::read(
				array(
					array(
						'size'  => '149',
						'specs' => $first,
					),
					array(
						'size'  => '159',
						'specs' => array( 'axle_width' => '8.75' ),
					),
				)
			)
		);
	}
}
