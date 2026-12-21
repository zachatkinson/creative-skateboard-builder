<?php
/**
 * The Part specs panel.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Check\PartEditing;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Assets;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Chart;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\GraphicBox;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Groups;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\InBuilderForm;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\InBuilderSave;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\InUseNotes;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Layer;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\LayerNeeds;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\LayerSave;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackForm;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackSave;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelFields;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelLookups;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelPlaces;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PartRefusals;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\SpecsForm;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\SpecsSave;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use WC_Product;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a shop manager fills in a part's specs: a tab on a simple or variable product, and a group of fields in each
 * variation (spec: Admin, Part specs). A field holds the part's own value. Where the value in use comes from
 * somewhere else (the parent product, a mapped attribute, a maker's chart) the field says so beneath it, in text.
 * What is typed is checked by `SpecWriter`; a value that is wrong is not saved, what the part had is kept, and
 * WooCommerce's own notice says which.
 *
 * From 1.5.0 the specs and "In the builder" are each drawn inside the admin kit (docs/ADMIN-KIT.md, D-621), which
 * DataForm stands in front of once the tab or the variation is opened: the part's kind's groups as cards, a measure
 * with its unit after it, a value from elsewhere with where it comes from, and a refusal on its field. The Layer image
 * stays the server's own, between them, with its Media Library picker. The form with no script is the page, as it was.
 *
 * The class answers WordPress's and WooCommerce's hooks for the panel and holds nothing else: the product's tab and a
 * variation's row are drawn and saved by the one code, each through its own `Inputs`, by the pieces in `PartSpecs\`
 * (the 1.6.0 cohesion review's §1.2, D-1180).
 *
 * @since 0.3.0
 */
final class PartSpecsPanel {

	/**
	 * What the panel looks up for the parts it draws, asked for once a request.
	 *
	 * @var PanelLookups
	 */
	private PanelLookups $part;

	/**
	 * The groups of fields.
	 *
	 * @var Groups
	 */
	private Groups $groups;

	/**
	 * The specs' form, as the admin kit describes it.
	 *
	 * @var SpecsForm
	 */
	private SpecsForm $form;

	/**
	 * The specs, as they are saved.
	 *
	 * @var SpecsSave
	 */
	private SpecsSave $save;

	/**
	 * What the picture needs of a part's layer image.
	 *
	 * @var LayerNeeds
	 */
	private LayerNeeds $needs;

	/**
	 * The Layer image field.
	 *
	 * @var Layer
	 */
	private Layer $layer;

	/**
	 * The Media Library's images, for the Layer image field, since 0.7.0, given by the container through
	 * `withImages()`. A panel that an earlier release's container builds, in the request that replaces that release's
	 * files with these, has none, and leaves the field as it is (D-208).
	 *
	 * @var LayerImages|null
	 */
	private ?LayerImages $images = null;

	/**
	 * The shop's mixed wheel packs, since 1.8.0, given by the container through `withPacks()`. A panel an earlier
	 * release's container builds has none, and draws no Mixed pack card, so nothing it can't save is shown (D-208,
	 * D-1901).
	 *
	 * @var WheelPacks|null
	 */
	private ?WheelPacks $packs = null;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param SpecWriter  $writer  Checks what is typed.
	 * @param SpecIndexer $indexer Says which value is in use, and from where.
	 * @param SpecTables  $charts  The makers' charts.
	 * @param Kits        $kits    The kits, for the slot a product fills.
	 */
	public function __construct( SpecWriter $writer, private SpecIndexer $indexer, SpecTables $charts, private Kits $kits ) {
		$this->part   = new PanelLookups( $indexer, $charts, $kits );
		$this->groups = new Groups( $this->part, new Chart( $this->part ), new InUseNotes( $this->part ) );
		$this->form   = new SpecsForm( $this->part );
		$this->save   = new SpecsSave( $writer );
		$this->needs  = new LayerNeeds( $this->part );
		$this->layer  = new Layer( $this->part, $this->needs );
	}

	/**
	 * The same panel, checking the Layer image field.
	 *
	 * @since 0.7.0
	 *
	 * @param LayerImages $images The Media Library's images.
	 */
	public function withImages( LayerImages $images ): self {
		$panel         = clone $this;
		$panel->images = $images;
		return $panel;
	}

	/**
	 * The same panel, with a wheel product's Mixed pack card (M18, L2-3, D-1901).
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks $packs The shop's mixed wheel packs.
	 */
	public function withPacks( WheelPacks $packs ): self {
		$panel        = clone $this;
		$panel->packs = $packs;
		return $panel;
	}

	/**
	 * Style the groups' headings, and open the tab a link names.
	 *
	 * @since 0.3.0
	 */
	public function styles(): void {
		Assets::load();
	}

