<?php
/**
 * Shoppers' graphics' ports and hookables.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Adapter;
use CreativeBranding\SkateboardBuilder\Cart;
use CreativeBranding\SkateboardBuilder\Front;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Hooks;
use CreativeBranding\SkateboardBuilder\Order;
use CreativeBranding\SkateboardBuilder\Port;
use CreativeBranding\SkateboardBuilder\Privacy;
use CreativeBranding\SkateboardBuilder\Repository;
use CreativeBranding\SkateboardBuilder\Rest;
use CreativeBranding\SkateboardBuilder\Scope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What Module A adds to the container's lists (spec: Your own graphic): each port's adapter, which `Bindings` adds to
 * its own, and the hookables with their scopes, which `Hookables` adds after its own.
 *
 * @since 1.9.0
 */
final class GraphicWiring {

	/**
	 * Port to adapter.
	 *
	 * @since 1.9.0
	 *
	 * @return array<class-string, class-string>
	 */
	public static function bindings(): array {
		return array(
			Port\GraphicStore::class      => Adapter\PostGraphics::class,
			Port\GraphicFiles::class      => Adapter\GraphicFolder::class,
			Port\OldGraphicFiles::class   => Adapter\GraphicFolderWalk::class,
			Port\ReviewTold::class        => Order\ReviewDecisions::class,
			Port\GraphicImages::class     => Adapter\WpGraphicImages::class,
			Port\SentFiles::class         => Adapter\PhpSentFiles::class,
			Port\GraphicOwners::class     => Adapter\WooGraphicOwners::class,
			Port\GraphicOrders::class     => Adapter\WooGraphicOrders::class,
			Port\GraphicTerms::class      => Adapter\OptionGraphicTerms::class,
			Port\GraphicDecks::class      => Adapter\WooGraphicDecks::class,
			Port\PlacedArts::class        => Adapter\WooPlacedArts::class,
			Port\CartArts::class          => Cart\CartBuildArts::class,
			Port\PrintTerms::class        => Adapter\OptionPrintTerms::class,
			Port\GraphicHolds::class      => Adapter\PostGraphicHolds::class,
			Port\GraphicMetaSwap::class   => Repository\GraphicMetaRepository::class,
			Port\GraphicReviews::class    => Adapter\WooGraphicReviews::class,
			Port\ApprovalMarks::class     => Adapter\WooApprovalMarks::class,
			Port\GraphicsToApprove::class => Adapter\WooGraphicsToApprove::class,
			Port\ShopStanding::class      => Adapter\WooShopStanding::class,
			Port\LineRefunds::class       => Adapter\WooLineRefunds::class,
			Port\LineStock::class         => Adapter\WooLineStock::class,
			Port\LineTakeOff::class       => Adapter\WooLineTakeOff::class,
			Port\PaidBackLines::class     => Adapter\WooPaidBackLines::class,
			Port\OrderNotes::class        => Adapter\WooOrderNotes::class,
			Port\OrderStanding::class     => Adapter\WooOrderStanding::class,
			Port\PrintImages::class       => Adapter\WpPrintImages::class,
			Port\GraphicsUsed::class      => Adapter\WooGraphicsUsed::class,
			Port\GraphicsCarted::class    => Adapter\WooGraphicsCarted::class,
			Port\GraphicHandover::class   => Adapter\PostGraphicHandover::class,
			Port\GraphicsLeft::class      => Adapter\PostGraphicsLeft::class,
			Port\GraphicSessions::class   => Adapter\WooGraphicSessions::class,
			Port\ReviewLocks::class       => Repository\ReviewLockRepository::class,
			Port\GraphicStaff::class      => Adapter\WooGraphicStaff::class,
			Port\BilledOrders::class      => Adapter\WooBilledOrders::class,
			Port\PrintJobs::class         => Adapter\QueuedPrintJobs::class,
			Port\MailImages::class        => Adapter\WpMailImages::class,
		);
	}

	/**
	 * The hookables, with the scopes their hooks fire in.
	 *
	 * @since 1.9.0
	 *
	 * @return array<class-string<Hookable>, list<Scope>>
	 */
	public static function hookables(): array {
		return array(
			// A post type is registered on every request, and the retention's job runs wherever the queue does.
			Hooks\GraphicHooks::class          => array( Scope::Everywhere ),
			// The privacy tools answer over admin-ajax; an account is deleted from wp-admin, WP-CLI or a REST call.
			Privacy\GraphicPrivacyHooks::class => array( Scope::Everywhere ),
			// Graphics are uploaded, read and deleted through the REST API.
			Rest\GraphicRoute::class           => array( Scope::Rest ),
			// The editor places a graphic through the REST API (A2).
			Rest\PlacementRoute::class         => array( Scope::Rest ),
			// A build is added to the cart by the shop's form, wc-ajax and the Store API (A2).
			Cart\GraphicCartHooks::class       => array( Scope::Everywhere ),
			// From 1.13.0 a deck that takes the shopper's graphic goes to the cart only with it, on every route (#373).
			Cart\ArtRequiredHooks::class       => array( Scope::Everywhere ),
			Cart\DeckAloneHooks::class         => array( Scope::Everywhere ),
			// And its page sells it only with artwork (#373).
			Front\ArtworkStart::class          => array( Scope::Storefront ),
			// And in the shop's lists, the Store API's products among them (the M23 audit's F9, D-4017).
			Front\ArtworkLoop::class           => array( Scope::Storefront, Scope::Rest ),
			// The editor's plain form is sent to the builder's page (A2).
			Front\GraphicForm::class           => array( Scope::Storefront ),
			// A deck's order line keeps its graphic, by the classic checkout and the Store API's (A3).
			Order\GraphicOrderHooks::class     => array( Scope::Everywhere ),
			// Staff review a graphic on the order screen and through admin-post.php (A3).
			Order\GraphicReviewHooks::class    => array( Scope::Admin ),
			// The print file's job runs wherever the queue does (A3).
			Order\PrintFileHooks::class        => array( Scope::Everywhere ),
			// WooCommerce's mailer loads wherever an order changes or staff decide (D-2510).
			Order\GraphicEmailHooks::class     => array( Scope::Everywhere ),
		);
	}
}
