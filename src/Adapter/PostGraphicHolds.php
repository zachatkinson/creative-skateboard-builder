<?php
/**
 * The order that holds a shopper's graphic, on its post.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Port\GraphicHolds;
use CreativeBranding\SkateboardBuilder\Port\GraphicMetaSwap;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use DateTimeImmutable;
use WP_Post;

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
	 * How many times a change is tried where another request changed the list between the read and the write.
	 */
	private const int TRIES = 3;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicMetaSwap $meta   Writes the record only over what was read.
	 * @param Logger          $logger Where a hold that could not be kept is said.
	 */
	public function __construct( private GraphicMetaSwap $meta, private Logger $logger ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order's ID.
	 * @throws PluginException Where the hold could not be kept.
	 */
	public function hold( string $token, int $order ): void {
		if ( $order < 1 ) {
			return;
		}
		$this->change(
			$token,
			$order,
			static fn( array $held ): array => array( in_array( $order, $held, true ) ? $held : array( ...$held, $order ), '' )
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string            $token The graphic's token.
	 * @param int               $order The order's ID.
	 * @param DateTimeImmutable $at    When, on the Clock.
	 * @throws PluginException Where the release could not be kept.
	 */
	public function release( string $token, int $order, DateTimeImmutable $at ): void {
		// Each let-go is kept, so the unordered clock runs from the last to let go even while a completed order holds it
		// (A4's audit, A-4, D-2689). An order that does not hold it changes nothing.
		$this->change(
			$token,
			$order,
			static fn( array $held ): ?array => in_array( $order, $held, true ) ? array( array_values( array_diff( $held, array( $order ) ) ), Moment::write( $at ) ) : null
		);
	}

	/**
	 * Change the list of orders on the graphic's post from the list as it is read, and write it only where the meta is
	 * still what was read: two requests that each read, changed and wrote the list lost one's change, a hold among
	 * them, and the graphic went on the unordered clock while an order held it (the whole pass's ALL-E13, D-2838). A
	 * write another request got ahead of is read again and tried again; one that still fails is logged and thrown.
	 *
	 * @param string                                              $token The graphic's token.
	 * @param int                                                 $order The order, for the log.
	 * @param Closure(list<int>): (array{list<int>, string}|null) $next  The orders and the release to write, from the
	 *                                                                  orders read; null to leave it as it is.
	 * @throws PluginException Where the list could not be written.
	 */
	private function change( string $token, int $order, Closure $next ): void {
		foreach ( self::posts( $token ) as $id ) {
			if ( ! $this->changed( $id, $next ) ) {
				$this->logger->log(
					Logger::ERROR,
					'The orders that hold a shopper\'s graphic could not be written, so its retention may not count this order.',
					array(
						'graphic' => $id,
						'order'   => $order,
					)
				);
				throw new PluginException( 'The orders that hold a graphic could not be written.' );
			}
		}
	}

	/**
	 * Whether one post's list was changed, or needed no change.
	 *
	 * @param int                                                 $id   The post's ID.
	 * @param Closure(list<int>): (array{list<int>, string}|null) $next The change.
	 */
	private function changed( int $id, Closure $next ): bool {
		for ( $try = 0; $try < self::TRIES; ++$try ) {
			// Past the object cache from the second try: what another request wrote is in the table.
			if ( $try > 0 ) {
				wp_cache_delete( $id, 'post_meta' );
			}
			$read = get_post_meta( $id, GraphicKeys::META, true );
			$meta = Cast::map( $read );
			$held = self::orders( $meta );
			$to   = $next( $held );
			// Nothing to change in the list: the parent still follows it, as a try whose meta was written and whose
			// parent was refused leaves the next try nothing to change, and the parent naming an order gone (ROT-S-8).
			if ( null === $to ? $this->parented( $id, $held[0] ?? 0 ) : $this->keep( $id, $read, $meta, $to[0], $to[1] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The IDs of the graphic's posts, by its token; none for a token that is not one.
	 *
	 * @param string $token The graphic's token.
	 * @return list<int>
	 */
	private static function posts( string $token ): array {
		if ( ! GraphicToken::is( $token ) ) {
			return array();
		}
		return array_map( static fn( WP_Post $post ): int => $post->ID, GraphicPosts::found( array( 'name' => $token ) ) );
	}

	/**
	 * The orders holding it, by the one rule the purge and the saved build's date read them by (ALL-E1, D-2974).
	 *
	 * @param array<string, mixed> $meta Its meta.
	 * @return list<int>
	 */
	private static function orders( array $meta ): array {
		return HoldingOrders::from( Cast::ints( $meta['orders'] ?? null ), Cast::int( $meta['order'] ?? null ) );
	}

	/**
	 * Writes the orders, the first of them as the order and the post's parent, and when they let it go: the record only
	 * where it is still what was read. Whether it was written.
	 *
	 * @param int                  $id       The post's ID.
	 * @param mixed                $read     Its meta exactly as read, which the write is held to.
	 * @param array<string, mixed> $meta     The same, as a map.
	 * @param list<int>            $orders   The orders holding it.
	 * @param string               $released When the last let it go, as `Moment` writes it, or empty.
	 */
	private function keep( int $id, mixed $read, array $meta, array $orders, string $released ): bool {
		$new             = $meta;
		$new['orders']   = $orders;
		$new['order']    = $orders[0] ?? 0;
		$new['released'] = $released;
		// Nothing to write where it says so already: an UPDATE of the same value changes no row.
		if ( $new !== $meta && ! $this->meta->swap( $id, $read, $new ) ) {
			return false;
		}
		return $this->parented( $id, $new['order'] );
	}

	/**
	 * Makes the post's parent the first order holding it, or none. Whether it is.
	 *
	 * @param int $id    The post's ID.
	 * @param int $order The first order holding it, or 0.
	 */
	private function parented( int $id, int $order ): bool {
		if ( (int) get_post_field( 'post_parent', $id ) === $order ) {
			return true;
		}
		$written = wp_update_post(
			array(
				'ID'          => $id,
				'post_parent' => $order,
			),
			true
		);
		return ! is_wp_error( $written );
	}
}
