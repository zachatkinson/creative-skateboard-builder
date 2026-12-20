<?php
/**
 * A part's look assembled from what the shop holds: its values, their names and its menu order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeTaxonomy;
use CreativeBranding\SkateboardBuilder\Port\LookFact;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooPartLooks' rules for a look (D-661): a variation's values are the ones it was chosen by, then its product's that
 * no variation is chosen by; a product's are all of its own; each value is named by its term, or by its slug where the
 * term is gone; and a look's menu order is its product's. WooPartLooks reads the products, posts and terms through
 * WooCommerce and WordPress, so the rules are unit tested apart from them (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `WooPartLooks::chosen()`, part of `::readPart()`, `::fresh()`, `::labels()` and
 *              `::looks()`.
 */
final class LookParts {

	/**
	 * A part's values, by taxonomy.
	 *
	 * @since 1.9.0
	 *
	 * @param bool                                                                 $variation Whether the part is a variation.
	 * @param mixed                                                                $chosen    A variation's own attributes, as
	 *                                                                                        WooCommerce holds them: a value by name.
	 * @param list<array{0: string, 1: bool, 2: bool, 3: Closure(): list<string>}> $held      The product's attributes: each
	 *                                                                         one's name, whether it is a taxonomy's,
	 *                                                                         whether variations are chosen by it, and
	 *                                                                         its terms' slugs, read only where asked.
	 * @return array<string, list<string>>
	 */
	public static function attributes( bool $variation, mixed $chosen, array $held ): array {
		$attributes = array();
		foreach ( $variation && is_array( $chosen ) ? $chosen : array() as $taxonomy => $value ) {
			if ( is_string( $taxonomy ) && AttributeTaxonomy::is( $taxonomy ) && is_string( $value ) && '' !== $value ) {
				$attributes[ $taxonomy ] = array( $value );
			}
		}
		foreach ( $held as [ $name, $taxonomy, $varies, $slugs ] ) {
			// A variation's own values are the ones it chose: an attribute its product varies by and it leaves at "Any"
			// says nothing of it.
			if ( ! $taxonomy || isset( $attributes[ $name ] ) || ( $variation && $varies ) ) {
				continue;
			}
			$read = $slugs();
			if ( array() !== $read ) {
				$attributes[ $name ] = $read;
			}
		}
		return $attributes;
	}

	/**
	 * The values the looks hold, by taxonomy: each slug once.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int, array{attributes: array<string, list<string>>}> $looks The looks read.
	 * @return array<string, list<string>>
	 */
	public static function asked( array $looks ): array {
		$asked = array();
		foreach ( $looks as $look ) {
			foreach ( $look['attributes'] as $taxonomy => $slugs ) {
				foreach ( $slugs as $slug ) {
					$asked[ $taxonomy ][ $slug ] = $slug;
				}
			}
		}
		return array_map( 'array_values', $asked );
	}

	/**
	 * The looks, each value named: by its term's name, or its slug where there is none.
	 *
	 * @since 1.9.0
	 *
	 * A look's other fields pass through as they were; its caller reads the result as plain arrays, so no template
	 * keeps their shape (a template cannot, once `labels` is written to: PHPStan 2.4, #358).
	 *
	 * @param array<int, array{attributes: array<string, list<string>>, labels: array<string, array<string, string>>}> $looks  The looks read.
	 * @param array<string, array<string, string>>                                                                     $labels The terms' names, by taxonomy and slug.
	 * @return array<int, array<mixed>>
	 */
	public static function named( array $looks, array $labels ): array {
		foreach ( $looks as $id => $one ) {
			foreach ( $one['attributes'] as $taxonomy => $slugs ) {
				foreach ( $slugs as $slug ) {
					$looks[ $id ]['labels'][ $taxonomy ][ $slug ] = $labels[ $taxonomy ][ $slug ] ?? $slug;
				}
			}
		}
		return $looks;
	}

	/**
	 * The looks of the parts that have one, in the parts' order, each with its product's menu order.
	 *
	 * @since 1.9.0
	 *
	 * @param list<int>            $ids   The parts, in order.
	 * @param array<int, LookFact> $facts Their looks, by ID.
	 * @param Closure(int): int    $order A part's product's menu order.
	 * @return array<int, LookFact>
	 */
	public static function ordered( array $ids, array $facts, Closure $order ): array {
		$ordered = array();
		foreach ( $ids as $id ) {
			$fact = $facts[ $id ] ?? null;
			if ( null !== $fact ) {
				$ordered[ $id ] = new LookFact( $fact->product, $fact->photo, $fact->layer, $fact->name, $fact->attributes, $fact->labels, $fact->featured, $fact->sales, $fact->created, $order( $id ) );
			}
		}
		return $ordered;
	}
}
