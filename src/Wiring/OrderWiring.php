<?php
/**
 * The order's factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Order\BuildBox;
use CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks;
use CreativeBranding\SkateboardBuilder\Order\OrderHooks;
use CreativeBranding\SkateboardBuilder\Order\OrdersList;
use CreativeBranding\SkateboardBuilder\Order\TicketPage;
use CreativeBranding\SkateboardBuilder\Order\WorkshopHooks;
use CreativeBranding\SkateboardBuilder\Order\WorkshopView;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\OrderBuilds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the order's hooks, each one's services made when an order, its screen or its email asks for them.
 *
 * @since 1.7.0
 */
final class OrderWiring {

	/**
	 * The order's services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			OrderHooks::class         => static fn( Container $c ): object => new OrderHooks( $c->lazy( OrderBuilds::class ), $c->lazy( Kits::class ) ),
			WorkshopHooks::class      => static fn( Container $c ): object => new WorkshopHooks( $c->lazy( BuildBox::class ), $c->lazy( TicketPage::class ), $c->lazy( OrdersList::class ) ),
			CustomerOrderHooks::class => static fn( Container $c ): object => new CustomerOrderHooks( $c->lazy( ComposedPictures::class ), $c->lazy( WorkshopView::class ) ),
		);
	}
}
