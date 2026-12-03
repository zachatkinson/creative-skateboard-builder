<?php
/**
 * The install's factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Hooks\InstallHooks;
use CreativeBranding\SkateboardBuilder\Install\Migrations\InlineRule;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRegistry;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRunner;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RenditionsMigration;
use CreativeBranding\SkateboardBuilder\Install\Migrations\UnsizedRenditionsMigration;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\RenditionBatches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the migrations and the hooks that run them, the runner only when a request has one to run (S12-8).
 *
 * @since 1.7.0
 */
final class InstallWiring {

	/**
	 * The install's services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			MigrationRegistry::class          => static function ( Container $c ): object {
				$migrations = array();
				foreach ( MigrationRegistry::CLASSES as $class ) {
					$migrations[] = $c->get( $class );
				}
				return new MigrationRegistry( ...$migrations );
			},
			RenditionsMigration::class        => static fn( Container $c ): object => new RenditionsMigration( $c->lazy( Reindex::class ), $c->get( Logger::class ), $c->lazy( RenditionBatches::class ) ),
			UnsizedRenditionsMigration::class => static fn( Container $c ): object => new UnsizedRenditionsMigration( $c->lazy( Reindex::class ), $c->get( Logger::class ), $c->lazy( RenditionBatches::class ) ),
			// The runner, its registry and the nine migrations are built when the schema is behind, not on every request.
			InstallHooks::class               => static fn( Container $c ): object => new InstallHooks( $c->lazy( MigrationRunner::class ), $c->get( InlineRule::class ), $c->lazy( Reindex::class ), $c->get( MigrationStore::class ) ),
		);
	}
}
