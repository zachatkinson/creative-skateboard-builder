<?php
/**
 * The Part specs panel, on real WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\PartMeta;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Chart;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelLookups;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Port\SpecSource;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Scope;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec, Admin, Part specs: a panel on simple products and inside each variation; each field with its unit, taking
 * the shop's decimal separator or a fraction; a value from somewhere else shown with where it comes from; saved with
 * the product's own save, by who may edit products. Audit, Security and Accessibility.
 */
final class PartSpecsPanelTest extends IntegrationTestCase {

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-meta-boxes.php';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_specs'], $_POST['cbuild_spec_table'], $_POST['cbuild_variation_specs'], $_POST['cbuild_variation_spec_table'], $GLOBALS['product_object'] );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		delete_option( 'woocommerce_price_decimal_sep' );
		delete_option( Options::SETTINGS );
		parent::tear_down();
	}

	private ?PartSpecsHooks $hooks = null;

	/**
	 * The hooks with a panel of this test's own: a panel keeps the charts it read for the length of a request.
	 */
	private function hooks(): PartSpecsHooks {
		if ( null === $this->hooks ) {
			$panel       = ( new PartSpecsPanel( $this->service( SpecWriter::class ), $this->service( SpecIndexer::class ), $this->service( SpecTables::class ), $this->service( Kits::class ) ) )->withImages( $this->service( LayerImages::class ) );
			$this->hooks = new PartSpecsHooks( static fn(): PartSpecsPanel => $panel );
		}
		return $this->hooks;
	}

	/**
	 * A simple product with these fields of its own.
	 *
	 * @param array<string, string> $fields The fields.
	 */
	private static function simple( array $fields = array() ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Part' );
		$product->set_regular_price( '10' );
		if ( array() !== $fields ) {
			$product->update_meta_data( Options::META_SPECS, $fields );
		}
		$product->save();
		return $product;
	}

	/**
	 * A variable product and one variation of it.
	 *
	 * @param array<string, string> $fields The parent's own fields.
	 * @return array{0: \WC_Product_Variable, 1: \WC_Product_Variation}
	 */
	private static function variable( array $fields = array() ): array {
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Trucks' );
		if ( array() !== $fields ) {
			$parent->update_meta_data( Options::META_SPECS, $fields );
		}
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '30' );
		$variation->save();
		return array( $parent, $variation );
	}

	/**
	 * A variable product and a page of three variations of it, by ID.
	 *
	 * @return array{0: \WC_Product_Variable, 1: list<int>}
	 */
	private static function page(): array {
		[ $parent, $first ] = self::variable();
		$ids                = array( $first->get_id() );
		foreach ( array( '31', '32' ) as $price ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $parent->get_id() );
			$variation->set_regular_price( $price );
			$variation->save();
			$ids[] = $variation->get_id();
		}
		return array( $parent, $ids );
	}

	/**
	 * A maker's chart with two sizes.
	 *
	 * @param string $name The maker.
	 */
	private function chart( string $name = 'Independent' ): int {
		return $this->service( SpecTables::class )->create(
			$name,
			SpecTable::read(
				array(
					array(
						'size'  => '149',
						'specs' => array(
							'axle_width'   => '8.5',
							'truck_height' => '55',
						),
					),
					array(
						'size'  => '159',
						'specs' => array( 'axle_width' => '8.75' ),
					),
				)
			)
		);
	}

	/**
	 * The tab's panel as drawn for this product.
	 *
	 * @param \WC_Product $product The product on the screen.
	 */
	private function panel( \WC_Product $product ): string {
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->product();
		return (string) ob_get_clean();
	}

	/**
	 * A variation's fields as drawn.
	 *
	 * @param \WC_Product $variation The variation.
	 * @param int         $loop      Its row number.
	 */
	private function fields( \WC_Product $variation, int $loop = 0 ): string {
		ob_start();
		$this->hooks()->variation( $loop, array(), get_post( $variation->get_id() ) );
		return (string) ob_get_clean();
	}

	/**
	 * Send the tab's panel for this product, as WooCommerce's save does: the hook's callback, then the product's own save.
	 *
	 * @param \WC_Product   $product The product.
	 * @param array<mixed>  $specs   The fields.
	 * @param string|null   $chart   The chart field, null when it is not sent.
	 */
	private function send( \WC_Product $product, array $specs, ?string $chart = null ): \WC_Product {
		$_POST['cbuild_specs'] = wp_slash( $specs );
		if ( null !== $chart ) {
			$_POST['cbuild_spec_table'] = wp_slash( $chart );
		}
		$product = wc_get_product( $product->get_id() );
		$this->hooks()->saveProduct( $product );
		$product->save();
		return wc_get_product( $product->get_id() );
	}

	public function test_the_panel_hangs_on_woocommerces_hooks_in_the_admin_alone(): void {
		$built = static fn( array $scopes ): array => array_map( 'get_class', ( new Container() )->hookablesFor( ...$scopes ) );
		self::assertContains( PartSpecsHooks::class, $built( Scope::atBoot( true, false, false ) ) );
		self::assertNotContains( PartSpecsHooks::class, $built( Scope::atBoot( false, false, false ) ), 'a storefront request builds nothing of the panel' );

		$hooks = $this->service( PartSpecsHooks::class );
		$hooks->register();
		self::assertSame( 20, has_action( 'admin_enqueue_scripts', array( $hooks, 'styles' ) ), 'after WooCommerce registers its style sheet' );
		remove_action( 'admin_enqueue_scripts', array( $hooks, 'styles' ), 20 );
		foreach ( array( 'woocommerce_product_data_tabs' => 'tab', 'woocommerce_product_data_panels' => 'product', 'woocommerce_product_after_variable_attributes' => 'variation', 'woocommerce_admin_process_product_object' => 'saveProduct', 'woocommerce_admin_process_variation_object' => 'saveVariation' ) as $hook => $method ) {
			self::assertSame( 10, has_filter( $hook, array( $hooks, $method ) ), $hook );
			remove_filter( $hook, array( $hooks, $method ), 10 );
		}

		$tabs = $hooks->tab( array( 'general' => array() ) );
		self::assertSame( array( 'general', 'cbuild_specs' ), array_keys( $tabs ) );
		self::assertSame( 'Part specs', $tabs['cbuild_specs']['label'] );
		self::assertSame( 'cbuild_part_specs', $tabs['cbuild_specs']['target'] );
		self::assertSame( array( 'show_if_simple', 'show_if_variable' ), $tabs['cbuild_specs']['class'] );
		self::assertSame( 'not tabs', $hooks->tab( 'not tabs' ) );
	}

	public function test_the_groups_headings_are_styled_on_the_product_screen_and_nowhere_else(): void {
		wp_register_style( 'woocommerce_admin_styles', 'https://example.com/admin.css', array(), '1' );
		wp_register_script( 'wc-admin-variation-meta-boxes', 'https://example.com/meta-boxes.js', array(), '1', true );
		$added  = static fn(): string => implode( '', (array) wp_styles()->get_data( 'cbuild-part-specs', 'after' ) );
		$inline = static fn(): string => implode( '', (array) wp_scripts()->get_data( 'wc-admin-variation-meta-boxes', 'after' ) );

		// What the test registers and queues is taken back whatever fails: WordPress's test case keeps the process's
		// registrations (the 1.11.0 audit's ALL-L3-9).
		try {
			set_current_screen( 'dashboard' );
			$this->hooks()->styles();
			self::assertSame( '', $added() );
			self::assertFalse( wp_script_is( 'cbuild-part-specs', 'enqueued' ) );

			set_current_screen( 'product' );
			$this->hooks()->styles();
			self::assertStringContainsString( '.cbuild-part-specs summary{padding:8px 12px;', $added(), 'a target 34 pixels high' );
			self::assertStringContainsString( '.cbuild-layer__box{box-sizing:content-box;border:1px dashed #757575;background:repeating-conic-gradient(', $added(), 'the layer\'s preview, on a chequer' );
			// The Catalogue check's links open the tab, or the variation, they name: the built script, in the footer,
			// after the last of WooCommerce's product scripts, with the build's own version (D-086).
			self::assertTrue( wp_script_is( 'cbuild-part-specs', 'enqueued' ) );
			$script = wp_scripts()->registered['cbuild-part-specs'];
			$built  = require CBUILD_PATH . 'build/admin/part-specs.asset.php';
			self::assertSame( CBUILD_URL . 'build/admin/part-specs.js', $script->src );
			self::assertSame( array( 'jquery', 'wc-admin-variation-meta-boxes', 'media-views' ), array_slice( $script->deps, 0, 3 ), 'the Layer image field\'s button opens the media modal (0.7.0)' );
			self::assertNotContains( 'wp-components', $script->deps, 'left as it was registered (S3-31)' );
			self::assertContains( 'wp-components', wp_scripts()->registered['cbuild-admin-part-specs-form-needs']->deps, 'and what the admin kit it loads needs, before it (D-621)' );
			self::assertLessThan( array_search( 'cbuild-part-specs', wp_scripts()->queue, true ), array_search( 'cbuild-admin-part-specs-form-needs', wp_scripts()->queue, true ), 'enqueued first' );
			self::assertTrue( wp_style_is( KitAssets::STYLE, 'enqueued' ), 'with the kit\'s styles' );
			self::assertTrue( did_action( 'wp_enqueue_media' ) > 0, 'with its templates and settings' );
			self::assertSame( $built['version'], $script->ver );
			self::assertMatchesRegularExpression( '/^[0-9a-f]{20}$/', $script->ver );
			self::assertSame( 1, $script->extra['group'], 'in the footer' );
			self::assertSame( '', $inline(), 'no inline script (docs/STANDARDS.md: TypeScript)' );
			self::assertFileExists( CBUILD_PATH . 'build/admin/part-specs.js' );
		} finally {
			wp_dequeue_script( 'cbuild-part-specs' );
			wp_deregister_script( 'cbuild-part-specs' );
			wp_dequeue_script( 'cbuild-admin-part-specs-form-needs' );
			wp_deregister_script( 'cbuild-admin-part-specs-form-needs' );
			wp_dequeue_style( KitAssets::STYLE );
			wp_deregister_style( KitAssets::STYLE );
			wp_deregister_style( 'woocommerce_admin_styles' );
			wp_deregister_script( 'wc-admin-variation-meta-boxes' );
			set_current_screen( 'front' );
		}
	}

	public function test_the_panel_draws_every_spec_once_each_with_a_label_its_unit_and_the_parts_own_value(): void {
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$this->chart();
		$product = self::simple(
			array(
				'deck_width'       => '8.2500',
				'deck_length'      => '32.0000',
				'hole_pattern'     => 'new_school',
				'spacers_built_in' => '0',
				'set_size'         => '8',
			)
		);
		$panel = $this->panel( $product );

		$kit  = require CBUILD_PATH . 'build/admin/kit.asset.php';
		$form = require CBUILD_PATH . 'build/admin/part-specs-form.asset.php';
		self::assertStringContainsString( '<div id="cbuild_part_specs" class="panel woocommerce_options_panel hidden" data-cbuild-kit="' . esc_url( CBUILD_URL . 'build/admin/kit.js?ver=' . $kit['version'] ) . ' ' . esc_url( CBUILD_URL . 'build/admin/part-specs-form.js?ver=' . $form['version'] ) . '">', $panel, 'the tab\'s target, with the addresses of the kit\'s scripts its script loads once the tab is opened, the one the screens share first (D-621, D-681)' );
		foreach ( SpecKey::cases() as $key ) {
			$id = 'cbuild-spec-' . str_replace( '_', '-', $key->value );
			self::assertSame( 1, substr_count( $panel, '<label for="' . $id . '">' ), $key->value . ': a visible label' );
			self::assertSame( 1, substr_count( $panel, 'id="' . $id . '"' ), $key->value . ': for one control' );
			self::assertSame( 1, substr_count( $panel, 'name="cbuild_specs[' . $key->value . ']"' ), $key->value );
		}
		self::assertSame( 1, substr_count( $panel, '<label for="cbuild-spec-chart">Maker&#039;s chart and size</label>' ) );
		self::assertSame( 1, substr_count( $panel, 'name="cbuild_spec_table"' ) );
		self::assertStringContainsString( '<label for="cbuild-spec-deck-width">Deck width (in)</label>', $panel );
		self::assertStringContainsString( '<label for="cbuild-spec-truck-height">Truck height (mm)</label>', $panel );
		self::assertStringContainsString( '<label for="cbuild-spec-set-size">Number in a set</label>', $panel );

		self::assertMatchesRegularExpression( '/name="cbuild_specs\[deck_width\]"\s+value="8,25"/', $panel, 'no trailing zeros, the shop\'s separator' );
		self::assertMatchesRegularExpression( '/name="cbuild_specs\[deck_length\]"\s+value="32"/', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_specs\[wheelbase\]"\s+value=""/', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_specs\[set_size\]"\s+value="8"/', $panel );
		self::assertStringContainsString( '<option value="new_school"  selected=\'selected\'>New school</option>', $panel );
		self::assertStringContainsString( '<option value="0"  selected=\'selected\'>No</option>', $panel );
		self::assertSame( 6, substr_count( $panel, '<option value="">Not set</option>' ), 'three choices, two flags (spacers built in, and bearings included, D-246) and the bushings\' colour (D-2011)' );

		self::assertSame( 10, substr_count( $panel, '<details' ), 'a group per kind of part, the Picture (0.7.0) and the Rank (1.3.0)' );
		self::assertSame( 3, substr_count( $panel, '<details open>' ), 'open where the part has a value: deck, bearings and sets' );
		self::assertStringNotContainsString( '<fieldset', $panel, 'the tab names its panel; WooCommerce lays out a fieldset\'s labels differently' );
		self::assertStringContainsString( '<optgroup label="Independent">', $panel );
		self::assertStringContainsString( '<option value=""  selected=\'selected\'>None</option>', $panel );
		self::assertStringNotContainsString( 'Leave as it is', $panel );
		self::assertStringNotContainsString( 'In use:', $panel, 'every value in use is the part\'s own' );
	}

	// D-2011: the trucks' group ends with the bushings' colour, a list of its ten colours, and its save stores the
	// colour's value whatever its case and refuses one it is not, named, linked to its field, as any spec's.
	public function test_the_trucks_bushing_colour_is_a_list_its_save_stores_and_refuses_what_it_is_not(): void {
		$product = self::simple( array( 'bushing_colour' => 'red' ) );
		$panel   = $this->panel( $product );
		self::assertSame( 1, substr_count( $panel, '<label for="cbuild-spec-bushing-colour">Bushing colour</label>' ) );
		self::assertSame( 1, substr_count( $panel, 'name="cbuild_specs[bushing_colour]"' ) );
		self::assertStringContainsString( '<option value="red"  selected=\'selected\'>Red</option>', $panel );
		self::assertSame( 10, preg_match_all( '/<option value="(black|white|grey|red|orange|yellow|green|blue|purple|pink)"/', $panel ) );
		self::assertLessThan( strpos( $panel, 'cbuild-spec-bushing-colour' ), strpos( $panel, 'cbuild-spec-axle-diameter' ), 'the trucks\' last field' );

		$this->signedInAs( 'shop_manager' );
		$saved = $this->send( $product, array( 'bushing_colour' => ' Blue ' ) );
		self::assertSame( array( 'bushing_colour' => 'blue' ), $saved->get_meta( Options::META_SPECS, true ) );
		$saved = $this->send( $product, array( 'bushing_colour' => 'teal' ) );
		self::assertSame( array( 'bushing_colour' => 'blue' ), $saved->get_meta( Options::META_SPECS, true ), 'kept as it was' );
		self::assertSame( array( '<a href="#cbuild-spec-bushing-colour">Bushing colour was not saved: &quot;teal&quot; is not a value this field takes. Use one of the choices it offers.</a>' ), \WC_Admin_Meta_Boxes::$meta_box_errors );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		self::assertSame( '', $this->send( $product, array( 'bushing_colour' => '' ) )->get_meta( Options::META_SPECS, true ), 'blank removes it, and the meta it was alone in' );
	}

	public function test_a_value_from_somewhere_else_is_shown_beneath_its_field_with_where_it_comes_from(): void {
		update_option(
			Options::SETTINGS,
			array(
				'attribute_mapping' => array(
					array(
						'attribute' => 'Width <b>',
						'spec'      => 'deck_width',
						'unit'      => 'in',
					),
				),
			)
		);
		$chart   = $this->chart( 'Indy & "Co"' );
		$product = self::simple();
		$local   = new \WC_Product_Attribute();
		$local->set_name( 'Width <b>' );
		$local->set_options( array( '8.25' ) );
		$product->set_attributes( array( $local ) );
		$product->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => $chart,
				'size'  => '149',
			)
		);
		$product->save();
		$panel = $this->panel( $product );

		self::assertStringContainsString( '<span class="description" id="cbuild-spec-deck-width-note">In use: 8.25 in, from the Width &lt;b&gt; attribute.</span>', $panel );
		self::assertMatchesRegularExpression( '/id="cbuild-spec-deck-width"[^>]*aria-describedby="cbuild-spec-deck-width-note"/s', $panel, 'tied to its field' );
		self::assertStringContainsString( 'id="cbuild-spec-axle-width-note">In use: 8.5 in, from Indy &amp; &quot;Co&quot;&#039;s chart, size 149.</span>', $panel );
		self::assertStringContainsString( "id=\"cbuild-spec-truck-height-note\">In use: 55\u{a0}mm, from Indy", $panel );
		self::assertStringContainsString( '<optgroup label="Indy &amp; &quot;Co&quot;">', $panel );
		self::assertStringNotContainsString( '<b>', $panel );
		self::assertStringContainsString( '<option value="' . $chart . ':149"  selected=\'selected\'>149</option>', $panel );
		self::assertStringContainsString( '<option value="' . $chart . ':159" >159</option>', $panel );
		self::assertSame( 2, substr_count( $panel, '<details open>' ), 'the deck and the trucks, which have a value in use' );
	}

	public function test_a_variation_has_the_same_fields_of_its_own_and_says_what_it_takes_from_its_parent(): void {
		[ $parent, $variation ] = self::variable(
			array(
				'axle_width'  => '8.5000',
				'baseplate'   => 'both',
				'bolt_length' => '1.0000',
			)
		);
		$variation->update_meta_data( Options::META_SPECS, array( 'bolt_length' => '0.8750' ) );
		$variation->save();
		$fields = $this->fields( $variation, 3 );

		self::assertStringNotContainsString( 'cbuild_part_specs', $fields, 'no tab panel around a variation\'s fields' );
		self::assertStringContainsString( '<legend><strong>Part specs</strong></legend>', $fields );
		foreach ( SpecKey::cases() as $key ) {
			$id = 'cbuild-spec-3-' . str_replace( '_', '-', $key->value );
			self::assertSame( 1, substr_count( $fields, '<label for="' . $id . '">' ), $key->value );
			self::assertSame( 1, substr_count( $fields, 'id="' . $id . '"' ), $key->value );
			self::assertSame( 1, substr_count( $fields, 'name="cbuild_variation_specs[3][' . $key->value . ']"' ), $key->value );
		}
		self::assertSame( 1, substr_count( $fields, 'name="cbuild_variation_spec_table[3]"' ) );
		self::assertMatchesRegularExpression( '/name="cbuild_variation_specs\[3\]\[axle_width\]"\s+value=""/', $fields, 'its own field is blank' );
		self::assertStringContainsString( 'id="cbuild-spec-3-axle-width-note">In use: 8.5 in, from the parent product.</span>', $fields );
		self::assertStringContainsString( 'id="cbuild-spec-3-baseplate-note">In use: Both, from the parent product.</span>', $fields );
		self::assertMatchesRegularExpression( '/name="cbuild_variation_specs\[3\]\[bolt_length\]"\s+value="0.875"/', $fields );
		self::assertStringNotContainsString( 'cbuild-spec-3-bolt-length-note', $fields, 'its own value is in use' );

		unset( $parent );
		ob_start();
		$this->hooks()->variation( 0, array(), 'not a post' );
		$this->hooks()->variation( 'x', array(), get_post( $variation->get_id() ) );
		self::assertSame( '', ob_get_clean() );
	}

	// Claude in Cowork's review of milestone 3, should-fix 1: the parent said "from the Length attribute" while its
	// variations, under "takes the parent product's value", showed nothing.
	public function test_a_variation_says_when_a_mapped_attribute_is_its_parents(): void {
		update_option(
			Options::SETTINGS,
			array(
				'attribute_mapping' => array(
					array(
						'attribute' => 'Length <i>',
						'spec'      => 'deck_length',
						'unit'      => '',
					),
				),
			)
		);
		[ $parent, $variation ] = self::variable();
		$length                 = new \WC_Product_Attribute();
		$length->set_name( 'Length <i>' );
		$length->set_options( array( '32' ) );
		$length->set_variation( false );
		$parent->set_attributes( array_merge( array_values( $parent->get_attributes() ), array( $length ) ) );
		$parent->save();

		self::assertStringContainsString( 'In use: 32 in, from the Length &lt;i&gt; attribute.', $this->panel( wc_get_product( $parent->get_id() ) ) );
		$fields = $this->fields( wc_get_product( $variation->get_id() ) );
		self::assertStringContainsString( 'In use: 32 in, from the parent product&#039;s Length &lt;i&gt; attribute.</span>', $fields );
		self::assertStringNotContainsString( '<i>', $fields );
	}

	// Claude in Cowork's review of milestone 3, minor 5: each variation drawn resolved the three sources for itself,
	// and each source loaded the variation and its parent again.
	public function test_a_page_of_variations_asks_the_sources_once_for_all_of_them(): void {
		[ $parent, $ids ] = self::page();
		$counting = new class() implements SpecSource {
			/** @var list<list<int>> */
			public array $asked = array();
			public function read( int ...$partIds ): array {
				$this->asked[] = $partIds;
				return array_fill_keys( $partIds, array() );
			}
		};
		$kits     = new InMemoryKits();
		$kits->add( 5, KitDocuments::kit(), array() );
		// The kit takes each of them, so each has its fields.
		$kits->slotsOf = array_fill_keys( array( ...$ids, $parent->get_id() ), array( 'trucks' ) );
		$panel    = ( new PartSpecsPanel(
			$this->service( SpecWriter::class ),
			new SpecIndexer( $this->service( SpecIndex::class ), $this->service( ShopSettings::class ), $this->service( Clock::class ), $counting ),
			$this->service( SpecTables::class ),
			$kits
		) )->withImages( $this->service( LayerImages::class ) );
		ob_start();
		foreach ( $ids as $loop => $id ) {
			$panel->variation( $loop, get_post( $id ) );
		}
		$drawn = (string) ob_get_clean();
		self::assertSame( 3, substr_count( $drawn, '<fieldset class="cbuild-part-specs">' ) );
		self::assertSame( array( $ids ), $counting->asked, 'the page\'s variations together, once' );
		self::assertSame( 1, $kits->read, 'and the kits once' );

		// The product's own panel asks for the product alone, and a save asks again.
		$GLOBALS['product_object'] = wc_get_product( $parent->get_id() );
		ob_start();
		$panel->product();
		ob_end_clean();
		self::assertSame( array( $ids, array( $parent->get_id() ) ), $counting->asked );
		self::assertSame( 50, PanelLookups::TOGETHER );
	}

	public function test_the_charts_are_asked_for_once_however_many_variations_are_drawn(): void {
		$this->chart();
		[ , $variation ] = self::variable();
		$this->fields( $variation, 0 );
		$log = array();
		$spy = static function ( string $query ) use ( &$log ): string {
			if ( str_contains( $query, Options::POST_TYPE_SPEC_TABLE ) ) {
				$log[] = $query;
			}
			return $query;
		};
		add_filter( 'query', $spy );
		$this->fields( $variation, 1 );
		$this->fields( $variation, 2 );
		remove_filter( 'query', $spy );
		self::assertSame( array(), $log, 'the first variation asked; the rest reuse it' );
	}

	public function test_who_can_edit_products_saves_the_fields_as_the_index_writes_them_and_the_part_is_queued(): void {
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$this->signedInAs( 'shop_manager' );
		$chart   = $this->chart();
		$product = self::simple( array( 'wheelbase' => '14.0000' ) );
		self::work();
		$saved = $this->send(
			$product,
			array(
				'deck_width'       => ' 8,25 ',
				'deck_length'      => '31 7/8',
				'wheelbase'        => '',
				'hole_pattern'     => 'new_school',
				'spacers_built_in' => '1',
				'set_size'         => '8',
				'truck_height'     => '',
				'kingpin'          => 'inverted',
			),
			$chart . ':149'
		);
		self::assertSame(
			array(
				'deck_width'       => '8.2500',
				'deck_length'      => '31.8750',
				'hole_pattern'     => 'new_school',
				'spacers_built_in' => '1',
				'set_size'         => '8',
			),
			$saved->get_meta( Options::META_SPECS, true )
		);
		self::assertSame(
			array(
				'table' => $chart,
				'size'  => '149',
			),
			$saved->get_meta( Options::META_SPEC_TABLE, true )
		);
		self::assertSame( array(), \WC_Admin_Meta_Boxes::$meta_box_errors );
		self::assertCount( 1, self::waiting( Options::JOB_INDEX_PART ), 'the save queues the part, and indexes nothing itself' );

		$cleared = $this->send( $saved, array_fill_keys( array_column( SpecKey::cases(), 'value' ), '' ), '' );
		self::assertSame( '', $cleared->get_meta( Options::META_SPECS, true ), 'nothing left to store, so the meta goes' );
		self::assertSame( '', $cleared->get_meta( Options::META_SPEC_TABLE, true ) );
	}

	public function test_a_value_that_is_wrong_is_not_saved_what_was_there_is_kept_and_the_notice_says_which(): void {
		$this->signedInAs( 'administrator' );
		$chart   = $this->chart();
		$product = self::simple( array( 'deck_width' => '8.2500' ) );
		$saved   = $this->send(
			$product,
			array(
				'deck_width'  => '<b>wide</b>',
				'deck_length' => '32',
				'set_size'    => '0',
			),
			$chart . ':169'
		);
		self::assertSame(
			array(
				'deck_width'  => '8.2500',
				'deck_length' => '32.0000',
			),
			$saved->get_meta( Options::META_SPECS, true ),
			'the rest of the product saves as usual'
		);
		self::assertSame( '', $saved->get_meta( Options::META_SPEC_TABLE, true ) );
		self::assertSame(
			array(
				'<a href="#cbuild-spec-deck-width">Deck width was not saved: &quot;wide&quot; is not a measurement. Use a number, or a fraction such as 8 1/4.</a>',
				'<a href="#cbuild-spec-set-size">Number in a set was not saved: &quot;0&quot; must be more than 0. Use a number above 0.</a>',
				'<a href="#cbuild-spec-chart">The maker&#039;s chart was not saved: the chart has no size 169 now. Choose again.</a>',
			),
			\WC_Admin_Meta_Boxes::$meta_box_errors,
			'each escaped, since WooCommerce prints its notices as HTML, and each a link to its field (#19)'
		);
	}

	// ALL-B-4 (D-2398): the panel's fields with no script say what the save refused, as field.php has every admin form's
	// controls say it: the refused field is aria-invalid, tied to its problem, and the problem is printed beside it.
	// The refusals are read once, for both the admin kit's form and these fields.
	public function test_a_refused_field_with_no_script_is_marked_invalid_and_tied_to_its_problem(): void {
		$this->signedInAs( 'administrator' );
		$product = self::simple( array( 'deck_width' => '8.2500' ) );
		$this->send( $product, array( 'deck_width' => 'wide' ) );
		$html = $this->panel( $product );
		$tag  = self::input( $html, 'cbuild-spec-deck-width' );
		self::assertSame( 'true', $tag->get_attribute( 'aria-invalid' ) );
		self::assertContains( 'cbuild-spec-deck-width-problem', explode( ' ', (string) $tag->get_attribute( 'aria-describedby' ) ) );
		self::assertMatchesRegularExpression( '#<span class="cbuild-part-problem" id="cbuild-spec-deck-width-problem">[^<]*&quot;wide&quot; is not a measurement\.[^<]*</span>#', $html );
		self::assertNull( self::input( $html, 'cbuild-spec-deck-length' )->get_attribute( 'aria-invalid' ), 'a field the save took' );
		self::assertStringNotContainsString( 'cbuild-spec-deck-width-problem', $this->panel( $product ), 'said once: the next drawing says nothing' );
	}

	/**
	 * The panel's input of this ID, found in its markup.
	 *
	 * @param string $html The panel.
	 * @param string $id   The input's ID.
	 */
	private static function input( string $html, string $id ): \WP_HTML_Tag_Processor {
		$tag = new \WP_HTML_Tag_Processor( $html );
		while ( $tag->next_tag( 'input' ) ) {
			if ( $id === $tag->get_attribute( 'id' ) ) {
				return $tag;
			}
		}
		self::fail( 'No input ' . $id );
	}

	// Claude in Cowork's review of milestone 3, minor 1.
	public function test_a_narrowest_deck_wider_than_the_widest_is_not_saved_and_the_notice_names_both(): void {
		$this->signedInAs( 'administrator' );
		$product = self::simple( array( 'deck_min' => '8.0000' ) );
		$saved   = $this->send(
			$product,
			array(
				'deck_min'   => '8.6',
				'deck_max'   => '8.375',
				'axle_width' => '8.5',
			)
		);
		self::assertSame(
			array(
				'axle_width' => '8.5000',
				'deck_min'   => '8.0000',
			),
			$saved->get_meta( Options::META_SPECS, true )
		);
		self::assertSame(
			array( '<a href="#cbuild-spec-deck-min">Narrowest deck and Widest deck were not saved: the narrowest, 8.6 in, is wider than the widest, 8.375 in. Check the two widths.</a>' ),
			\WC_Admin_Meta_Boxes::$meta_box_errors
		);
	}

	public function test_the_chart_field_leaves_what_it_cannot_show_and_a_chart_that_is_gone_is_refused(): void {
		$this->signedInAs( 'shop_manager' );
		$chart   = $this->chart();
		$product = self::simple();
		$product->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => $chart,
				'size'  => '',
			)
		);
		$product->save();
		$panel = $this->panel( $product );
		self::assertStringContainsString( '<option value="keep"  selected=\'selected\'>Leave as it is</option>', $panel, 'a chart with no size, as an import may store' );

		$kept = $this->send( $product, array(), Chart::KEEP );
		self::assertSame(
			array(
				'table' => $chart,
				'size'  => '',
			),
			$kept->get_meta( Options::META_SPEC_TABLE, true )
		);
		$gone = $this->send( $product, array(), ( $chart + 999 ) . ':149' );
		self::assertSame( $chart, $gone->get_meta( Options::META_SPEC_TABLE, true )['table'] );
		self::assertSame( array( '<a href="#cbuild-spec-chart">The maker&#039;s chart was not saved: that chart is no longer there. Choose again.</a>' ), \WC_Admin_Meta_Boxes::$meta_box_errors );
	}

	public function test_who_cannot_edit_products_saves_nothing_and_a_save_without_the_fields_changes_nothing(): void {
		$product = self::simple( array( 'deck_width' => '8.2500' ) );
		$this->signedInAs( 'subscriber' );
		$same = $this->send( $product, array( 'deck_width' => '9' ), '' );
		self::assertSame( array( 'deck_width' => '8.2500' ), $same->get_meta( Options::META_SPECS, true ) );

		// A quick edit, or another plugin's save: the hook fires and the panel's fields are not in the request.
		$this->signedInAs( 'shop_manager' );
		unset( $_POST['cbuild_specs'], $_POST['cbuild_spec_table'] );
		$quick = wc_get_product( $product->get_id() );
		$this->hooks()->saveProduct( $quick );
		$quick->save();
		self::assertSame( array( 'deck_width' => '8.2500' ), wc_get_product( $product->get_id() )->get_meta( Options::META_SPECS, true ) );

		$_POST['cbuild_specs'] = 'not fields';
		$this->hooks()->saveProduct( $quick );
		$this->hooks()->saveProduct( 'not a product' );
		$quick->save();
		self::assertSame( array( 'deck_width' => '8.2500' ), wc_get_product( $product->get_id() )->get_meta( Options::META_SPECS, true ) );
	}

	// The 1.8.0 release audit's SEC-5: the save asked `edit_products`, which a role that may edit only its own products
	// holds, so it wrote a part's fields on another author's product. It asks `edit_post` on the product that owns the
	// part, as the Catalogue check's Offer does, and WooCommerce's own save (class-wc-ajax.php) asks `edit_product`.
	public function test_a_role_that_edits_only_its_own_products_saves_nothing_on_anothers(): void {
		$product = self::simple( array( 'deck_width' => '8.2500' ) );
		add_role( 'cbuild_own_products', 'Own products', array( 'read' => true, 'edit_products' => true, 'edit_published_products' => true ) );
		try {
			$author = self::factory()->user->create( array( 'role' => 'cbuild_own_products' ) );
			wp_set_current_user( $author );
			self::assertTrue( current_user_can( 'edit_products' ) );
			self::assertFalse( current_user_can( 'edit_post', $product->get_id() ), 'the product is the admin\'s' );
			$same = $this->send( $product, array( 'deck_width' => '9' ), '' );
			self::assertSame( array( 'deck_width' => '8.2500' ), $same->get_meta( Options::META_SPECS, true ), 'another author\'s product keeps its fields' );

			wp_update_post( array( 'ID' => $product->get_id(), 'post_author' => $author ) );
			clean_post_cache( $product->get_id() );
			self::assertTrue( current_user_can( 'edit_post', $product->get_id() ) );
			$own = $this->send( $product, array( 'deck_width' => '9' ), '' );
			self::assertSame( array( 'deck_width' => '9.0000' ), $own->get_meta( Options::META_SPECS, true ), 'its own product takes them' );
		} finally {
			remove_role( 'cbuild_own_products' );
		}
	}

	/**
	 * The 1.6.0 cohesion review's §1.2 (D-1180): the product's tab and a variation's row are saved by the one code, each
	 * through its own names, so a save reads only its own: the tab none of the rows', a row none of the tab's or another
	 * row's, the rank and Not offered as the specs.
	 */
	public function test_the_tab_and_each_variations_row_read_only_their_own_names(): void {
		[ $parent, $variation ] = self::variable();
		$this->signedInAs( 'shop_manager' );
		$_POST = array(
			'product-type'                  => 'variable',
			'cbuild_specs'                  => array( 'deck_width' => '8.25' ),
			'cbuild_rank'                   => '4',
			'cbuild_variation_specs'        => array( 3 => array( 'deck_width' => '9' ) ),
			'cbuild_variation_rank'         => array( 3 => '7' ),
			'cbuild_variation_not_offered'  => array( 3 => '1' ),
		);
		$tab = wc_get_product( $parent->get_id() );
		$this->hooks()->saveProduct( $tab );
		$tab->save();
		$row = wc_get_product( $variation->get_id() );
		$this->hooks()->saveVariation( $row, 2 );
		$row->save();

		$tab = wc_get_product( $parent->get_id() );
		self::assertSame( array( 'deck_width' => '8.2500' ), $tab->get_meta( Options::META_SPECS, true ) );
		self::assertSame( 4, PartMeta::rank( $tab, null ) );
		self::assertFalse( PartMeta::notOffered( $tab ), 'the tab was sent unticked' );
		$row = wc_get_product( $variation->get_id() );
		self::assertSame( '', $row->get_meta( Options::META_SPECS, true ), 'row 2 sent nothing; row 3 and the tab are not its' );
		self::assertNull( PartMeta::rank( $row, null ) );
		self::assertFalse( PartMeta::notOffered( $row ) );

		$row = wc_get_product( $variation->get_id() );
		$this->hooks()->saveVariation( $row, 3 );
		$row->save();
		$row = wc_get_product( $variation->get_id() );
		self::assertSame( array( 'deck_width' => '9.0000' ), $row->get_meta( Options::META_SPECS, true ) );
		self::assertSame( 7, PartMeta::rank( $row, null ) );
		self::assertTrue( PartMeta::notOffered( $row ) );
	}

	public function test_a_variation_saves_its_own_row_of_fields_and_names_itself_in_a_notice(): void {
		[ , $variation ] = self::variable();
		$chart           = $this->chart();
		$_POST['cbuild_variation_specs']      = wp_slash(
			array(
				0 => array( 'axle_width' => '9' ),
				2 => array(
					'axle_width'   => '8 1/2',
					'truck_height' => 'tall',
				),
			)
		);
		$_POST['cbuild_variation_spec_table'] = array( 2 => $chart . ':159' );

		$this->signedInAs( 'subscriber' );
		$loaded = wc_get_product( $variation->get_id() );
		$this->hooks()->saveVariation( $loaded, 2 );
		$loaded->save();
		self::assertSame( '', wc_get_product( $variation->get_id() )->get_meta( Options::META_SPECS, true ), 'WooCommerce checks no nonce here, so the plugin checks the capability' );

		$this->signedInAs( 'shop_manager' );
		$loaded = wc_get_product( $variation->get_id() );
		$this->hooks()->saveVariation( $loaded, 2 );
		$this->hooks()->saveVariation( $loaded, 7 );
		$this->hooks()->saveVariation( $loaded, '2' );
		$this->hooks()->saveVariation( 'not a variation', 2 );
		$loaded->save();
		$saved = wc_get_product( $variation->get_id() );
		self::assertSame( array( 'axle_width' => '8.5000' ), $saved->get_meta( Options::META_SPECS, true ), 'row 2, not row 0' );
		self::assertSame(
			array(
				'table' => $chart,
				'size'  => '159',
			),
			$saved->get_meta( Options::META_SPEC_TABLE, true )
		);
		self::assertSame(
			array( '<a href="#cbuild_variation_' . $variation->get_id() . '">Variation #' . $variation->get_id() . ': Truck height was not saved: &quot;tall&quot; is not a measurement. Use a number, or a fraction such as 8 1/4.</a>' ),
			\WC_Admin_Meta_Boxes::$meta_box_errors
		);
	}

	/**
	 * Issue #16: before kits, the panel could not know which specs a product needs, and opened a group only where
	 * the part had a value.
	 */
	public function test_the_group_a_products_kit_slot_needs_is_open_and_the_rest_stay_closed(): void {
		$trucks = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Trucks',
			)
		);
		$slots  = KitDocuments::slots();
		$slots['slots'][1]['sources'] = array( 'categories' => array( $trucks ) );
		$draft                        = self::simple();
		$draft->set_status( 'draft' );
		$draft->save();
		$slots['slots'][6]['sources'] = array( 'products' => array( $draft->get_id() ) );
		KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) );

		$simple = self::simple();
		wp_set_object_terms( $simple->get_id(), array( $trucks ), 'product_cat' );
		$panel = $this->panel( $simple );
		// Trucks, and Sold in sets, since the slot takes two (issue #61).
		self::assertSame( 2, substr_count( $panel, '<details open>' ) );
		self::assertMatchesRegularExpression( '#<details open>\s*<summary>Trucks</summary>#', $panel );
		self::assertMatchesRegularExpression( '#<details open>\s*<summary>Sold in sets</summary>#', $panel );

		// A part not yet published is filled in before it is: the slot that names it opens its group.
		self::assertMatchesRegularExpression( '#<details open>\s*<summary>Grip tape</summary>#', $this->panel( $draft ) );

		// A variation is in what its parent is in.
		list( $parent, $variation ) = self::variable();
		self::assertSame( 0, substr_count( $this->fields( $variation ), '<details open>' ), 'in no kit\'s slot, nothing opens' );
		wp_set_object_terms( $parent->get_id(), array( $trucks ), 'product_cat' );
		$this->hooks = null;
		$fields      = $this->fields( $variation );
		self::assertSame( 2, substr_count( $fields, '<details open>' ) );
		self::assertMatchesRegularExpression( '#<details open>\s*<summary>Trucks</summary>#', $fields );
		self::assertMatchesRegularExpression( '#<details open>\s*<summary>Sold in sets</summary>#', $fields );
	}

	/**
	 * Issue #61: a slot that takes more than one unit needs each part's Number in a set (R7), and a part without it
	 * is not offered. A closed group's fields are disabled, so a riser's Sold in sets has to open with its Risers
	 * group, or the owner never fills it in and the riser never appears. A part in a slot of one unit keeps it shut.
	 */
	public function test_sold_in_sets_is_open_for_a_part_in_a_slot_that_takes_more_than_one_unit(): void {
		$risers = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Risers',
			)
		);
		$decks  = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Decks',
			)
		);
		$slots                        = KitDocuments::slots();
		$slots['slots'][0]['sources'] = array( 'categories' => array( $decks ) );
		$slots['slots'][3]['sources'] = array( 'categories' => array( $risers ) );
		KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) );

		$riser = self::simple();
		wp_set_object_terms( $riser->get_id(), array( $risers ), 'product_cat' );
		$panel = $this->panel( $riser );
		self::assertMatchesRegularExpression( '#<details open>\s*<summary>Sold in sets</summary>#', $panel );
		self::assertContains( 'cbuild_specs[set_size]', self::sent( $panel ), 'and its field is sent' );

		$deck = self::simple();
		wp_set_object_terms( $deck->get_id(), array( $decks ), 'product_cat' );
		self::assertDoesNotMatchRegularExpression( '#<details open>\s*<summary>Sold in sets</summary>#', $this->panel( $deck ) );
	}

	/**
	 * The names of the controls a browser would send: those not disabled, and no box that is not ticked (1.2.0, #116).
	 *
	 * @return list<string>
	 */
	private static function sent( string $html ): array {
		preg_match_all( '#<(?:input|select)\b[^>]*>#s', $html, $controls );
		$names = array();
		foreach ( $controls[0] as $control ) {
			$unticked = 1 === preg_match( '#\stype="checkbox"#', $control ) && 1 !== preg_match( '#\schecked=#', $control );
			if ( 1 === preg_match( '#\sname="([^"]+)"#', $control, $name ) && 1 !== preg_match( '#\sdisabled\b#', $control ) && ! $unticked ) {
				$names[] = $name[1];
			}
		}
		return $names;
	}

	/**
	 * Issue #23: 21 fields in every variation, 15 variations to a page, pushed a product's form past PHP's
	 * max_input_vars of 1,000, and PHP drops what is over with no error. A group that is closed holds nothing to
	 * send, so its fields are drawn disabled; the screen's script enables them when it opens.
	 */
	public function test_a_closed_group_sends_nothing_so_a_part_with_no_specs_adds_no_field_to_the_form(): void {
		list( $parent, $variation ) = self::variable();
		self::assertSame( array(), self::sent( $this->fields( $variation ) ), 'a variation with no specs' );
		self::assertSame( array(), self::sent( $this->panel( $parent ) ), 'and its parent' );
		self::assertSame( 30, substr_count( $this->fields( $variation ), ' disabled' ), 'every field is still drawn: 27 specs from 1.4.0, the bushings\' colour from 1.8.0 (D-2011), the layer image and the rank' );

		$variation->update_meta_data( Options::META_SPECS, array( 'wheel_diameter' => '54.0000' ) );
		$variation->save();
		self::assertSame( array( 'cbuild_variation_specs[0][wheel_diameter]', 'cbuild_variation_specs[0][wheel_width]', 'cbuild_variation_specs[0][bearings_included]' ), self::sent( $this->fields( $variation ) ), 'one with specs sends its open groups alone: Wheels, with its width from 1.4.0 and Bearings included (D-246)' );

		$deck = self::simple( array( 'deck_width' => '8.2500' ) );
		self::assertSame(
			array( 'cbuild_specs[deck_width]', 'cbuild_specs[deck_length]', 'cbuild_specs[wheelbase]', 'cbuild_specs[hole_pattern]', 'cbuild_specs[nose_length]', 'cbuild_specs[tail_length]', 'cbuild_specs[concave_depth]', 'cbuild_specs[kick_angle]' ),
			self::sent( $this->panel( $deck ) ),
			'the Deck group, with its 3D view sizes from 1.4.0'
		);
	}

	public function test_a_save_that_sends_no_field_of_a_group_keeps_what_the_part_has(): void {
		$this->signedInAs( 'shop_manager' );
		$deck = self::simple(
			array(
				'deck_width'   => '8.2500',
				'bearing_bore' => '8.0000',
			)
		);
		// The deck's group was open and its width changed; the bearings' group never opened, and sent nothing.
		$saved = $this->send( $deck, array( 'deck_width' => '8.5' ) );
		self::assertSame(
			array(
				'deck_width'   => '8.5000',
				'bearing_bore' => '8.0000',
			),
			$saved->get_meta( Options::META_SPECS, true )
		);
	}

	/**
	 * Issue #23, the part that needs kits: where the shop has kits and none takes a product, the builder needs
	 * nothing of it, and its screen is left alone.
	 */
	public function test_a_product_no_kit_takes_has_no_fields_and_its_tab_says_why(): void {
		$trucks                       = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Trucks',
			)
		);
		$slots                        = KitDocuments::slots();
		$slots['slots'][1]['sources'] = array( 'categories' => array( $trucks ) );
		KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) );

		// A shirt and its sizes: no kit takes them.
		list( $shirt, $size ) = self::variable();
		self::assertSame( '', $this->fields( $size ), 'a variation draws nothing' );
		$panel = $this->panel( $shirt );
		self::assertStringContainsString( 'id="cbuild_part_specs"', $panel, 'the tab still has its panel' );
		self::assertStringContainsString( 'No kit takes this product, so the builder needs nothing of it. To make it a part, put it in a category or brand that a kit&#039;s slot takes, or name it in a slot, then save. Its fields appear here.', $panel );
		self::assertSame( 0, substr_count( $panel, '<details' ) );
		self::assertSame( array(), self::sent( $panel ) );

		// One that holds specs all the same keeps its fields, so they can be seen and cleared.
		$size->update_meta_data( Options::META_SPECS, array( 'wheel_diameter' => '54.0000' ) );
		$size->save();
		$this->hooks = null;
		self::assertSame( 10, substr_count( $this->fields( $size ), '<details' ), 'eight of specs, the Picture and the Rank' );

		// A part of a kit is drawn as ever.
		wp_set_object_terms( $shirt->get_id(), array( $trucks ), 'product_cat' );
		$this->hooks = null;
		self::assertSame( 10, substr_count( $this->panel( $shirt ), '<details' ) );
	}

	public function test_a_shop_with_no_kit_yet_draws_every_products_fields(): void {
		list( $parent, $variation ) = self::variable();
		self::assertSame( 10, substr_count( $this->fields( $variation ), '<details' ) );
		self::assertSame( 10, substr_count( $this->panel( $parent ), '<details' ) );
	}

	// The 1.11.0 audit's ALL-A-7 (D-3315): a page of variations asks the kits for their slots together, once.
	public function test_a_page_of_variations_asks_the_kits_for_their_slots_together_once(): void {
		[ $parent, $ids ] = self::page();
		KitFactory::kit( 'Slots' );
		$lookups = new \CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelLookups( $this->service( SpecIndexer::class ), $this->service( SpecTables::class ), $this->service( Kits::class ) );
		$queries = static function ( int $id ) use ( $lookups ): int {
			global $wpdb;
			$before = $wpdb->num_queries;
			$lookups->slots( $id );
			return $wpdb->num_queries - $before;
		};
		wp_cache_flush();
		self::assertGreaterThan( 0, $queries( $ids[0] ), 'the first asks' );
		foreach ( array( $ids[1], $ids[2], $ids[0], $ids[1] ) as $id ) {
			self::assertSame( 0, $queries( $id ), 'a sibling, or a part asked again' );
		}
	}
}

