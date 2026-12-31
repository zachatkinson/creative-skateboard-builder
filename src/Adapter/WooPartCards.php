<?php
/**
 * Parts' cards, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Support\BrandTaxonomy;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use CreativeBranding\SkateboardBuilder\Support\Primed;
use WC_Product;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads what a card shows from the product: its name, its page, its price as the shop shows one
 * (`wc_get_price_to_display()` through `wc_price()`), its availability in the shop's own words
 * (`WC_Product::get_availability()`, which follows the shop's stock display format) and its photo at the catalogue's
 * size. A variation with no photo of its own shows its parent's. The photo has no words of its own: the card's name
 * stands beside it.
 *
 * Each part's card is kept for each price context it was asked in, against the last change of the part and of its
 * parent (`KeptByStamp`, D-1119), and forgotten when a hook says the part's price or stock moved (`Hooks\CardHooks`).
 * The posts are primed in one query (`PartPosts`), the products that missed in one more, and their meta in one more
 * (`ProductMeta`, D-3500).
 *
 * @since 0.4.0
 *
 * @phpstan-import-type Card from PartCards
 */
final class WooPartCards implements PartCards {

	/**
	 * The size a card's photo is asked for in.
	 */
	private const string SIZE = 'woocommerce_thumbnail';

	/**
	 * A layer image's size on a card: WordPress's, which is never cropped, as the shop's thumbnail may be. A deck's
	 * cut-out is tall and narrow, and a square crop showed its middle alone (D-282).
	 */
	private const string LAYER_SIZE = 'medium';

	/**
	 * The photo in the picture's board's place, for a deck with no layer image (#82): the shop's single-product size,
	 * which is never cropped, at about the board's size.
	 */
	private const string LARGE_SIZE = 'woocommerce_single';

	/**
	 * The products whose cards are to be forgotten when the request ends, by ID.
	 *
	 * @var array<int, int>
	 */
	private array $moved = array();

	/**
	 * Keeps each card for each price context against its part's stamp.
	 *
	 * @var KeptByStamp
	 */
	private KeptByStamp $kept;

	/**
	 * What a price depends on beside the part.
	 *
	 * @var PriceContext
	 */
	private PriceContext $prices;

	/**
	 * Reads the parts' meta, and their owners', in one query, or null in a copy an earlier release's container built,
	 * which reads each part's as WooCommerce does (D-208, D-3500).
	 *
	 * @var ProductMeta|null
	 */
	private ?ProductMeta $meta = null;

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Products  $products Loads products in one query.
	 * @param PartFacts $facts    Keeps each card beside its part's facts in its price context (D-289).
	 */
	public function __construct( private Products $products, PartFacts $facts ) {
		$this->kept   = new KeptByStamp( $facts );
		$this->prices = new WooPriceContext();
	}

	/**
	 * A copy that asks this for what a price depends on. Called only from the container's additions (D-208).
	 *
	 * @since 1.7.0
	 *
	 * @param PriceContext $prices What a price depends on beside the part.
	 */
	public function withPrices( PriceContext $prices ): self {
		$copy         = clone $this;
		$copy->prices = $prices;
		return $copy;
	}

	/**
	 * A copy that reads the missed cards' parts' meta in one query. Called only from the container's additions (D-208,
	 * D-3500).
	 *
	 * @since 1.11.0
	 *
	 * @param ProductMeta $meta Reads several products' meta in one query.
	 */
	public function withMeta( ProductMeta $meta ): self {
		$copy       = clone $this;
		$copy->meta = $meta;
		return $copy;
	}

