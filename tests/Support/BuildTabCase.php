<?php
/**
 * A kit's Build tab, drawn and saved as wp-admin draws and saves it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTabHooks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;

/**
 * The fixture the Build tab's integration tests share (D-3466): WooCommerce's meta box errors cleared, the tab's
 * hooks, a user of each role, the tab's panel drawn for a product, a whole form to send and the helpers that read
 * what was stored and the notices said.
 *
 * Its name leaves out "TestCase" on purpose: tools/focused.sh skips a `*TestCase.php` file when it looks for the
 * classes that use a changed class, and this one's tests are the tab's.
 */
abstract class BuildTabCase extends IntegrationTestCase {

	use BuilderPages;

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-meta-boxes.php';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
	}

	public function tear_down(): void {
		unset( $_POST[ BuildTab::FIELD ], $GLOBALS['product_object'] );
		remove_all_filters( 'redirect_post_location' );
		remove_all_filters( 'post_updated_messages' );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		delete_option( 'woocommerce_price_decimal_sep' );
		parent::tear_down();
	}

	protected function hooks(): BuildTabHooks {
		$tab = ( new BuildTab( $this->service( KitEditor::class ), $this->service( ShopSettings::class ) ) )->withPlace( $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) );
		return new BuildTabHooks( static fn(): BuildTab => $tab );
	}

	/**
	 * The tab's panel as drawn for this product.
	 *
	 * @param \WC_Product $product The product on the screen.
	 */
	protected function panel( \WC_Product $product ): string {
		// As a later request: nothing of the product in memory. Not a flush of the whole cache, which on a site with a
		// persistent one would take what the person typed with it.
		clean_post_cache( $product->get_id() );
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->panel();
		return (string) ob_get_clean();
	}

	/**
	 * The fixtures' slots as the tab's slot fields send them.
	 *
	 * @return list<array<string, string>>
	 */
	protected static function sentSlots(): array {
		$slots = array();
		foreach ( KitDocuments::slots()['slots'] as $slot ) {
			$slots[] = array(
				'key'   => $slot['key'],
				'label' => $slot['label'],
				'units' => (string) $slot['units'],
			) + ( $slot['required'] ? array( 'required' => '1' ) : array() );
		}
		return $slots;
	}

	/**
	 * The tab's fields as a browser sends the fixtures' kit, with these in place of its sections.
	 *
	 * @param array<string, mixed> $over Sections to send in place of the fixtures'.
	 * @return array<string, mixed>
	 */
	protected static function form( array $over = array() ): array {
		$slots = self::sentSlots();
		$on = array( 'enabled' => '1' );
		return $over + array(
			'slots'    => $slots,
			'rules'    => array(
				'r1' => $on + array(
					'range_tolerance' => '0',
					'axle_fit'        => '0.25',
					'axle_warn'       => '0.5',
				),
				'r2' => $on,
				'r3' => $on + array(
					'limits' => array(
						'low'  => '53',
						'mid'  => '56',
						'high' => '56',
					),
					'risers' => array(
						array(
							'over'  => '2',
							'riser' => '1/4',
						),
						array(
							'over'  => '6',
							'riser' => '0.5',
						),
						array(
							'over'  => '',
							'riser' => '',
						),
					),
				),
				'r4' => $on,
				'r5' => $on,
				'r6' => $on + array( 'check_length' => '1' ),
			),
			'presets'  => array(
				array(
					'name'        => '',
					'description' => '',
				),
			),
			'assembly' => array(
				'default_on'     => '1',
				'fee'            => '0',
				'lead_time'      => '',
				'returns_notice' => '',
			),
			'picture'  => array(
				'layers'    => array(
					'deck'   => '1',
					'grip'   => '2',
					'trucks' => '3',
					'wheels' => '4',
				),
				'wheelbase' => '',
			),
			'layout'   => array(
				'stage_side'   => 'left',
				'board_size'   => 'large',
				'search'       => 'creative_search',
				// Ticked, as the tab shows it on a kit saved before 1.1.0 (#104).
				'show_presets' => '1',
			),
			// The settings from 1.2.0, in a document of their own (D-354).
			'settings' => array(
				// Ticked, as the tab shows it on a kit saved before 1.2.0 (#115).
				'start_button' => '1',
				// The kit's own page, as the tab shows it on a kit saved before 1.2.0 (#113).
				'builder_page' => '',
				// Empty, as the tab shows it on a kit saved before 1.2.0 (#142).
				'lead_days'    => '',
			),
		);
	}

	/**
	 * Send the tab as the browser does and let WooCommerce's hook save it, then write the product.
	 *
	 * @param \WC_Product          $product The product being saved.
	 * @param array<string, mixed> $sent    The tab's fields.
	 * @param bool                 $whole   Whether the panel's last field arrived.
	 */
	protected function send( \WC_Product $product, array $sent, bool $whole = true ): void {
		$_POST[ BuildTab::FIELD ] = wp_slash( $whole ? $sent + array( BuildTab::END => '1' ) : $sent );
		$this->hooks()->save( $product );
		$product->save();
	}

	/**
	 * The kit's documents as a later request reads them, by meta key.
	 *
	 * @param int $id The kit's ID.
	 * @return array<string, array<string, mixed>|null>
	 */
	protected static function stored( int $id ): array {
		clean_post_cache( $id );
		$kit = wc_get_product( $id );
		self::assertInstanceOf( KitProduct::class, $kit );
		return $kit->documents();
	}

	/**
	 * Save the kit through WooCommerce's own product save, as the product screen posts it, with this nonce or none
	 * (the 1.13.0 audit's T1-11).
	 *
	 * @param \WC_Product           $kit   The kit.
	 * @param array<string, mixed>  $sent  The tab's fields.
	 * @param string|null           $nonce The product screen's nonce, or null for none.
	 * @param array<string, string> $more  The screen's other fields.
	 */
	protected static function savedByWooCommerce( \WC_Product $kit, array $sent, ?string $nonce, array $more = array() ): void {
		( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->setValue( null, false );
		$_POST = $more + array(
			'post_ID'       => (string) $kit->get_id(),
			BuildTab::FIELD => wp_slash( $sent + array( BuildTab::END => '1' ) ),
		) + ( null === $nonce ? array() : array( 'woocommerce_meta_nonce' => $nonce ) );
		( new \WC_Admin_Meta_Boxes() )->save_meta_boxes( $kit->get_id(), get_post( $kit->get_id() ) );
	}

	/**
	 * The kit as the plugin reads it, or null where it reads none (the 1.13.0 audit's T1-10: written out nineteen times).
	 *
	 * @param int $kit The kit's ID.
	 */
	protected function read( int $kit ): ?Kit {
		return $this->service( Kits::class )->kit( $kit );
	}

	/**
	 * The notices WooCommerce will print after the save.
	 *
	 * @return list<string>
	 */
	protected static function notices(): array {
		return array_values( \WC_Admin_Meta_Boxes::$meta_box_errors );
	}
}
