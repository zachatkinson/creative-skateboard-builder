<?php
/**
 * The classes that attach hooks.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Abilities;
use CreativeBranding\SkateboardBuilder\Admin;
use CreativeBranding\SkateboardBuilder\Cart;
use CreativeBranding\SkateboardBuilder\Front;
use CreativeBranding\SkateboardBuilder\Health;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Hooks;
use CreativeBranding\SkateboardBuilder\Order;
use CreativeBranding\SkateboardBuilder\Privacy;
use CreativeBranding\SkateboardBuilder\Rest;
use CreativeBranding\SkateboardBuilder\Scope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the classes that attach hooks, in registration order, each with the scopes its hooks can fire in (D-067).
 *
 * @since 1.7.0
 */
final class Hookables {

	/**
	 * Hookable classes in registration order, each with its scopes.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string<Hookable>, list<Scope>>
	 */
	public static function of(): array {
		// By area, each list in registration order (the 1.11.0 audit's ALL-F-14, D-3422).
		return self::storeHooks() + self::orderAndAdminHooks() + self::pageHooks() + GraphicWiring::hookables();
	}

	/**
	 * Installing, the index, the import, the picture, the kit's product and the cart.
	 *
	 * @return array<class-string<Hookable>, list<Scope>>
	 */
	private static function storeHooks(): array {
		return array(
			// `init`, `admin_init`, the migration job and a network's deleted site: any request.
			Hooks\InstallHooks::class   => array( Scope::Everywhere ),
			// A product is saved, sold or restocked, and a job runs, on any kind of request.
			Hooks\IndexHooks::class     => array( Scope::Everywhere ),
			Hooks\CardHooks::class      => array( Scope::Everywhere ),
			// A post type is registered on every request, and a table is saved from any.
			Hooks\SpecTableHooks::class => array( Scope::Everywhere ),
			// The import's job runs wherever the queue does.
			Hooks\ImportHooks::class    => array( Scope::Everywhere ),
			// A kit is added to the cart, and the picture's job runs, on any kind of request.
			Hooks\PictureHooks::class   => array( Scope::Everywhere ),
			// WooCommerce builds a product from its type's class wherever one is read.
			Hooks\KitHooks::class       => array( Scope::Everywhere ),
			// A build is added from a page, the Store API or admin-ajax, and the cart is read on all three.
			Cart\CartHooks::class       => array( Scope::Everywhere ),
			Cart\LineHooks::class       => array( Scope::Everywhere ),
			Cart\StoreHeldHooks::class  => array( Scope::Everywhere ),
			Cart\PriceHooks::class      => array( Scope::Everywhere ),
			Cart\ShowHooks::class       => array( Scope::Everywhere ),
			Cart\ShipHooks::class       => array( Scope::Everywhere ),
			Cart\ExpressHooks::class    => array( Scope::Everywhere ),
			Cart\AgainHooks::class      => array( Scope::Everywhere ),
			Cart\ThumbnailHooks::class  => array( Scope::Everywhere ),
			// From 1.13.0 who the board is for goes with a build's add, on every route, and onto the order's line (#380).
			Cart\BoardForHooks::class   => array( Scope::Everywhere ),
		);
	}

	/**
	 * The order, privacy, wp-admin, WP-CLI, Site Health and the REST routes.
	 *
	 * @return array<class-string<Hookable>, list<Scope>>
	 */
	private static function orderAndAdminHooks(): array {
		return array(
			// Both checkouts make the order, and its items are named on pages, in emails and in wp-admin.
			Order\OrderHooks::class           => array( Scope::Everywhere ),
			// Emails are sent from any kind of request: a checkout, a REST call, the queue, wp-admin.
			Order\CustomerOrderHooks::class   => array( Scope::Everywhere ),
			// The privacy tools answer over admin-ajax; an account is deleted from wp-admin, WP-CLI or a REST call.
			Privacy\PrivacyHooks::class       => array( Scope::Everywhere ),
			Order\WorkshopHooks::class        => array( Scope::Admin ),
			// WooCommerce's settings screen.
			Admin\SettingsHooks::class        => array( Scope::Admin ),
			Admin\PartSpecsHooks::class       => array( Scope::Admin ),
			Admin\BuildTabHooks::class        => array( Scope::Admin ),
			Admin\BuilderHooks::class         => array( Scope::Admin ),
			// From 1.14.0: the Orders and Products lists' views the Overview links to, wp-admin's alone (D-4142).
			Admin\Overview\ListViews::class   => array( Scope::Admin ),
			// WooCommerce Home's task, which Home also reads over REST, from its tasks route (D-4066, D-4111, D-4142).
			Admin\Overview\HomeTask::class    => array( Scope::Admin, Scope::Rest ),
			Hooks\CliCommands::class          => array( Scope::Cli ),
			// Site Health's page and Info tab are wp-admin's; its weekly check runs in cron, and WP-CLI can ask too. The
			// page asks for the Catalogue check's test over REST. The graphics' memory note goes with it (D-2283).
			Health\SiteHealth::class          => array( Scope::Admin, Scope::Cron, Scope::Cli, Scope::Rest ),
			Health\GraphicMemoryHealth::class => array( Scope::Admin, Scope::Cron, Scope::Cli, Scope::Rest ),
			// The state route, and the one filter that keeps every route's answers out of caches (COH-B4-5, D-2287).
			Rest\StateRoute::class            => array( Scope::Rest ),
			Rest\PrivateAnswers::class        => array( Scope::Rest ),
		);
	}

	/**
	 * The shopper's pages and the abilities.
	 *
	 * @return array<class-string<Hookable>, list<Scope>>
	 */
	private static function pageHooks(): array {
		return array(
			// The block is registered on every request, the editor's and the REST renderer's among them.
			Front\PageHooks::class                 => array( Scope::Everywhere ),
			// A deck's own product page.
			Front\StartButton::class               => array( Scope::Storefront ),
			// Robots and the canonical are printed in the head of a page the site shows a visitor.
			Front\SeoHooks::class                  => array( Scope::Storefront ),
			Front\ShareHooks::class                => array( Scope::Storefront ),
			// My builds' endpoint is a rewrite rule, made on `init` in any request; its forms are answered on a page.
			Front\SavedBuildHooks::class           => array( Scope::Everywhere ),
			// WordPress builds its abilities when something first asks for one, on any kind of request.
			Abilities\CatalogueCheckAbility::class => array( Scope::Everywhere ),
			Abilities\CheckBuildAbility::class     => array( Scope::Everywhere ),
			Abilities\PriceBuildAbility::class     => array( Scope::Everywhere ),
		);
	}
}
