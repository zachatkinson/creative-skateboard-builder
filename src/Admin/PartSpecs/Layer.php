<?php
/**
 * The Part specs panel's Layer image field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Admin\PartlySaved;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerImage;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Support\LayerMeta;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Admin_Meta_Boxes;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The image the builder's picture draws a part with (D-287): what the field shows, the size the picture draws the
 * part at, and the check of what is sent (D-1176).
 *
 * @since 1.7.0
 */
final class Layer {

	/**
	 * The layer image check, made once the images are known.
	 *
	 * @var LayerCheck|null
	 */
	private ?LayerCheck $check = null;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Part             $part   What the panel knows of the parts it draws.
	 * @param LayerImages|null $images The Media Library's images; none leaves the field as it is (D-208).
	 */
	public function __construct( private Part $part, private ?LayerImages $images ) {}

	/**
	 * Check the Layer image field and put what passes on the product; say what did not. Empty clears it. A field not
	 * sent, as from a group left closed, changes nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation about to be saved.
	 * @param mixed      $sent    The field, unslashed.
	 */
	public function store( WC_Product $product, mixed $sent ): void {
		if ( ! is_string( $sent ) || null === $this->images ) {
			return;
		}
		$text = trim( sanitize_text_field( $sent ) );
		if ( '' === $text ) {
			$product->delete_meta_data( Options::META_LAYER );
			return;
		}
		$id = ctype_digit( $text ) ? (int) $text : 0;
		// The image the part already has is no change, so it is not checked again: one set under 1.0.x's sizes, as a
		// grip's swatch, keeps the product saving as it did (the auditor's 1.1.0 should-fix 1, D-307). The CSV does the
		// same (SpecImport::layer()).
		if ( $id > 0 && LayerMeta::own( $product ) === $id ) {
			return;
		}
		$texts = array();
		$check = $this->check();
		foreach ( 0 === $id || null === $check ? array(
			array(
				'code' => LayerCheck::NOT_IMAGE,
				'text' => $text,
			),
		) : $check->problems( $id, $this->size( $product ), $this->cutOut( $product ) ) as $problem ) {
			$texts[] = (string) Sentences::layer( $problem['code'], LayerCheck::NOT_IMAGE === $problem['code'] ? $text : $problem['text'] );
		}
		if ( array() === $texts ) {
			$product->update_meta_data( Options::META_LAYER, (string) $id );
			return;
		}
		foreach ( $texts as $words ) {
			if ( $product->is_type( 'variation' ) ) {
				/* translators: 1: a variation's ID. 2: a sentence saying what was not saved. */
				$words = sprintf( __( 'Variation #%1$d: %2$s', 'creative-skateboard-builder' ), $product->get_id(), $words );
			}
			$field = $product->is_type( 'variation' ) ? 'cbuild_variation_' . $product->get_id() : Ids::field( Ids::FIELDS, 'layer' );
			PartlySaved::mark();
			WC_Admin_Meta_Boxes::add_error( sprintf( '<a href="#%s">%s</a>', esc_attr( $field ), esc_html( $words ) ) );
		}
	}

	/**
	 * The layer image check, from the panel's own services and the Media Library's images (D-287).
	 *
	 * @since 1.7.0
	 */
	private function check(): ?LayerCheck {
		if ( null !== $this->images ) {
			$this->check ??= new LayerCheck( $this->images, $this->part->indexer, $this->part->kits );
		}
		return $this->check;
	}

	/**
	 * The size the picture draws a part at, from the first slot it fills that the picture draws and the specs in use.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @return array{int, int}|null Null when it fills no such slot, or lacks the spec the size comes from.
	 */
	private function size( WC_Product $product ): ?array {
		$slots = array_values( array_intersect( Layout::DRAWN, $this->part->slots( $product->get_id() ) ) );
		if ( array() === $slots || $product->get_id() <= 0 ) {
			return null;
		}
		// The page's variations were resolved together (Part::elsewhere()); one saved alone is resolved here, once.
		$sourced = $this->part->sourced( $product->get_id() );
		$texts   = array();
		foreach ( $sourced->resolution->rows() as $row ) {
			$texts[ $row->key->value ] = $row->text;
		}
		return Layout::drawn( $slots[0], Specs::fromIndex( $texts ) );
	}