	/**
	 * The tab, on simple and variable products.
	 *
	 * @since 0.3.0
	 *
	 * @param array<mixed> $tabs The product data box's tabs.
	 * @return array<mixed>
	 */
	public function tab( array $tabs ): array {
		$tabs['cbuild_specs'] = array(
			'label'    => __( 'Part specs', 'creative-skateboard-builder' ),
			'target'   => PanelPlaces::PANEL,
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * The tab's panel, for the product on the screen.
	 *
	 * @since 0.3.0
	 */
	public function product(): void {
		global $product_object;
		if ( $product_object instanceof WC_Product ) {
			$this->draw( $product_object, Inputs::product() );
		}
	}

	/**
	 * A variation's fields.
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $loop      The variation's row number.
	 * @param mixed $variation Its post.
	 */
	public function variation( mixed $loop, mixed $variation ): void {
		$product = $variation instanceof WP_Post ? wc_get_product( $variation->ID ) : null;
		if ( $product instanceof WC_Product && is_int( $loop ) ) {
			$this->draw( $product, Inputs::variation( $loop ) );
		}
	}

	/**
	 * Save the tab's panel into the product WooCommerce is about to write.
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $product The product.
	 */
	public function saveProduct( mixed $product ): void {
		if ( $product instanceof WC_Product ) {
			$this->store( $product, Inputs::product() );
		}
	}

	/**
	 * Save a variation's fields into the variation WooCommerce is about to write.
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $variation The variation.
	 * @param mixed $loop      Its row number.
	 */
	public function saveVariation( mixed $variation, mixed $loop ): void {
		if ( $variation instanceof WC_Product && is_int( $loop ) ) {
			$this->store( $variation, Inputs::variation( $loop ) );
		}
	}

	/**
	 * Draw a part's fields. A variation's row draws nothing where "Not offered" is not drawn, as none of its fields are.
	 *
	 * @param WC_Product $product The product or variation.
	 * @param Inputs     $inputs  Where its fields are named and posted.
	 */
	private function draw( WC_Product $product, Inputs $inputs ): void {
		$groups = $this->groups->of( $product, $inputs );
		$offer  = InBuilderForm::offer( $product, $groups, $inputs );
		if ( null === $offer && $inputs->variable() ) {
			return;
		}
		$layer   = array() === $groups ? null : $this->layer->field( $product, $inputs->id( PanelFields::LAYER ), $inputs->name( PanelFields::LAYER ) );
		$rank    = InBuilderForm::rank( $product, $groups, $inputs );
		$whole   = ! $inputs->variable();
		$slots   = $this->part->slots( $product->get_id() );
		$pack    = null === $this->packs ? null : PackForm::fields( $product, $slots, $inputs );
		$graphic = GraphicBox::field( $product, $slots, $inputs );
		// What the last save refused, read once (it is said once), for the admin kit's form and the fields with no script
		// alike (ALL-B-4, D-2398).
		$refused  = PartRefusals::taken( $product->get_id() );
		$problems = $refused->toArray();
		$kit      = array(
			PanelFields::SPECS => $this->form->of( $product, 'cbuild-part-specs' . $inputs->suffix, $groups, $refused, $layer ),
			'pack'             => PackForm::form( $pack, 'cbuild-part-pack' . $inputs->suffix ),
			'builder'          => InBuilderForm::builderForm( $product, 'cbuild-part-builder' . $inputs->suffix, $offer, $rank, $graphic ),
		);
		$scripts  = $whole ? KitAssets::addresses( Assets::KIT, CBUILD_PATH, CBUILD_URL ) : array();
		include CBUILD_PATH . 'templates/admin/part-specs.php';
	}

	/**
	 * Save a part's fields into the product or variation WooCommerce is about to write. Any code can fire the hooks, so
	 * who may edit this product is checked here: `edit_post` on the product that owns the part, a variation's parent,
	 * as the Catalogue check's Offer asks. WooCommerce's own variation save asks `edit_product`
	 * (includes/class-wc-ajax.php, save_variations()), and a role with `edit_products` alone may edit only its own
	 * (SEC-5, D-2031).
	 *
	 * @param WC_Product $product The product or variation.
	 * @param Inputs     $inputs  Where its fields were posted.
	 */
	private function store( WC_Product $product, Inputs $inputs ): void {
		if ( ! PartEditing::allowed( $product ) ) {
			return;
		}
		$this->part->forget();
		$this->save->store( $product, $inputs->sent( PanelFields::SPECS ), $inputs->sent( PanelFields::TABLE ) );
		$check = null === $this->images ? null : new LayerCheck( $this->images, $this->indexer, $this->kits );
		( new LayerSave( $this->needs, $check ) )->store( $product, $inputs->sent( PanelFields::LAYER ) );
		InBuilderSave::offer( $product, $inputs->formSent(), $inputs->sent( PanelFields::NOT_OFFERED ) );
		InBuilderSave::rank( $product, $inputs->sent( PanelFields::RANK ) );
		GraphicBox::store( $product, $inputs );
		if ( null !== $this->packs ) {
			( new PackSave( $this->packs ) )->store( $product, $inputs );
		}
	}
}
