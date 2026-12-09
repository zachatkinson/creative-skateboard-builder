<?php
/**
 * The order that holds a shopper's graphic, on its post.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Port\GraphicHolds;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use DateTimeImmutable;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes the orders into the graphic's own meta, `orders`, `order` and `released` in `_cbuild_graphic`, as
 * `PostGraphics` reads them (D-2101, D-2205, D-2507), and the first order into the post's parent, the indexed column
 * that counts the graphics no order holds (D-2220): the post found by its token, as that class finds it. `order` is the
 * first order still holding it, or 0, so 1.9.0's reading of a graphic, the eraser's among them, sees one let go as one
 * no order holds.
 *
 * @since 1.10.0
 */
final class PostGraphicHolds implements GraphicHolds {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order's ID.
	 */
	public function hold( string $token, int $order ): void {
		if ( $order < 1 ) {
			return;
		}
		foreach ( self::found( $token ) as $id => $meta ) {
			$orders = self::orders( $meta );
			if ( ! in_array( $order, $orders, true ) ) {
				$orders[] = $order;
			}
			self::keep( $id, $meta, $orders, '' );
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string            $token The graphic's token.
	 * @param int               $order The order's ID.
	 * @param DateTimeImmutable $at    When, on the Clock.
	 */
	public function release( string $token, int $order, DateTimeImmutable $at ): void {
		foreach ( self::found( $token ) as $id => $meta ) {
			$held = self::orders( $meta );
			if ( ! in_array( $order, $held, true ) ) {
				continue;
			}
			$orders = array_values( array_diff( $held, array( $order ) ) );
			// Each let-go is kept, so the unordered clock runs from the last to let go even while a completed order holds it
			// (A4's audit, A-4, D-2689).
			self::keep( $id, $meta, $orders, Moment::write( $at ) );
		}
	}

	/**
	 * The graphic's post, by its token, with its meta; none for a token that is not one.
	 *
	 * @param string $token The graphic's token.
	 * @return array<int, array<string, mixed>>
	 */
	private static function found( string $token ): array {
		if ( ! GraphicToken::is( $token ) ) {
			return array();
		}
		$found = new WP_Query(
			array(
				'post_type'              => GraphicKeys::POST_TYPE,
				'post_status'            => 'private',
				'name'                   => $token,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
		$posts = array();
		foreach ( Cast::ints( $found->posts ) as $id ) {
			$posts[ $id ] = Cast::map( get_post_meta( $id, GraphicKeys::META, true ) );
		}
		return $posts;
	}

	/**
	 * The orders holding it: from 1.10.0 its list, else the one order 1.9.0 kept.
	 *
	 * @param array<string, mixed> $meta Its meta.
	 * @return list<int>
	 */
	private static function orders( array $meta ): array {
		$orders = array_values( array_filter( Cast::ints( $meta['orders'] ?? null ), static fn( int $order ): bool => $order > 0 ) );
		$first  = Cast::int( $meta['order'] ?? null );
		return array() === $orders && $first > 0 ? array( $first ) : $orders;
	}

	/**
	 * Writes the orders, the first of them as the order and the post's parent, and when they let it go.
	 *
	 * @param int                  $id       The post's ID.
	 * @param array<string, mixed> $meta     Its meta.
	 * @param list<int>            $orders   The orders holding it.
	 * @param string               $released When the last let it go, as `Moment` writes it, or empty.
	 */
	private static function keep( int $id, array $meta, array $orders, string $released ): void {
		$meta['orders']   = $orders;
		$meta['order']    = $orders[0] ?? 0;
		$meta['released'] = $released;
		// As PostGraphics writes it: through the post's own meta input, which expects slashed data.
		wp_update_post(
			wp_slash(
				array(
					'ID'          => $id,
					'post_parent' => $meta['order'],
					'meta_input'  => array( GraphicKeys::META => $meta ),
				)
			)
		);
	}
}
