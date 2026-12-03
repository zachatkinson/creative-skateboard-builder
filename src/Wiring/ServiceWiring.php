<?php
/**
 * The services' factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Adapter\AttributeSpecSource;
use CreativeBranding\SkateboardBuilder\Adapter\FieldSpecSource;
use CreativeBranding\SkateboardBuilder\Adapter\TableSpecSource;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Service\SavedSources;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the services whose constructor takes a list.
 *
 * @since 1.7.0
 */
final class ServiceWiring {

	/**
	 * The services that take a list.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			SavedSources::class => static fn(): object => new SavedSources( Options::SOURCE_META ),
			// The sources, each asked once per batch.
			SpecIndexer::class  => static fn( Container $c ): object => new SpecIndexer( $c->get( SpecIndex::class ), $c->get( ShopSettings::class ), $c->get( Clock::class ), $c->get( TableSpecSource::class ), $c->get( FieldSpecSource::class ), $c->get( AttributeSpecSource::class ) ),
		);
	}
}
