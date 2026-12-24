<?php
/**
 * Where the Overview's links lead: the Orders list's graphics to approve and the Products list's decks that take a
 * graphic; and WooCommerce Home's task, which leads to the Overview.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use Automattic\WooCommerce\Admin\Features\OnboardingTasks\Task;
use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskList;
use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskLists;
use Closure;
use CreativeBranding\SkateboardBuilder\Admin\SettingsTab;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ToApprove;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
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
 * Products list, at the same parameter's twin `cbuild_takes_graphic=1`, lists the decks that take a shopper's graphic,
 * named by a view of its own, "Decks that take a graphic", as the Orders list's is (D-4112).
 * WooCommerce Home's "Things to do next" gains "Set up the skateboard builder", done as the Overview's list is, from
 * `SetupState`, the one read both ask.
 *
 * @since 1.14.0
 */
final class Links {

	/**
	 * The Products list's query parameter: `cbuild_takes_graphic=1` lists the decks that take a shopper's graphic.
	 *
	 * @since 1.14.0
	 */
	public const string DECKS = 'cbuild_takes_graphic';

	/**
	 * The `extended` list's ID, WooCommerce's "Things to do next" (TaskLists.php:140 in 11.4.0).
	 */
	private const string LIST = 'extended';

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param GraphicsToApprove $approve  The orders with a graphic to approve.
	 * @param SetupState        $setup    How far the shop has set the builder up.
	 * @param ShopStanding      $standing The decks that take a graphic, counted.
	 */
	public function __construct( private GraphicsToApprove $approve, private SetupState $setup, private ShopStanding $standing ) {}

	/**
	 * The Orders list's address, its view of the graphics to approve, with HPOS on or off.
	 *
	 * @since 1.14.0
	 */
	public static function ordersUrl(): string {
		return add_query_arg( ToApproveKeys::PARAM, '1', OrdersListAddress::url() );
	}

	/**
	 * The Products list's address, its decks that take a graphic.
	 *
	 * @since 1.14.0
	 */
	public static function decksUrl(): string {
		return add_query_arg( self::DECKS, '1', self::productsUrl() );
	}

	/**
	 * The Products list's address, its kits.
	 *
	 * @since 1.14.0
	 */
	public static function kitsUrl(): string {
		return add_query_arg( 'product_type', Options::productTypes()[0], self::productsUrl() );
	}

	/**
	 * The Products list's address.
	 *
	 * @since 1.14.0
	 */
	public static function productsUrl(): string {
		return admin_url( 'edit.php?post_type=product' );
	}

	/**
	 * A new product's address.
	 *
	 * @since 1.14.0
	 */
	public static function newProductUrl(): string {
		return admin_url( 'post-new.php?post_type=product' );
	}

	/**
	 * The shop's settings tab for the builder, under WooCommerce > Settings.
	 *
	 * @since 1.14.0
	 */
	public static function settingsUrl(): string {
		return admin_url( 'admin.php?page=wc-settings&tab=' . SettingsTab::ID );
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
		return self::view( $views, ToApproveKeys::PARAM, self::ordersUrl( ... ), __( 'Graphics to approve', 'creative-skateboard-builder' ), $this->approve->count() );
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
		return self::view( $views, self::DECKS, self::decksUrl( ... ), __( 'Decks that take a graphic', 'creative-skateboard-builder' ), $this->standing->decks() );
	}

	/**
	 * The HPOS list's query, held to the orders with a graphic to approve where the view asks; a status the list was
	 * asked for is kept, or the statuses the tile counts are read.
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
		$args['meta_key']     = ToApproveKeys::META; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The view asked for, a key few orders carry.
		$args['meta_value']   = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As the key.
		$args['meta_compare'] = '=';
		if ( '' === Queried::key( 'status' ) || 'all' === Queried::key( 'status' ) ) {
			$args['status'] = ToApprove::listed( array_keys( wc_get_order_statuses() ) );
		}
		return $args;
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
		global $typenow;
		if ( ! is_array( $vars ) || ! is_admin() ) {
			return $vars;
		}
		$type  = is_string( $typenow ) ? $typenow : '';
		$wants = array(
			'shop_order' => array( ToApproveKeys::PARAM, ToApproveKeys::META, '1' ),
			'product'    => array( self::DECKS, GraphicKeys::DECK, TakesGraphic::YES ),
		)[ $type ] ?? null;
		if ( null === $wants || ! self::asked( $wants[0] ) ) {
			return $vars;
		}
		$meta               = is_array( $vars['meta_query'] ?? null ) ? $vars['meta_query'] : array();
		$meta[]             = array(
			'key'   => $wants[1],
			'value' => $wants[2],
		);
		$vars['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The view asked for, a key few posts carry.
		if ( 'shop_order' === $type && in_array( $vars['post_status'] ?? '', array( '', 'all' ), true ) ) {
			$vars['post_status'] = ToApprove::listed( array_keys( wc_get_order_statuses() ) );
		}
		return $vars;
	}

	/**
	 * Add "Set up the skateboard builder" to WooCommerce Home's "Things to do next". Where WooCommerce has no task
	 * lists, its admin or its onboarding feature turned off, or the shop hid the list, nothing is added and nothing
	 * fails (D-4066). The list's own switch and the shop's hiding are read (TaskList.php:93 and :161 in WooCommerce
	 * 11.4.0), not `is_visible()` (:171), which is false while the list has no task to show, as a new shop's may not.
	 *
	 * @since 1.14.0
	 */
	public function task(): void {
		if ( ! class_exists( TaskLists::class ) || ! class_exists( Task::class ) ) {
			return;
		}
		$list = TaskLists::get_list( self::LIST );
		if ( $list instanceof TaskList && true === $list->visible && ! $list->is_hidden() && null === TaskLists::get_task( SetupTask::ID ) ) {
			TaskLists::add_task( self::LIST, new SetupTask( $list, $this->setup ) );
		}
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