	/**
	 * The cards of these parts, by ID, in the order asked.
	 *
	 * @since 0.4.0
	 *
	 * @param list<int> $ids Parts' IDs.
	 * @return array<int, Card>
	 */
	public function cards( array $ids ): array {
		if ( array() === array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) {
			return array();
		}
		$this->settle();
		$posts = PartPosts::of( $ids );
		$cards = $this->kept->of(
			KeptKind::CARD,
			$this->prices->key(),
			array_map( PartPosts::stamp( ... ), $posts ),
			self::read( ... ),
			fn( array $missed ): array => $this->fresh( $missed )
		);

		// A rating is kept with its card, and shown only while the shop shows ratings, as its product page does
		// (`wc_review_ratings_enabled()`, includes/wc-conditional-functions.php:531; #137, D-392).
		$rated   = wc_review_ratings_enabled();
		$ordered = array();
		foreach ( array_keys( $posts ) as $id ) {
			if ( isset( $cards[ $id ] ) ) {
				$ordered[ $id ] = $cards[ $id ];
				if ( ! $rated ) {
					$ordered[ $id ]['rating'] = null;
				}
			}
		}
		return $ordered;
	}

	/**
	 * These parts' cards read from the shop, by ID.
	 *
	 * @param list<int> $ids Parts' IDs.
	 * @return array<int, array<mixed>>
	 */
	private function fresh( array $ids ): array {
		// The variations' parents, read once for them all (the auditor's 1.0.0 minor 5): a variation's reviews are its
		// product's (#137), and one with no photo and no layer image of its own shows its parent's.
		// Their meta, and their owners', is read into WooCommerce's cache in one query: without it WooCommerce read each
		// part's with a query of its own, on a site with no persistent object cache (the 1.11.0 audit's ALL-L4-4, D-3500).
		$owned  = OwnedParts::of( $this->products, $this->products->load( ...$ids ), $this->meta );
		$layers = array();
		$images = array();
		foreach ( $owned as $id => [ $product, $owner ] ) {
			// The photo, else the layer image the card falls back to (D-282), read with the rest in one query.
			$layers[ $id ] = PartMeta::drawn( $product, $owner );
			$photo         = Cast::int( $product->get_image_id() );
			$photo         = $photo > 0 ? $photo : $layers[ $id ];
			if ( $photo > 0 ) {
				$images[] = $photo;
			}
		}
		Primed::posts( array_values( array_unique( $images ) ), false, true );
		$cards = array();
		foreach ( $owned as $id => [ $product, $owner ] ) {
			$cards[ $id ] = self::card( $product, $layers[ $id ], $owner ?? $product );
		}
		return $cards;
	}

