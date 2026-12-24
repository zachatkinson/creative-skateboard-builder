<?php
/**
 * The Part specs panel's Layer image field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Picture\DrawnLayer;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerImage;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PixelWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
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
	private const float PREVIEW = 0.5;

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
	 * @param string     $id      Its control's ID, as `Inputs::id()` gives it.
	 * @param string     $name    The name it is sent under.
	 * @return array{id: string, name: string, value: string, open: bool, note: string, src: string, box: array{int, int}|null, caption: string, choose: string, remove: string, title: string, types: list<string>}
	 */
	public function field( WC_Product $product, string $id, string $name ): array {
		$own       = HeldSettings::layer( $product );
		$variation = $product->is_type( 'variation' );
		$note      = self::note( ! $this->needs->cutOut( $product ), $variation );
		// The image the picture draws, by its rule: the part's own, else its parent's (COH-B2-4, D-2345). The parent is
		// read only where the part has none of its own.
		$shown  = DrawnLayer::inUse( $own, 0 === $own && $variation ? self::parentImage( $product ) : null );
		$parent = $shown === $own ? 0 : $shown;
		if ( $parent > 0 ) {
			/* translators: %s: an attachment's ID, as an identifier: no digit groups. */
			$note = ListWords::sentences( $note, sprintf( __( 'In use: image #%s, from the parent product.', 'creative-skateboard-builder' ), (string) $parent ) );
		}
		$size    = $this->needs->size( $product );
		$caption = self::caption( $size );
		$src     = $shown > 0 ? wp_get_attachment_image_url( $shown, 'full' ) : false;
		return array(
			'id'      => $id,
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

	/**
	 * The field's note: what image it takes, a grip's whole sheet or a part's cut-out, and what an empty one leaves.
	 *
	 * @param bool $sheet     Whether the part's image is its whole sheet, as a grip's is (F18, #103).
	 * @param bool $variation Whether the product is a variation, which takes its parent's.
	 */
	private static function note( bool $sheet, bool $variation ): string {
		if ( $sheet ) {
			return $variation
				? __( 'The whole sheet of grip, shot flat from above, a PNG, WebP or AVIF from the Media Library. Left empty, the variation takes its parent product\'s, or the picture shows its labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' )
				: __( 'The whole sheet of grip, shot flat from above, a PNG, WebP or AVIF from the Media Library. Left empty, the picture shows the part\'s labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' );
		}
		return $variation
			? __( 'The part\'s cut-out on a transparent background, a PNG, WebP or AVIF from the Media Library. Left empty, the variation takes its parent product\'s, or the picture shows its labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' )
			: __( 'The part\'s cut-out on a transparent background, a PNG, WebP or AVIF from the Media Library. Left empty, the picture shows the part\'s labelled photo. The product image and gallery stay as they are: only the builder\'s picture uses this image.', 'creative-skateboard-builder' );
	}

	/**
	 * The parent product's own Layer image, where a variation takes it, or 0.
	 *
	 * @param WC_Product $product The variation.
	 */
	private static function parentImage( WC_Product $product ): int {
		$whole = wc_get_product( $product->get_parent_id() );
		return $whole instanceof WC_Product ? HeldSettings::layer( $whole ) : 0;
	}

	/**
	 * The preview's caption: the size the part is drawn at and the pixels its image needs, or none where its size is
	 * not known.
	 *
	 * @param array{int, int}|null $size The part's width and length, in the domain's units.
	 */
	private static function caption( ?array $size ): string {
		if ( null === $size ) {
			return '';
		}
		$needs = LayerImage::needs( $size );
		// Each length a number as the site writes it, measured through the unit's one pattern, as the pixels are (the 1.14.0
		// audit's ADM-301, D-4157): never the price's separator.
		$length = static function ( int $micrometres ): string {
			$millimetres = round( $micrometres / 10000, 1 );
			// One decimal, none where the length is whole, as `round()` wrote it before.
			return Labels::measured( Unit::Millimetre, PlainNumber::of( $millimetres, floor( $millimetres ) === $millimetres ? 0 : 1 ) );
		};
		/* translators: 1: a part's width, such as 209.6 mm. 2: its length, such as 812.8 mm. 3: a number of pixels, such as 1,200 pixels. 4: a number, such as 400, the same unit. */
		return sprintf( __( 'Drawn %1$s by %2$s, nose up. The image needs at least %3$s across or %4$s along.', 'creative-skateboard-builder' ), $length( $size[0] ), $length( $size[1] ), PixelWords::of( $needs[0] ), PlainNumber::of( $needs[1] ) );
	}
}