	/**
	 * The Layer image field for one product: its value, whether its group is open, its note and its preview.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param string     $prefix  The prefix of the product's or the variation's controls.
	 * @param string     $name    The name it is sent under.
	 * @return array{id: string, name: string, value: string, open: bool, note: string, src: string, box: array{int, int}|null, caption: string, choose: string, remove: string, title: string, types: list<string>}
	 */
	public function field( WC_Product $product, string $prefix, string $name ): array {
		$own   = LayerMeta::own( $product );
		$size  = $this->size( $product );
		$shown = $own;
		$sheet = ! $this->cutOut( $product );
		if ( $sheet ) {
			// A grip's image is its whole sheet, shot flat, not a cut-out (F18, #103).
			$note = $product->is_type( 'variation' )
				? __( 'The whole sheet of grip, shot flat from above, a PNG, WebP or AVIF from the Media Library. Left empty, the variation takes its parent product\'s, or the picture shows its labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' )
				: __( 'The whole sheet of grip, shot flat from above, a PNG, WebP or AVIF from the Media Library. Left empty, the picture shows the part\'s labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' );
		} else {
			$note = $product->is_type( 'variation' )
				? __( 'The part\'s cut-out on a transparent background, a PNG, WebP or AVIF from the Media Library. Left empty, the variation takes its parent product\'s, or the picture shows its labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' )
				: __( 'The part\'s cut-out on a transparent background, a PNG, WebP or AVIF from the Media Library. Left empty, the picture shows the part\'s labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' );
		}
		if ( 0 === $own && $product->is_type( 'variation' ) ) {
			$whole  = wc_get_product( $product->get_parent_id() );
			$parent = $whole instanceof WC_Product ? LayerMeta::own( $whole ) : 0;
			if ( $parent > 0 ) {
				$shown = $parent;
				/* translators: %d: an attachment's ID. */
				$note .= ' ' . sprintf( __( 'In use: image #%d, from the parent product.', 'creative-skateboard-builder' ), $parent );
			}
		}
		$caption = '';
		if ( null !== $size ) {
			$needs = LayerImage::needs( $size );
			/* translators: 1: a part's width in millimetres. 2: its length. 3: a number of pixels. 4: another. */
			$caption = sprintf( __( 'Drawn %1$s by %2$s mm, nose up. The image needs at least %3$s pixels across or %4$s along.', 'creative-skateboard-builder' ), wc_format_localized_decimal( (string) round( $size[0] / 10000, 1 ) ), wc_format_localized_decimal( (string) round( $size[1] / 10000, 1 ) ), number_format_i18n( $needs[0] ), number_format_i18n( $needs[1] ) );
		}
		$src = $shown > 0 ? wp_get_attachment_image_url( $shown, 'full' ) : false;
		return array(
			'id'      => Ids::field( $prefix, 'layer' ),
			'name'    => $name,
			'value'   => 0 === $own ? '' : (string) $own,
			// Open where the picture draws the part, or it has an image: the same rule as the specs' groups (issue #16).
			'open'    => 0 !== $own || array() !== array_intersect( Layout::DRAWN, $this->part->slots( $product->get_id() ) ),
			'note'    => $note,
			'src'     => is_string( $src ) ? $src : '',
			'box'     => null === $size ? null : array( (int) ceil( $size[0] / 10000 * PartSpecsPanel::PREVIEW ), (int) ceil( $size[1] / 10000 * PartSpecsPanel::PREVIEW ) ),
			'caption' => $caption,
			// Named for the part: a page of variations has a button each (the auditor's 1.0.0 P5).
			/* translators: %s: the product's or variation's name. */
			'choose'  => sprintf( __( 'Choose an image for %s', 'creative-skateboard-builder' ), $product->get_name() ),
			// And the way to take the image off where the script hides the ID's field (D-1066), as WordPress's Featured
			// image box has its Remove.
			/* translators: %s: the product's or variation's name. */
			'remove'  => sprintf( __( 'Remove the image for %s', 'creative-skateboard-builder' ), $product->get_name() ),
			'title'   => __( 'Layer image', 'creative-skateboard-builder' ),
			// The chooser's filter: the domain's one list of layer types (D-210).
			'types'   => LayerImage::TYPES,
		);
	}

	/**
	 * Whether the part's layer image is a cut-out with clear corners: not a grip's sheet (F18, #103). A part in no drawn
	 * slot is held to the cut-out's rule.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	private function cutOut( WC_Product $product ): bool {
		return LayerCheck::cutOutIn( $this->part->slots( $product->get_id() ) );
	}
}
