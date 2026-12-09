<?php
/**
 * The plugin's own hooks' factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Cli\CheckCommand;
use CreativeBranding\SkateboardBuilder\Cli\ReindexCommand;
use CreativeBranding\SkateboardBuilder\Cli\SpecsCommand;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Hooks\CliCommands;
use CreativeBranding\SkateboardBuilder\Hooks\GraphicHooks;
use CreativeBranding\SkateboardBuilder\Hooks\ImportHooks;
use CreativeBranding\SkateboardBuilder\Hooks\IndexHooks;
use CreativeBranding\SkateboardBuilder\Hooks\KitHooks;
use CreativeBranding\SkateboardBuilder\Hooks\PictureHooks;
use CreativeBranding\SkateboardBuilder\Hooks\SpecTableHooks;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\KitCache;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Privacy\GraphicPrivacyHooks;
use CreativeBranding\SkateboardBuilder\Privacy\PrivacyHooks;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\KitVisibility;
use CreativeBranding\SkateboardBuilder\Service\PartsUpkeepJobs;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedSources;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the hooks that answer the shop's background events, each one's services made when one of them fires.
 *
 * @since 1.7.0
 */
final class HooksWiring {

	/**
	 * The background hooks' services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			// The kit's class is an adapter's, which a Hookable may not name.
			KitHooks::class            => static fn( Container $c ): object => new KitHooks( KitProduct::class, new KitVisibility( Options::productTypes(), self::kitIds( $c ) ) ),
			IndexHooks::class          => static fn( Container $c ): object => new IndexHooks( $c->lazy( IndexJobs::class ), $c->get( SavedSources::class ), $c->lazy( PartsUpkeepJobs::class ) ),
			// The kits answer for what is kept of their parts: one object under both ports (S2-19, D-1823).
			KitCache::class            => static fn( Container $c ): object => $c->get( Kits::class ),
			CardHooks::class           => static fn( Container $c ): object => new CardHooks( $c->lazy( PartCards::class ), $c->lazy( KitCache::class ), $c->lazy( CheckRuns::class ) ),
			SpecTableHooks::class      => static fn( Container $c ): object => new SpecTableHooks( $c->lazy( IndexJobs::class ) ),
			PictureHooks::class        => static fn( Container $c ): object => new PictureHooks( $c->lazy( ComposedPictures::class ) ),
			ImportHooks::class         => static fn( Container $c ): object => new ImportHooks( $c->lazy( SpecImport::class ) ),
			// Saved builds' services are built when a privacy tool, a deletion or an email asks.
			PrivacyHooks::class        => static fn( Container $c ): object => new PrivacyHooks( $c->lazy( SavedBuilds::class ), $c->lazy( ErasedBuilds::class ) ),
			// Shoppers' graphics' services are built when their job, a privacy tool or a deletion asks (1.9.0).
			GraphicHooks::class        => static fn( Container $c ): object => new GraphicHooks( $c->lazy( GraphicPurge::class ), $c->lazy( GraphicLeftovers::class ) ),
			GraphicPrivacyHooks::class => static fn( Container $c ): object => new GraphicPrivacyHooks( $c->lazy( GraphicPrivacy::class ), $c->lazy( Logger::class ) ),
			// The commands' graphs are built when WP-CLI is asked for one of them, not on every WP-CLI call (S12-8).
			CliCommands::class         => static fn( Container $c ): object => new CliCommands( $c->lazy( SpecsCommand::class ), $c->lazy( CheckCommand::class ), $c->lazy( ReindexCommand::class ) ),
		);
	}

	/**
	 * The kits' IDs, read when a kit's visibility is first asked.
	 *
	 * @param Container $c The container.
	 * @return Closure(): list<int>
	 */
	private static function kitIds( Container $c ): Closure {
		return static fn(): array => $c->get( Kits::class )->ids();
	}
}
