<?php
/**
 * The shop's mixed wheel packs.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Wheels in this pack" and the "Mixed pack" tick of a wheel product, stored as `Support\PackMeta` says (M18, L2-3,
 * D-1901), for the Part specs panel, the specs import and export, and the Catalogue check.
 *
 * @since 1.8.0
 */
interface WheelPacks {

	/**
	 * The prefix a sheet gives a product named by its ID, as WooCommerce's own product CSV names one.
	 *
	 * @since 1.8.0
	 */
	public const string BY_ID = 'id:';

	/**
	 * Which of these products are published wheel parts: a product or variation that is published, a variation's
	 * product too, and that a kit's wheels slot takes.
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts Products' and variations' IDs.
	 * @return list<int> Those that are, in the order asked.
	 */
	public function wheelParts( int ...$parts ): array;

	/**
	 * What these products store as a pack, for those that hold one.
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$packs Products' IDs.
	 * @return array<int, array{wheels: list<int>, mixed: bool}>
	 */
	public function held( int ...$packs ): array;

	/**
	 * Every product, in the bin or not, that holds a pack.
	 *
	 * @since 1.8.0
	 *
	 * @return array<int, array{wheels: list<int>, mixed: bool}> By product ID, in ID order.
	 */
	public function all(): array;

	/**
	 * List these wheels in a product's pack, in place of those it listed, with the tick given or, given none, the
	 * one it had; no wheel and no tick takes the pack off. Saved through the product, as a change on its screen is.
	 * The one writer of a pack, for the Part specs panel and the specs import (D-2010).
	 *
	 * @since 1.8.0
	 *
	 * @param int       $pack   The product's ID.
	 * @param list<int> $wheels The wheels, in order, already held to `Service\PackWheels`.
	 * @param bool|null $ticked The "Mixed pack" tick, or null to keep the one it had.
	 */
	public function write( int $pack, array $wheels, ?bool $ticked = null ): void;

	/**
	 * Each of these products' SKUs, '' where it has none. How a sheet names a product from it is
	 * `Service\PackColumn::listed()`'s, the one rule.
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts Products' and variations' IDs.
	 * @return array<int, string> By ID, for those that are products.
	 */
	public function skus( int ...$parts ): array;
}
