<?php
/**
 * The Orders and Products lists' views the Overview links to, and their queries.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ToApprove;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\OrdersListAddress;
use CreativeBranding\SkateboardBuilder\Support\Queried;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use CreativeBranding\SkateboardBuilder\Support\ToApproveKeys;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4066, D-4070): the Orders list gains a view, "Graphics to approve", at `cbuild_to_approve=1`, which
 * lists what the Overview's tile counts, with HPOS on (its own list's query) or off (WordPress's posts list); the
 * Products list, at `cbuild_takes_graphic=1`, lists the decks that take a shopper's graphic, named by a view of its
 * own (D-4112). wp-admin's alone: no REST request reads a list's views or its query (the 1.14.0 audit's A-6, D-4142).
 *
 * @since 1.14.0
 */
final class ListViews implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(): GraphicsToApprove $approve  The orders with a graphic to approve, built when a list is drawn.
	 * @param Closure(): ShopStanding      $standing The decks that take a graphic, counted, built likewise: every
	 *                                               admin request builds this hookable (D-4142).
	 */
	public function __construct( private Closure $approve, private Closure $standing ) {}

	/**
	 * Attach.
	 *
	 * @since 1.14.0
	 */
	public function register(): void {
		foreach ( OrdersListAddress::screens() as $screen ) {
			// wp-admin/includes/class-wp-list-table.php:554 in WordPress 7.2.
			add_filter( "views_{$screen}", array( $this, 'views' ), 20, 1 );
		}
		// The Products list's view of the decks that take a graphic (D-4112).
		add_filter( 'views_edit-product', array( $this, 'decks' ), 20, 1 );
		// src/Internal/Admin/Orders/ListTable.php:433 in WooCommerce 11.4.0, with HPOS on.
		add_filter( 'woocommerce_shop_order_list_table_prepare_items_query_args', array( $this, 'orders' ), 20, 1 );
		// wp-includes/class-wp.php:408, the posts lists, after WooCommerce's own at 10, which replaces `meta_query`.
		add_filter( 'request', array( $this, 'request' ), 20, 1 );
	}

	/**
	 * The Orders list's views, with the graphics to approve where an order waits, marked current where it is the one
	 * shown.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $views The list's views, by key.
	 * @return mixed
	 */
	public function views( mixed $views ): mixed {
		return self::view( $views, ToApproveKeys::PARAM, Links::ordersUrl( ... ), ListNames::approve(), ( $this->approve )()->count() );
	}

	/**
	 * The Products list's views, with the decks that take a graphic where a deck does, marked current where it is the
	 * one shown, so the list names the filter the Overview's tile opens it at (D-4112).
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $views The list's views, by key.
	 * @return mixed
	 */
	public function decks( mixed $views ): mixed {
		return self::view( $views, Links::DECKS, Links::decksUrl( ... ), ListNames::decks(), ( $this->standing )()->decks() );
	}

	/**
	 * The HPOS list's query, held to the orders with a graphic to approve where the view asks, as the Overview counts
	 * them (`ToApproveKeys::query()`); a status the list was asked for is kept.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $args The query's arguments, for `wc_get_orders()`.
	 * @return mixed
	 */
	public function orders( mixed $args ): mixed {
		if ( ! is_array( $args ) || ! self::asked( ToApproveKeys::PARAM ) ) {
			return $args;
		}
		$held = ToApproveKeys::query( ToApprove::listed( array_keys( wc_get_order_statuses() ) ) );
		if ( '' !== Queried::key( 'status' ) && 'all' !== Queried::key( 'status' ) ) {
			unset( $held['status'] );
		}
		return $held + $args;
	}

	/**
	 * A posts list's query: the Orders list's with HPOS off, as `orders()` holds the HPOS one; the Products list's,
	 * held to the decks that take a graphic where asked. Another plugin's `meta_query` is kept beside it.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $vars The query's variables.
	 * @return mixed
	 */
	public function request( mixed $vars ): mixed {
		if ( ! is_array( $vars ) || ! is_admin() ) {
			return $vars;
		}
		// The list's post type from its own query, a public query variable, not WordPress's `$typenow` global (the
		// rotation read's ROT-A-102).
		$type  = is_string( $vars['post_type'] ?? null ) ? $vars['post_type'] : '';
		$wants = array(
			'shop_order' => array( ToApproveKeys::PARAM, ToApproveKeys::clause( ... ) ),
			'product'    => array( Links::DECKS, self::deck( ... ) ),
		)[ $type ] ?? null;
		if ( null === $wants || ! self::asked( $wants[0] ) ) {
			return $vars;
		}
		$meta               = is_array( $vars['meta_query'] ?? null ) ? $vars['meta_query'] : array();
		$meta[]             = ( $wants[1] )();
		$vars['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The view asked for, a key few posts carry.
		if ( 'shop_order' === $type && in_array( $vars['post_status'] ?? '', array( '', 'all' ), true ) ) {
			$vars['post_status'] = ToApprove::listed( array_keys( wc_get_order_statuses() ) );
		}
		return $vars;
	}

	/**
	 * The Products list's clause: the decks that take a graphic.
	 *
	 * @return array{key: string, value: string}
	 */
	private static function deck(): array {
		return array(
			'key'   => GraphicKeys::DECK,
			'value' => TakesGraphic::YES,
		);
	}

	/**
	 * A list's views with one of the builder's added, its count beside it, as WordPress writes its own: shown where it
	 * lists something or is the one asked for, and then current in place of the view that was.
	 *
	 * @param mixed             $views The list's views, by key.
	 * @param string            $param The view's query parameter, its key too.
	 * @param Closure(): string $url The view's address, made only where the view is shown.
	 * @param string            $label The view's name.
	 * @param int               $count How many it lists.
	 * @return mixed
	 */
	private static function view( mixed $views, string $param, Closure $url, string $label, int $count ): mixed {
		$current = self::asked( $param );
		if ( ! is_array( $views ) || ( 0 === $count && ! $current ) ) {
			return $views;
		}
		if ( $current ) {
			foreach ( $views as $key => $view ) {
				$views[ $key ] = is_string( $view ) ? str_replace( array( ' class="current"', ' aria-current="page"' ), '', $view ) : $view;
			}
		}
		$views[ $param ] = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
			esc_url( $url() ),
			$current ? ' class="current" aria-current="page"' : '',
			esc_html( $label ),
			esc_html( PlainNumber::of( $count ) )
		);
		return $views;
	}

	/**
	 * Whether the address asks for a list's view: its parameter is `1`.
	 *
	 * @param string $param The parameter.
	 */
	private static function asked( string $param ): bool {
		return 1 === Queried::number( $param );
	}
}
