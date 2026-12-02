<?php
/**
 * The Part specs panel.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Chart;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Groups;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Ids;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\InBuilder;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Layer;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Part;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Admin_Meta_Boxes;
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
 * @since 0.3.0
 */
final class PartSpecsPanel {

	/**
	 * The chart field's value for "leave what is stored": what is stored is not something the list can show.
	 */
	public const KEEP = 'keep';

	/**
	 * The preview's scale: pixels on the screen to the millimetre of the part, so a 32 in deck is drawn 406 pixels long.
	 */
	public const PREVIEW = 0.5;


	/**
	 * The panel's only script, built from assets/src/admin/part-specs.ts: WooCommerce's product screen opens no tab
	 * from the address, so the Catalogue check's link opens the one it names. It carries no data and builds no
	 * markup. It loads after the last of WooCommerce's product scripts (11.2.2,
	 * includes/admin/class-wc-admin-assets.php:566), so it runs once the first tab has been shown
	 * (assets/js/admin/meta-boxes.js:149) and the Variations tab loads its variations when clicked
	 * (assets/js/admin/meta-boxes-product-variation.js:636) (D-083, D-086).
	 */
	private const SCRIPT = 'cbuild-part-specs';
	private const BUILT  = 'build/admin/part-specs';

	/**
	 * The panel's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-part-specs';

	/**
	 * How many variations of one product the sources are asked for together.
	 */
	public const TOGETHER = Part::TOGETHER;

	/**
	 * The admin kit's entry for the panel (D-621): loaded by the panel's own script once the tab or a variation is
	 * opened, so a product screen that never opens them loads none of DataForm.
	 */
	private const KIT = 'part-specs-form';

	/**
	 * How long what the panel refused is kept for the person who sent it, to be shown on its field when the panel is
	 * next drawn (D-621).
	 */
	private const KEPT = HOUR_IN_SECONDS;

	/**
	 * The names "Not offered in the builder" is sent under, on the product and on each variation (1.2.0, #116).
	 */
	private const OFFER = 'cbuild_not_offered';

	private const VARIATION_OFFER = 'cbuild_variation_not_offered';

	/**
	 * The names the part's rank is sent under, on the product and on each variation (1.3.0, #135, D-395).
	 */
	private const RANK = 'cbuild_rank';

	private const VARIATION_RANK = 'cbuild_variation_rank';


	/**
	 * What the panel knows of the parts it draws, asked for once a request.
	 *
	 * @var Part
	 */
	private Part $part;

	/**
	 * The maker's chart, and where each value in use comes from.
	 *
	 * @var Chart
	 */
	private Chart $chart;

	/**
	 * The groups of fields.
	 *
	 * @var Groups
	 */
	private Groups $groups;

	/**
	 * The Media Library's images, for the Layer image field, since 0.7.0, given by the container through
	 * `withImages()`. A panel that an earlier release's container builds, in the request that replaces that release's
	 * files with these, has none, and leaves the field as it is (D-208).
	 *
	 * @var LayerImages|null
	 */
	private ?LayerImages $images = null;

	/**
	 * The Layer image field, checking what is sent where the Media Library's images are known (from 0.7.0).
	 *
	 * @var Layer
	 */
	private Layer $layer;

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
	public function __construct( private SpecWriter $writer, private SpecIndexer $indexer, SpecTables $charts, Kits $kits ) {
		$this->part   = new Part( $indexer, $charts, $kits );
		$this->chart  = new Chart( $this->part );
		$this->groups = new Groups( $this->part, $this->chart );
		$this->layer  = new Layer( $this->part, null );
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
		$panel->layer  = new Layer( $this->part, $panel->images );
		return $panel;
	}

