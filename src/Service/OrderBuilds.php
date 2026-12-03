<?php
/**
 * A build on an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an order keeps of a build (spec: Cart, checkout and orders, Orders): the snapshot on the kit's item, which is
 * kept for as long as the order is, and which of an order's items belong to which. The hooks hand over what
 * WooCommerce's objects say and write what this answers (D-138).
 *
 * @since 0.5.0
 */
final class OrderBuilds {

	/**
	 * The snapshot's own version, in its `schema_version`: `schema/order-snapshot.json`. It moves when the
	 * snapshot's shape does, and not when the cart's build does.
	 *
	 * @since 0.5.0
	 */
	public const int SNAPSHOT_VERSION = 1;

	/**
	 * Constructor.
	 *
	 * @since 0.5.0
	 *
	 * @param Kits $kits The shop's kits and each slot's parts.
	 */
	public function __construct( private Kits $kits ) {}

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
	public function sold( Build $build, array $products, Closure $said ): array {
		$kit    = $this->kits->kit( $build->kit );
		$labels = array();
		foreach ( array_keys( $build->picks ) as $key ) {
			$slot = $kit?->slots->get( $key );
			if ( null !== $slot ) {
				$labels[ $key ] = $said( $slot->label, 'label', $slot->key );
			}
		}
		$text = static fn( string $words, string $field ): string => '' === $words ? '' : $said( $words, $field, '' );
		return $this->snapshot(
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

	/**
	 * A build as it is sold, for the order to keep: each slot's label and part, the part's name and SKU, how many of
	 * it one build takes and its specs as the shop has them at that moment, and the owner's words on an assembled build
	 * as the shopper read them. A part the shop can no longer read is kept with no specs, and a slot nobody gave a
	 * label or a name is kept by its key and with no name. WooCommerce keeps no SKU on an order item and reads the
	 * product's own, which a later edit changes and a deleted product loses, so the SKU the assembly ticket prints is
	 * kept here (milestone 8).
	 *
	 * @since 0.5.0
	 * @since 1.2.0 Takes the assembly time in business days, kept as `lead_days` (#142).
	 * @since 1.6.0 Keeps who chose assembly, the kit's AssemblyChoice, as `assembly_choice`: the shopper's for a kit
	 *              that no longer reads, as every kit's was before 1.5.0 (#204).
	 *
	 * @param Build                 $build  The build.
	 * @param array<string, string> $labels Each slot's label, by its key.
	 * @param array<string, string> $names  Each slot's part's name, by the slot's key.
	 * @param array<string, string> $skus   Each slot's part's SKU, by the slot's key; none where the part has none.
	 * @param string                $lead   The kit's lead time, as the shopper read it.
	 * @param string                $notice The kit's returns notice, as the shopper read it.
	 * @param string                $days   The kit's assembly time in business days, "2" or "2-4", or empty for none
	 *                                      (from 1.2.0, #142).
	 * @return array{schema_version: int, kit: int, assembly: bool, picks: array<string, array{label: string, name: string, sku: string, part: int, quantity: int, specs: array<string, string>}>, lead_time: string, returns_notice: string, lead_days: string, assembly_choice: string}
	 */
	public function snapshot( Build $build, array $labels, array $names, array $skus, string $lead, string $notice, string $days = '' ): array {
		$kit   = $this->kits->kit( $build->kit );
		$slots = $kit?->slots;
		$asked = array();
		foreach ( $build->picks as $key => $part ) {
			$slot = $slots?->get( $key );
			if ( null !== $slot ) {
				$asked[ $key ] = array( $slot, $part );
			}
		}
		$read  = $this->kits->picked( $asked );
		$picks = array();
		foreach ( $build->picks as $key => $part ) {
			$picks[ $key ] = array(
				'label'    => $labels[ $key ] ?? $key,
				'name'     => $names[ $key ] ?? '',
				'sku'      => $skus[ $key ] ?? '',
				'part'     => $part,
				'quantity' => $build->quantities[ $key ],
				'specs'    => isset( $read[ $key ] ) ? $read[ $key ]->specs->toIndex() : array(),
			);
		}
		return array(
			'schema_version'  => self::SNAPSHOT_VERSION,
			'kit'             => $build->kit,
			'assembly'        => $build->assembly,
			'picks'           => $picks,
			// Both are about assembly, and are kept for a build the shop assembles alone.
			'lead_time'       => $build->assembly ? $lead : '',
			'returns_notice'  => $build->assembly ? $notice : '',
			// From 1.2.0, after 1.1.0's keys, and so too about assembly (#142).
			'lead_days'       => $build->assembly ? $days : '',
			// From 1.6.0: who chose assembly as the build was sold, so a never-assembled kit's lines say nothing of it
			// whatever the kit says later (#204).
			'assembly_choice' => ( $kit->settings->assembly ?? AssemblyChoice::Shopper )->value,
		);
	}

	/**
	 * How an order's builds are tied by their items' IDs: each part's kit's item, and each kit's parts' items in
	 * the order's own order. Only what is not already so is answered, so asking again of an order that is tied
	 * answers nothing.
	 *
	 * @since 0.5.0
	 *
	 * @param array<int, array{build: string, kit: bool, parent: int, children: mixed}> $items By item ID, the items
	 *                                      of a build: its identifier, whether it is the kit's, and the tie it has.
	 * @return array{parents: array<int, int>, children: array<int, list<int>>} A part's item to its kit's item; a
	 *                                      kit's item to its parts' items.
	 */
	public static function ties( array $items ): array {
		$kits  = array();
		$parts = array();
		foreach ( $items as $id => $item ) {
			if ( $item['kit'] ) {
				$kits[ $item['build'] ] = $id;
			} else {
				$parts[ $item['build'] ][] = $id;
			}
		}
		$parents  = array();
		$children = array();
		foreach ( $kits as $build => $kit ) {
			$own = $parts[ $build ] ?? array();
			foreach ( $own as $part ) {
				if ( $items[ $part ]['parent'] !== $kit ) {
					$parents[ $part ] = $kit;
				}
			}
			if ( $items[ $kit ]['children'] !== $own ) {
				$children[ $kit ] = $own;
			}
		}
		return array(
			'parents'  => $parents,
			'children' => $children,
		);
	}
}