	/**
	 * The shop's names for these brands, by slug: one query, of WooCommerce's brand taxonomy, whose terms WordPress
	 * keeps.
	 *
	 * @since 0.6.0
	 *
	 * @param list<string> $slugs Brands' slugs.
	 * @return array<string, string>
	 */
	public function brands( array $slugs ): array {
		$slugs = array_values( array_unique( array_filter( $slugs, static fn( string $slug ): bool => '' !== $slug ) ) );
		if ( array() === $slugs ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'               => BrandTaxonomy::NAME,
				'slug'                   => $slugs,
				'hide_empty'             => false,
				// The names alone are read: no order, and none of the terms' meta. Nor WooCommerce's filter of the
				// terms a shopper's page lists, which counts each term's products and writes a transient: the
				// argument is the one get_term_by() passes (wp-includes/taxonomy.php:1129, :1364).
				'orderby'                => 'none',
				'update_term_meta_cache' => false,
				'suppress_filter'        => true,
			)
		);
		$names = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			if ( $term instanceof WP_Term ) {
				// A term's name is stored with its entities written out, as a title is.
				$names[ $term->slug ] = PlainText::of( $term->name );
			}
		}
		return $names;
	}

	/**
	 * Forget what is kept of these products and of their variations.
	 *
	 * @since 0.4.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void {
		foreach ( $ids as $id ) {
			if ( $id > 0 ) {
				$this->moved[ $id ] = $id;
			}
		}
		if ( array() !== $this->moved && false === has_action( 'shutdown', array( $this, 'settle' ) ) ) {
			add_action( 'shutdown', array( $this, 'settle' ), 10, 0 );
		}
	}

	/**
	 * Forget the cards of what moved in this request, in one go: a product's save tells of it several times, and
	 * its variations are looked for once. Run when the request ends, and before this request reads a card.
	 *
	 * @since 0.4.0
	 */
	public function settle(): void {
		$ids         = array_values( $this->moved );
		$this->moved = array();
		if ( array() === $ids ) {
			return;
		}
		// Its look and its variations' go with it (KeptByStamp, D-263, D-289).
		$this->kept->forget( ...$ids );
	}

	/**
	 * Whether a price the shop shows can depend on where the shopper is (`WooPriceContext::byAddress()`).
	 *
	 * @since 0.5.0
	 * @api Nothing of this release calls it: `WooCart` asks `WooPriceContext` itself (the 1.10.0 audit's ALL-E12,
	 *      D-2979). 1.15.0's container still lists it (`tests/Fixtures/previous-release/services.json`, PreviousContainerTest),
	 *      and a request that began on 1.15.0 may still run it (D-208). It goes in 1.17.0 if 1.16.0's list no longer
	 *      names it (D-2584, D-3686).
	 * @deprecated 1.10.0 Use `WooPriceContext::byAddress()`.
	 */
	public static function byAddress(): bool {
		return ( new WooPriceContext() )->byAddress();
	}

	/**
	 * An image from the media library as a ready build's tile shows it, or null when it is none: in the shop's
	 * single-product size, which is never cropped, so the tile shows it whole (D-461).
	 *
	 * @since 1.0.0
	 *
	 * @param int $attachment The attachment's ID.
	 * @return array{src: string, width: int, height: int, srcset: string, sizes: string}|null
	 */
	public function photo( int $attachment ): ?array {
		return self::image( $attachment, self::LARGE_SIZE );
	}

	/**
	 * An attachment at the cards' size, or null.
	 *
	 * @param int    $photo The attachment's ID, or 0.
	 * @param string $size  The image size: the shop's thumbnail, or a layer image's.
	 * @return array{src: string, width: int, height: int, srcset: string, sizes: string}|null
	 */
	private static function image( int $photo, string $size = self::SIZE ): ?array {
		$source = $photo > 0 ? wp_get_attachment_image_src( $photo, $size ) : false;
		if ( ! is_array( $source ) ) {
			return null;
		}
		return array(
			'src'    => $source[0],
			'width'  => $source[1],
			'height' => $source[2],
			'srcset' => (string) wp_get_attachment_image_srcset( $photo, $size ),
			'sizes'  => (string) wp_get_attachment_image_sizes( $photo, $size ),
		);
	}

	/**
	 * A product's card.
	 *
	 * @param WC_Product $product  The part.
	 * @param int        $layer    Its layer image, its own or its parent's, or 0.
	 * @param WC_Product $reviewed The product its reviews are of: itself, or a variation's parent.
	 * @return array<string, mixed> The card as kept: a Card, with the layer image its board is drawn with.
	 */
	private static function card( WC_Product $product, int $layer, WC_Product $reviewed ): array {
		$availability = $product->get_availability();
		$id           = Cast::int( $product->get_image_id() );
		$photo        = self::image( $id );
		$image        = $photo ?? self::image( $layer, self::LAYER_SIZE );
		return array(
			// The layer image the part is drawn with, kept for its board (KeptLayers) and never listed (D-3785).
			'layer'       => $layer,
			// WordPress stores a title with its entities written out. A card's name is plain text, which the edge escapes.
			'name'        => PlainText::of( $product->get_name() ),
			'url'         => $product->get_permalink(),
			'price'       => ShopMoney::plain( wc_price( Cast::float( wc_get_price_to_display( $product ) ) ) ),
			'stock'       => $availability['availability'],
			'stock_class' => $availability['class'],
			'image'       => $image,
			// Whether the image is the part's photo, not its layer image: a share card wants the photo (D-282).
			'photo'       => null !== $photo,
			'large'       => null === $photo ? null : self::image( $id, self::LARGE_SIZE ),
			'rating'      => self::rating( $reviewed ),
		);
	}

	/**
	 * A product's rating, as WooCommerce keeps it from its reviews (`get_average_rating()` and `get_review_count()`,
	 * includes/abstracts/abstract-wc-product.php:768, :778), or null where it has none (#137, D-392). Creative Reviews
	 * keeps these right for its reviews, so this reads the same numbers with it or without it.
	 *
	 * @param WC_Product $product The product reviewed.
	 * @return array{average: float, count: int}|null
	 */
	private static function rating( WC_Product $product ): ?array {
		$count = Cast::int( $product->get_review_count() );
		if ( $count <= 0 ) {
			return null;
		}
		return array(
			'average' => min( 5.0, max( 0.0, Cast::float( $product->get_average_rating() ) ) ),
			'count'   => $count,
		);
	}

	/**
	 * Whether a kept card has this release's shape: its texts, and the fields later releases added, which a card kept
	 * before them lacks and is read again with.
	 *
	 * @param array<mixed> $kept The card as kept.
	 * @phpstan-assert-if-true array{layer: int, name: string, url: string, price: string, stock: string, stock_class: string, photo: bool, large: mixed, rating: mixed} $kept
	 */
	private static function current( array $kept ): bool {
		foreach ( array( 'name', 'url', 'price', 'stock', 'stock_class' ) as $text ) {
			if ( ! is_string( $kept[ $text ] ?? null ) ) {
				return false;
			}
		}
		// `photo` from 1.0.0, read again with its layer image; `large` from 1.1.0; `rating` from 1.3.0 (#137); `layer`
		// from 1.12.0 (D-3785).
		return is_int( $kept['layer'] ?? null ) && is_bool( $kept['photo'] ?? null ) && array_key_exists( 'large', $kept ) && array_key_exists( 'rating', $kept );
	}

	/**
	 * Whether a kept rating reads as one: its average and its count. A whole average comes back from the parts table's
	 * JSON as an integer: 4.0 is written `4`.
	 *
	 * @param mixed $rating The rating as kept.
	 * @phpstan-assert-if-true array{average: float|int, count: int} $rating
	 */
	private static function rated( mixed $rating ): bool {
		return is_array( $rating ) && ( is_float( $rating['average'] ?? null ) || is_int( $rating['average'] ?? null ) ) && is_int( $rating['count'] ?? null );
	}

	/**
	 * A kept card, when it is one: a cache can hand back anything.
	 *
	 * @param mixed $kept What the entry holds for a context.
	 * @return Card|null
	 */
	private static function read( mixed $kept ): ?array {
		if ( ! is_array( $kept ) ) {
			return null;
		}
		$image = $kept['image'] ?? null;
		if ( ! self::current( $kept ) ) {
			return null;
		}
		$large = $kept['large'];
		if ( ( null !== $image && ! self::kept( $image ) ) || ( null !== $large && ! self::kept( $large ) ) ) {
			return null;
		}
		$rating = $kept['rating'];
		if ( null !== $rating && ! self::rated( $rating ) ) {
			return null;
		}
		return array(
			'name'        => $kept['name'],
			'url'         => $kept['url'],
			'price'       => $kept['price'],
			'stock'       => $kept['stock'],
			'stock_class' => $kept['stock_class'],
			'image'       => null === $image ? null : array(
				'src'    => $image['src'],
				'width'  => $image['width'],
				'height' => $image['height'],
				'srcset' => $image['srcset'],
				'sizes'  => $image['sizes'],
			),
			'photo'       => $kept['photo'],
			'large'       => null === $large ? null : array(
				'src'    => $large['src'],
				'width'  => $large['width'],
				'height' => $large['height'],
				'srcset' => $large['srcset'],
				'sizes'  => $large['sizes'],
			),
			'rating'      => null === $rating ? null : array(
				'average' => (float) $rating['average'],
				'count'   => $rating['count'],
			),
		);
	}

	/**
	 * Whether a kept image is one.
	 *
	 * @param mixed $image What the entry holds for an image.
	 * @phpstan-assert-if-true array{src: string, width: int, height: int, srcset: string, sizes: string} $image
	 */
	private static function kept( mixed $image ): bool {
		return is_array( $image ) && is_string( $image['src'] ?? null ) && is_int( $image['width'] ?? null ) && is_int( $image['height'] ?? null ) && is_string( $image['srcset'] ?? null ) && is_string( $image['sizes'] ?? null );
	}
}
