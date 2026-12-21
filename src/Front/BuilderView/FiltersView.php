<?php
/**
 * The old list's filters, a group of buttons for each brand and size its parts have (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SizeWords;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\BrandWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The old list's filters, a group of buttons for each brand and size its parts have.
 *
 * @since 1.7.0
 */
final class FiltersView {

	/**
	 * A step's filters (spec: A step, "Long lists get filters (brand, size) above them"): a button in the step's form
	 * for each brand and each size its parts have, with how many, and one to clear each. The deck's sizes come first:
	 * a shopper with no deck in mind starts with a width.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @param string               $slot   The step's slot.
	 * @return array{shown: bool, open: bool, heading: string, groups: list<array<string, mixed>>}
	 */
	public static function filters( array $answer, string $slot ): array {
		$filters = Cast::map( $answer['filters'] ?? null );
		$brand   = array(
			'key'    => 'brand',
			'legend' => BrandWords::legend(),
			'name'   => LinkKeys::field( LinkKeys::BRAND ),
			'any'    => __( 'Any brand', 'creative-skateboard-builder' ),
			'values' => Cast::items( $filters['brands'] ?? null ),
		);
		$size    = array(
			'key'    => 'size',
			'legend' => SizeWords::sizeName( $slot ),
			'name'   => LinkKeys::field( LinkKeys::SIZE ),
			'any'    => match ( $slot ) {
				SlotKey::DECK => __( 'Any width', 'creative-skateboard-builder' ),
				default       => __( 'Any size', 'creative-skateboard-builder' ),
			},
			'values' => Cast::items( $filters['sizes'] ?? null ),
		);
		$groups = array();
		$open   = false;
		foreach ( SlotKey::DECK === $slot ? array( $size, $brand ) : array( $brand, $size ) as $group ) {
			if ( array() !== $group['values'] ) {
				$shown    = self::group( $group );
				$open     = $open || $shown['clear']['shown'];
				$groups[] = $shown;
			}
		}
		return array(
			'shown'   => array() !== $groups,
			// A drawer on phones (spec: A step), closed until a filter is pressed, so the shopper sees which; wider,
			// the styles show its content whether it is open or not (audit 21).
			'open'    => $open,
			'heading' => __( 'Filter the parts', 'creative-skateboard-builder' ),
			'groups'  => $groups,
		);
	}

	/**
	 * A filter's group: a button for each value with how many parts have it, and one to clear the group once a value
	 * is pressed.
	 *
	 * @param array{key: string, legend: string, name: string, any: string, values: list<mixed>} $group The group.
	 * @return array{key: string, legend: string, name: string, options: list<array{value: string, text: string, pressed: string}>, clear: array{shown: bool, text: string}}
	 */
	private static function group( array $group ): array {
		$options  = array();
		$selected = false;
		foreach ( $group['values'] as $value ) {
			$value     = Cast::map( $value );
			$pressed   = Cast::bool( $value['selected'] ?? null );
			$selected  = $selected || $pressed;
			$count     = Cast::int( $value['count'] ?? null );
			$options[] = array(
				'value'   => Cast::str( $value['value'] ?? null ),
				// Said as the chips say it, with what the number counts (the 1.13.0 whole read's F5-19, D-2058).
				/* translators: 1: a chip, such as a brand. 2: how many parts it leaves, such as 12. */
				'text'    => sprintf( _n( '%1$s, %2$s part', '%1$s, %2$s parts', $count, 'creative-skateboard-builder' ), Cast::str( $value['label'] ?? null ), PlainNumber::of( $count ) ),
				'pressed' => $pressed ? 'true' : 'false',
			);
		}
		return array(
			'key'     => $group['key'],
			'legend'  => $group['legend'],
			'name'    => $group['name'],
			'options' => $options,
			'clear'   => array(
				'shown' => $selected,
				'text'  => $group['any'],
			),
		);
	}
}
