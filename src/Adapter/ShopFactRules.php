<?php
/**
 * What the shop's values make of a part: whether a shopper could buy it, its price, stock and own values.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooShopFacts' rules (S4-5), from the values it reads of each product through WooCommerce: a part a shopper could buy
 * is published, its product published, listed in the catalogue and with no password, purchasable, neither a variable
 * product nor a kit, no variation set to "Any" of an attribute (D-2377), and not kept out; a price below nothing, which a filter can give, is no part; stock is counted
 * only where it is managed and no backorder is taken. A product that is not there is said to be no part. The rules
 * are unit tested apart from WooCommerce (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `WooShopFacts::fact()`, `::sellable()`, `::stock()` and part of `::of()` and `::brands()`.
 *
 * @phpstan-type Read array{variation: bool, parent: int, price: int, attributes: mixed, variable: bool, kit: bool,
 *   status: string, visibility: string, password: string, purchasable: bool, in_stock: bool, managing: bool,
 *   backorders: bool, quantity: mixed, owner: array{status: string, visibility: string, password: string}|null,
 *   available: Closure(): bool, brand: string, specs: array<string, string>, rank: int|null}
 */
final class ShopFactRules {

	/**
	 * Each product's fact, by ID: each asked for, as no part, then each read, as the shop says it is.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int>       $ids   The products asked for.
	 * @param array<int, Read> $reads What WooCommerce holds of each product and variation loaded, by ID. A variation's
	 *                                `owner` is its product's, null where it has none.
	 * @param int              $now   The time, a UTC timestamp.
	 * @return array<int, PartFact>
	 */
	public static function of( array $ids, array $reads, int $now ): array {
		$facts = array();
		foreach ( $ids as $id ) {
			$facts[ $id ] = new PartFact( $id, 0, false, '', 0, false, null, array(), array(), $now );
		}
		foreach ( $reads as $id => $read ) {
			$facts[ $id ] = self::fact( $id, $read, $now );
		}
		return $facts;
	}

	/**
	 * Each product's brand, by ID: the first of its terms, which WordPress gives by name.
	 *
	 * @since 1.9.0
	 *
	 * @param iterable<array{0: int, 1: string}> $terms Each term's product and slug.
	 * @return array<int, string>
	 */
	public static function brands( iterable $terms ): array {
		$brands = array();
		foreach ( $terms as [ $product, $slug ] ) {
			$brands[ $product ] ??= $slug;
		}
		return $brands;
	}

	/**
	 * A product's or variation's fact.
	 *
	 * @param int  $id   Its ID.
	 * @param Read $read What WooCommerce holds of it.
	 * @param int  $now  The time.
	 */
	private static function fact( int $id, array $read, int $now ): PartFact {
		$variation = $read['variation'];
		$own       = array();
		foreach ( $variation ? Cast::map( $read['attributes'] ) : array() as $taxonomy => $value ) {
			$own[ $taxonomy ] = Cast::str( $value );
		}
		return new PartFact(
			$id,
			$variation ? $read['parent'] : 0,
			$read['price'] >= 0 && ! ( $variation && self::takesAny( $read['attributes'] ) ) && self::sellable( $read, $variation ? $read['owner'] : $read ),
			$read['brand'],
			max( 0, $read['price'] ),
			$read['in_stock'],
			$read['managing'] && ! $read['backorders'] ? max( 0, Cast::int( $read['quantity'] ) ) : null,
			$own,
			$read['specs'],
			$now,
			$read['rank']
		);
	}

	/**
	 * Whether a variation is set to "Any" of one of its product's attributes, which WooCommerce holds as no value: its
	 * cart refuses one without the value a shopper chooses on the product's page (includes/class-wc-cart.php:1306-1325
	 * at 11.3.1), and the builder asks no such question, so it is no part (the 1.9.0 audit's ALL-E3, D-2377).
	 *
	 * @param mixed $attributes The variation's attributes, by name.
	 */
	private static function takesAny( mixed $attributes ): bool {
		return in_array( '', Cast::map( $attributes ), true );
	}

	/**
	 * Whether a shopper could buy the part. Whether a plugin keeps it out is asked last, of a part that is otherwise one.
	 *
	 * @param Read                                                             $part  The part.
	 * @param array{status: string, visibility: string, password: string}|null $owner The product it is listed as: itself, or
	 *                                                                              a variation's product.
	 */
	private static function sellable( array $part, ?array $owner ): bool {
		return null !== $owner
			&& ! $part['variable'] && ! $part['kit']
			&& 'publish' === $part['status']
			&& 'publish' === $owner['status']
			&& 'hidden' !== $owner['visibility']
			&& '' === $owner['password']
			&& $part['purchasable']
			&& ( $part['available'] )();
	}
}
