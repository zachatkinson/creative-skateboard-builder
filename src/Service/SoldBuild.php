<?php
/**
 * A build as it is sold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A build as it is sold, gathered for the kit's order item from the kit and the cart's line, then kept as the
 * order's snapshot by `OrderBuilds::snapshot()`. A class of its own, as 1.6.0's `OrderBuilds` has no such method, and a
 * request that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class SoldBuild {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits        $kits   The shop's kits, for each slot's label and the kit's words.
	 * @param OrderBuilds $orders Keeps the snapshot.
	 */
	public function __construct( private Kits $kits, private OrderBuilds $orders ) {}

	/**
	 * A build as it is sold, gathered for the kit's order item: each slot's label as the kit names it, the part's
	 * name and SKU as the cart held them, and the kit's lead time, returns notice and assembly days. Each of the
	 * owner's words is said through `$said`, which the hook answers with the translation filters the shopper read
	 * them through; a slot the kit no longer has is kept by its key (the 1.6.0 audit's S4-17, D-1215).
	 *
	 * @since 1.7.0
	 *
	 * @param Build                                           $build    The build.
	 * @param array<string, array{name: string, sku: string}> $products Each slot's part as the cart held it, by the slot's key.
	 * @param Closure(string, string, string): string         $said     The owner's words as the shopper reads them: the
	 *                                                                  text, `label`, `lead_time` or `returns_notice`,
	 *                                                                  and the slot's key for a label.
	 * @return array{schema_version: int, kit: int, assembly: bool, picks: array<string, array{label: string, name: string, sku: string, part: int, quantity: int, specs: array<string, string>}>, lead_time: string, returns_notice: string, lead_days: string, assembly_choice: string}
	 */
	public function of( Build $build, array $products, Closure $said ): array {
		$kit    = $this->kits->kit( $build->kit );
		$labels = array();
		foreach ( array_keys( $build->picks ) as $key ) {
			$slot = $kit?->slots->get( $key );
			if ( null !== $slot ) {
				$labels[ $key ] = $said( $slot->label, 'label', $slot->key );
			}
		}
		$text = static fn( string $words, string $field ): string => '' === $words ? '' : $said( $words, $field, '' );
		return $this->orders->snapshot(
			$build,
			$labels,
			array_map( static fn( array $product ): string => $product['name'], $products ),
			array_map( static fn( array $product ): string => $product['sku'], $products ),
			$text( $kit->assembly->leadTime ?? '', 'lead_time' ),
			$text( $kit->assembly->returnsNotice ?? '', 'returns_notice' ),
			// The assembly time in business days, as the shopper's delivery date was counted from it (#142).
			$kit?->settings->leadDays?->stored() ?? ''
		);
	}
}