	/**
	 * Style the groups' headings, and open the tab a link names.
	 *
	 * @since 0.3.0
	 */
	public function styles(): void {
		// A handle of the plugin's own with no file, not one another enqueues: WordPress prints what is added to it
		// and asks for nothing (D-450).
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, PartSpecsLayout::STYLES );
		wp_enqueue_style( self::STYLE );
		// A checkout that was never built has no script; the screen works without it, and the zip is checked for it.
		$built = is_readable( CBUILD_PATH . self::BUILT . '.asset.php' ) ? require CBUILD_PATH . self::BUILT . '.asset.php' : null;
		if ( ! is_array( $built ) || ! is_string( $built['version'] ?? null ) ) {
			return;
		}
		// The Layer image field's button opens the media modal, whose scripts come before this one (from 0.7.0).
		wp_enqueue_media();
		wp_register_script( self::SCRIPT, CBUILD_URL . self::BUILT . '.js', array( 'jquery', 'wc-admin-variation-meta-boxes', 'media-views' ), $built['version'], array( 'in_footer' => true ) );
		// The admin kit, for this script to load once the panel is opened (D-621): its styles, what it needs of
		// WordPress and core's words for it now, before this script, and its own script then, from the address the
		// tab's panel carries. A build without it leaves the panel as the server draws it.
		Assets::later( self::KIT, CBUILD_PATH, CBUILD_URL, self::SCRIPT );
		wp_enqueue_script( self::SCRIPT );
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
			'target'   => 'cbuild_part_specs',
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
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}
		$groups  = $this->groups->of( $product_object, Ids::FIELDS, 'cbuild_specs', 'cbuild_spec_table' );
		$layer   = array() === $groups ? null : $this->layer->field( $product_object, Ids::FIELDS, 'cbuild_layer' );
		$offer   = InBuilder::offer( $product_object, $groups, Ids::FIELDS, self::OFFER );
		$rank    = InBuilder::rank( $product_object, $groups, Ids::FIELDS, self::RANK );
		$whole   = true;
		$kit     = $this->forms( $product_object, '', $groups, $offer, $rank, $layer );
		$scripts = Assets::addresses( self::KIT, CBUILD_PATH, CBUILD_URL );
		include CBUILD_PATH . 'templates/admin/part-specs.php';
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
		if ( ! $product instanceof WC_Product || ! is_int( $loop ) ) {
			return;
		}
		$groups = $this->groups->of( $product, Ids::FIELDS . '-' . $loop, 'cbuild_variation_specs[' . $loop . ']', 'cbuild_variation_spec_table[' . $loop . ']' );
		$offer  = InBuilder::offer( $product, $groups, Ids::FIELDS . '-' . $loop, self::VARIATION_OFFER . '[' . $loop . ']' );
		if ( null === $offer ) {
			return;
		}
		$layer   = array() === $groups ? null : $this->layer->field( $product, Ids::FIELDS . '-' . $loop, 'cbuild_variation_layer[' . $loop . ']' );
		$rank    = InBuilder::rank( $product, $groups, Ids::FIELDS . '-' . $loop, self::VARIATION_RANK . '[' . $loop . ']' );
		$whole   = false;
		$kit     = $this->forms( $product, '-' . $loop, $groups, $offer, $rank, $layer );
		$scripts = array();
		include CBUILD_PATH . 'templates/admin/part-specs.php';
	}

	/**
	 * Save the tab's panel into the product WooCommerce is about to write.
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $product The product.
	 */
	public function saveProduct( mixed $product ): void {
		// Any code can fire the hook, so the capability is checked here as well as by WooCommerce.
		if ( ! $product instanceof WC_Product || ! current_user_can( 'edit_products' ) ) {
			return;
		}
		$this->part->forget();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks woocommerce_meta_nonce before it fires this hook (includes/admin/class-wc-admin-meta-boxes.php:228).
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised in store().
		$sent  = isset( $_POST['cbuild_specs'] ) && is_array( $_POST['cbuild_specs'] ) ? wp_unslash( $_POST['cbuild_specs'] ) : null;
		$chart = isset( $_POST['cbuild_spec_table'] ) ? wp_unslash( $_POST['cbuild_spec_table'] ) : null;
		$layer = isset( $_POST['cbuild_layer'] ) ? wp_unslash( $_POST['cbuild_layer'] ) : null;
		$offer = isset( $_POST[ self::OFFER ] ) ? wp_unslash( $_POST[ self::OFFER ] ) : null;
		$rank  = isset( $_POST[ self::RANK ] ) ? wp_unslash( $_POST[ self::RANK ] ) : null;
		// The product data box was sent, so a box not ticked is unticked; a save without it, as another plugin's, is not.
		$form = isset( $_POST['product-type'] );
		// phpcs:enable
		// The chart is sent alone where the admin kit turned on its control and no other of its group's (D-621).
		if ( null !== $sent || null !== $chart ) {
			$this->store( $product, $sent ?? array(), $chart );
		}
		$this->layer->store( $product, $layer );
		InBuilder::storeOffer( $product, $form, $offer );
		InBuilder::storeRank( $product, $rank );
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
		// WooCommerce's save_variations() checks no nonce of its own, and any code can fire the hook.
		if ( ! $variation instanceof WC_Product || ! is_int( $loop ) || ! current_user_can( 'edit_products' ) ) {
			return;
		}
		$this->part->forget();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Both callers of save_variations() check a nonce first: the save-variations one (includes/class-wc-ajax.php:3137) and woocommerce_meta_nonce (includes/admin/class-wc-admin-meta-boxes.php:228).
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised in store().
		$rows   = isset( $_POST['cbuild_variation_specs'] ) && is_array( $_POST['cbuild_variation_specs'] ) ? wp_unslash( $_POST['cbuild_variation_specs'] ) : array();
		$charts = isset( $_POST['cbuild_variation_spec_table'] ) && is_array( $_POST['cbuild_variation_spec_table'] ) ? wp_unslash( $_POST['cbuild_variation_spec_table'] ) : array();
		$layers = isset( $_POST['cbuild_variation_layer'] ) && is_array( $_POST['cbuild_variation_layer'] ) ? wp_unslash( $_POST['cbuild_variation_layer'] ) : array();
		$offers = isset( $_POST[ self::VARIATION_OFFER ] ) && is_array( $_POST[ self::VARIATION_OFFER ] ) ? wp_unslash( $_POST[ self::VARIATION_OFFER ] ) : array();
		$ranks  = isset( $_POST[ self::VARIATION_RANK ] ) && is_array( $_POST[ self::VARIATION_RANK ] ) ? wp_unslash( $_POST[ self::VARIATION_RANK ] ) : array();
		// phpcs:enable
		$row = isset( $rows[ $loop ] ) && is_array( $rows[ $loop ] ) ? $rows[ $loop ] : null;
		if ( null !== $row || isset( $charts[ $loop ] ) ) {
			$this->store( $variation, $row ?? array(), $charts[ $loop ] ?? null );
		}
		$this->layer->store( $variation, $layers[ $loop ] ?? null );
		// WooCommerce saves the variations its form sent, so a box not ticked in one is unticked.
		InBuilder::storeOffer( $variation, true, $offers[ $loop ] ?? null );
		InBuilder::storeRank( $variation, $ranks[ $loop ] ?? null );
	}

	/**
	 * The panel's two forms as the admin kit describes them (D-621): the specs, each of the part's kind's groups a
	 * card, and "In the builder", with Not offered and the rank. Each is null where the panel draws none of its fields.
	 *
	 * @param WC_Product                                                                                                                                                                                                                                        $product The product or variation.
	 * @param string                                                                                                                                                                                                                                            $loop    '' for the product's tab, or a hyphen and the variation's row number.
	 * @param list<array{label: string, open: bool, kind: bool, fields: list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}> $groups  The panel's groups of fields.
	 * @param array{id: string, name: string, checked: bool, label: string, note: string}|null                                                                                                                                                                  $offer   Not offered in the builder.
	 * @param array{id: string, name: string, value: string, open: bool, label: string, note: string}|null                                                                                                                                                      $rank    The rank.
	 * @param array{id: string, open: bool}|null                                                                                                                                                                                                                $layer   The Layer image field, its control's id and whether its card is open.
	 * @return array{specs: Form|null, builder: Form|null}
	 */
	private function forms( WC_Product $product, string $loop, array $groups, ?array $offer, ?array $rank, ?array $layer ): array {
		return array(
			'specs'   => $this->specsForm( $product, 'cbuild-part-specs' . $loop, $groups, self::refused( $product ), $layer ),
			'builder' => InBuilder::builderForm( $product, 'cbuild-part-builder' . $loop, $offer, $rank ),
		);
	}

	/**
	 * The specs' form: the groups a kit's slot needs of the part, and any group that holds a value, each a card. Where
	 * no slot says what kind of part it is, as before the shop's first kit or in a kit's own slot alone, every group
	 * is shown, those holding nothing shut (D-105, D-621).
	 *
	 * @param WC_Product                                                                                                                                                                                                                                        $product The product or variation.
	 * @param string                                                                                                                                                                                                                                            $id      The form's id.
	 * @param list<array{label: string, open: bool, kind: bool, fields: list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}> $groups  The panel's groups of fields.
	 * @param Errors                                                                                                                                                                                                                                            $errors  What the last save refused, by field.
	 * @param array{id: string, open: bool}|null                                                                                                                                                                                                                $layer   The Layer image field, its control's id and whether its card is open; the Picture card is the server's part around it (D-1066).
	 */
	private function specsForm( WC_Product $product, string $id, array $groups, Errors $errors, ?array $layer ): ?Form {
		$known = in_array( true, array_column( $groups, 'kind' ), true );
		$shown = $known ? array_values( array_filter( $groups, static fn( array $group ): bool => $group['open'] ) ) : $groups;
		if ( array() === $shown && null === $layer ) {
			return null;
		}
		$readings = $this->part->elsewhere( $product );
		$order    = $this->indexer->order();
		$fields   = array();
		$cards    = array();
		foreach ( $shown as $group ) {
			$ids = array();
			foreach ( $group['fields'] as $field ) {
				$fields[] = self::kitField( $field, $readings[ $field['key'] ] ?? null, $order );
				$ids[]    = $field['key'];
			}
			$card    = Card::of( 'group_' . $ids[0], $group['label'], $ids )->paired( PartSpecsLayout::PAIRS );
			$cards[] = $group['open'] ? $card : $card->closed( '' );
		}
		if ( null !== $layer ) {
			// The Picture, a card of the kit's like the groups, its thumbnail and buttons as the server drew them, since
			// the Media Library's modal is WordPress's own (the admin styling research's Should 6, D-1066).
			$fields[] = Field::drawn( 'picture', __( 'Picture', 'creative-skateboard-builder' ), $layer['id'] . '-picture' );
			$card     = Card::of( 'picture', __( 'Picture', 'creative-skateboard-builder' ), array( 'picture' ) );
			$cards[]  = $layer['open'] ? $card : $card->closed( '' );
		}
		return Form::of( $id, $fields, $cards )->failed( $errors )->listedByHost();
	}

	/**
	 * One field of the specs' form. A measure is text, since it takes 8 1/4, with its unit after it. Where the value
	 * in use comes from elsewhere and the field is empty, a source that outranks the part's own field wins whatever is
	 * typed, so the field is shown turned off with its value and where it comes from; any other is the placeholder of
	 * a field that can still be filled in, as a variation's parent's value is (D-621).
	 *
	 * @param array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>} $field   The field, as the template draws it.
	 * @param Reading|null                                                                                                                                                                    $reading The value in use from elsewhere, or null.
	 * @param SourceOrder                                                                                                                                                                     $order   Which source wins.
	 */
	private static function kitField( array $field, ?Reading $reading, SourceOrder $order ): Field {
		$key  = SpecKey::tryFrom( $field['key'] );
		$made = Field::of( $field['key'], $field['name'], null === $key ? $field['label'] : Labels::spec( $key ), 'text' )
			->value( $field['value'] )
			->at( $field['id'] );
		if ( null !== $field['options'] ) {
			$choices = isset( $field['options'][''] ) ? array() : array( '' => __( 'Not set', 'creative-skateboard-builder' ) );
			foreach ( $field['options'] as $value => $words ) {
				$choices[ (string) $value ] = $words;
			}
			foreach ( $field['charts'] as $chart => $sizes ) {
				foreach ( $sizes as $value => $size ) {
					/* translators: 1: a truck maker's chart, such as Independent. 2: a size in it, such as 149. */
					$choices[ (string) $value ] = sprintf( __( '%1$s, size %2$s', 'creative-skateboard-builder' ), $chart, $size );
				}
			}
			$made = $made->control( 'select' )->choices( $choices );
		}
		$unit = null === $key ? null : Labels::short( $key );
		if ( null !== $unit ) {
			$made = $made->suffix( $unit );
		}
		if ( null === $key || null === $reading || '' !== $field['value'] ) {
			return InBuilder::helped( $made, $field['note'] );
		}
		$text = null === $key->unit() ? $reading->text : Labels::typed( $reading->text );
		if ( Origin::Field !== $reading->origin && $order->rank( $reading->origin ) < $order->rank( Origin::Field ) ) {
			return $made->value( $text )->readOnly( $field['note'] );
		}
		return InBuilder::helped( null === $field['options'] ? $made->placeholder( $text ) : $made, $field['note'] );
	}

	/**
	 * Check what was sent and put what passes on the product; say what did not.
	 *
	 * @param WC_Product   $product The product or variation about to be saved.
	 * @param array<mixed> $sent    The fields, by spec key, unslashed.
	 * @param mixed        $chart   The chart field, unslashed.
	 */
	private function store( WC_Product $product, array $sent, mixed $chart ): void {
		$typed = array();
		foreach ( SpecKey::cases() as $key ) {
			if ( isset( $sent[ $key->value ] ) && is_string( $sent[ $key->value ] ) ) {
				$typed[ $key->value ] = sanitize_text_field( $sent[ $key->value ] );
			}
		}
		$draft = $this->writer->draft(
			$typed,
			StoredSpecs::fields( $product->get_meta( Options::META_SPECS, true ) ),
			wc_get_price_decimal_separator(),
			Chart::named( $chart ),
			StoredSpecs::named( $product->get_meta( Options::META_SPEC_TABLE, true ) )
		);

		$kept = StoredSpecs::kept( $draft->fields, $draft->table, $draft->size );
		foreach ( array(
			Options::META_SPECS      => $kept['fields'],
			Options::META_SPEC_TABLE => $kept['named'],
		) as $key => $value ) {
			if ( null === $value ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, $value );
			}
		}

		$refused = array();
		foreach ( $draft->problems as $problem ) {
			$text = self::problem( $problem['key'], $problem['code'], $problem['text'] );
			// Kept for the field it is on, as the kit shows it there when the panel is next drawn (D-621).
			$refused[ SpecWriter::TABLE === $problem['key'] ? Chart::KEY : $problem['key'] ] ??= $text;
			if ( $product->is_type( 'variation' ) ) {
				/* translators: 1: a variation's ID. 2: a sentence saying what was not saved. */
				$text = sprintf( __( 'Variation #%1$d: %2$s', 'creative-skateboard-builder' ), $product->get_id(), $text );
			}
			// Each notice is a link to its field, which the screen's script opens and moves focus to. A variation's
			// row is loaded later and numbered by its place on the page, so its notice leads to the variation.
			$field = $product->is_type( 'variation' ) ? 'cbuild_variation_' . $product->get_id() : Ids::field( Ids::FIELDS, $problem['key'] );
			// WooCommerce prints its notices through wp_kses_post(), and what was typed is in this one.
			WC_Admin_Meta_Boxes::add_error( sprintf( '<a href="#%s">%s</a>', esc_attr( $field ), esc_html( $text ) ) );
		}
		if ( array() === $refused ) {
			delete_transient( self::kept( $product->get_id() ) );
		} else {
			set_transient( self::kept( $product->get_id() ), $refused, self::KEPT );
			PartlySaved::mark();
		}
	}

	/**
	 * The transient what a part's save refused is kept in for the person who sent it (D-621).
	 *
	 * @param int $product The product's or variation's ID.
	 */
	private static function kept( int $product ): string {
		return Options::TRANSIENT_PREFIX . 'part_refused_' . $product . '_' . get_current_user_id();
	}

	/**
	 * What the part's last save refused, by field, once: it is shown when the panel is next drawn, then let go.
	 *
	 * @param WC_Product $product The product or variation.
	 */
	private static function refused( WC_Product $product ): Errors {
		$errors = Errors::none();
		if ( $product->get_id() <= 0 ) {
			return $errors;
		}
		$kept = get_transient( self::kept( $product->get_id() ) );
		delete_transient( self::kept( $product->get_id() ) );
		foreach ( is_array( $kept ) ? $kept : array() as $field => $message ) {
			if ( is_string( $field ) && is_string( $message ) ) {
				$errors = $errors->with( $field, $message );
			}
		}
		return $errors;
	}

	/**
	 * What was wrong with one value, as a sentence.
	 *
	 * @param string $key  The spec key, or `SpecWriter::TABLE`.
	 * @param string $code The problem's code.
	 * @param string $text What was typed.
	 */
	private static function problem( string $key, string $code, string $text ): string {
		if ( SpecWriter::TABLE === $key ) {
			return match ( $code ) {
				/* translators: %s: the size that was chosen. */
				SpecWriter::SIZE_MISSING => sprintf( __( 'The maker\'s chart was not saved: the chart has no size %s now. Choose again.', 'creative-skateboard-builder' ), $text ),
				SpecWriter::TABLE_MISSING => __( 'The maker\'s chart was not saved: that chart is no longer there. Choose again.', 'creative-skateboard-builder' ),
				default => __( 'The maker\'s chart was not saved. Choose again.', 'creative-skateboard-builder' ),
			};
		}
		$spec  = SpecKey::tryFrom( $key );
		$label = null === $spec ? $key : Labels::spec( $spec );
		if ( SpecWriter::RANGE === $code ) {
			/* translators: 1: a deck's width with its unit, such as 8.6 in. 2: another, such as 8.375 in. */
			return sprintf( __( 'Narrowest deck and Widest deck were not saved: the narrowest, %1$s, is wider than the widest, %2$s.', 'creative-skateboard-builder' ), ...Sentences::ends( $text ) );
		}
		/* translators: 1: a spec's name. 2: why what was sent was refused, a sentence. */
		return sprintf( __( '%1$s was not saved: %2$s', 'creative-skateboard-builder' ), $label, Sentences::specProblem( $code, $text ) );
	}
}
