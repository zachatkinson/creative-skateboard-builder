<?php
/**
 * What is kept of the kits' parts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What is kept of each part a kit offers, between requests (D-116): told when a part or a term moved, and filled in
 * the background. The kits' own reads are `Port\Kits` (the 1.6.0 audit's S2-19, D-1823).
 *
 * @since 1.7.0
 */
interface KitCache {

	/**
	 * Forget what is kept of these products and variations, or of every one when none is named.
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void;

	/**
	 * Read these products and variations from the shop now and keep what a build is told of them, for the prices
	 * a visitor nothing is known of is shown: the background job's work, so that no visitor's request does it
	 * (issue #28). A product no kit's slot could offer is passed over.
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function warm( int ...$ids ): void;

	/**
	 * A term of this taxonomy was edited or deleted: forget what is kept that it is written into.
	 *
	 * @since 1.7.0
	 *
	 * @param string $taxonomy The taxonomy.
	 */
	public function termMoved( string $taxonomy ): void;
}
