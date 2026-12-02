<?php
/**
 * The Part specs panel's Layer image field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerImage;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Support\LayerMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Layer image field, the image the builder's picture draws a part with (D-287): its value, its note, its card's
 * state and its preview at the size the picture draws the part (D-1176, D-1180).
 *
 * @since 1.7.0
 */
final class Layer {

	/**
	 * The preview's scale: pixels on the screen to the millimetre of the part, so a 32 in deck is drawn 406 pixels long.
	 * From 0.7.0 to 1.6.0, `PartSpecsPanel::PREVIEW`.
	 */
	private const PREVIEW = 0.5;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PanelLookups $part  What the panel looks up for the parts it draws.
	 * @param LayerNeeds   $needs What the picture needs of the part's image.
	 */
	public function __construct( private PanelLookups $part, private LayerNeeds $needs ) {}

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
		$size  = $this->needs->size( $product );
		$shown = $own;
		$sheet = ! $this->needs->cutOut( $product );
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
			'box'     => null === $size ? null : array( (int) ceil( $size[0] / 10000 * self::PREVIEW ), (int) ceil( $size[1] / 10000 * self::PREVIEW ) ),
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
}
