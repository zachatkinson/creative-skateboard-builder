<?php
/**
 * How many graphics no order holds the site keeps, against Graphics the site keeps.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The count the site's limit is held against, read from the store and the shop's saved limit, for Site Health and the
 * settings card (Cowork's 1.9.0 review, #297, D-2732). Read on admin screens and in Site Health alone: no shopper's
 * page builds it.
 *
 * @since 1.10.0
 */
final readonly class GraphicCount {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore $store The graphics kept.
	 * @param GraphicTerms $terms The shop's limits.
	 */
	public function __construct( private GraphicStore $store, private GraphicTerms $terms ) {}

	/**
	 * The count now.
	 *
	 * @since 1.10.0
	 */
	public function now(): SiteCount {
		return new SiteCount( $this->store->unordered(), $this->terms->shown()->site );
	}
}
