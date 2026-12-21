<?php
/**
 * A part's size, as the answer names it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\SpecMeasureWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names a part's size as its slot's parts are sized: what the size is called, its value in the address and its text
 * (S3-8).
 *
 * @since 1.7.0
 */
final class SizeWords {
	/**
	 * What a slot's size is called: a deck's width, wheels' diameter.
	 *
	 * @since 1.0.0
	 *
	 * @param string $slot The slot's key.
	 */
	public static function sizeName( string $slot ): string {
		// By the slot's size spec, the domain's (`SlotSize`), not by the slot beside it: a slot sized by another spec is
		// named by that one (the 1.10.0 audit's ALL-D-3, D-2985).
		return match ( SlotSize::spec( $slot ) ) {
			SpecKey::DeckWidth, SpecKey::GripWidth => __( 'Width', 'creative-skateboard-builder' ),
			SpecKey::AxleWidth      => __( 'Axle width', 'creative-skateboard-builder' ),
			SpecKey::WheelDiameter  => __( 'Diameter', 'creative-skateboard-builder' ),
			SpecKey::RiserThickness => __( 'Thickness', 'creative-skateboard-builder' ),
			SpecKey::BearingBore    => __( 'Bore', 'creative-skateboard-builder' ),
			SpecKey::BoltLength     => __( 'Length', 'creative-skateboard-builder' ),
			default                 => __( 'Size', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The spec a part's own label is sized by: the domain's, but none for bearings and grip, named by brand (S3-2).
	 *
	 * @since 1.7.0
	 *
	 * @param string $slot The slot's key.
	 */
	public static function ownSize( string $slot ): ?SpecKey {
		return in_array( $slot, array( SlotKey::BEARINGS, SlotKey::GRIP ), true ) ? null : SlotSize::spec( $slot );
	}

	/**
	 * A part's size as its slot's parts are sized, or null where the slot has no such spec or the part does not
	 * give it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $slot The slot's key.
	 * @param Part   $part The part.
	 * @return array{value: string, text: string, measure: Measure}|null `value` is how the address names the size, as
	 *         `8.25in` or `54mm`; `text` is how a person reads it.
	 */
	public static function sized( string $slot, Part $part ): ?array {
		$key     = self::ownSize( $slot );
		$measure = null === $key ? null : $part->specs->measure( $key );
		if ( null === $measure ) {
			return null;
		}
		return self::measured( $slot, $measure ) + array( 'measure' => $measure );
	}

	/**
	 * A size of a slot's parts: how the address names it, as `8.25in` or `54mm`, and how a person reads it, bolts and
	 * risers in fractions (spec: Numbers and units; C-69, D-1342), by `SpecMeasureWords` from 1.13.0 (D-3915).
	 *
	 * @since 1.7.0
	 *
	 * @param string  $slot    The slot's key.
	 * @param Measure $measure The size.
	 * @return array{value: string, text: string}
	 */
	public static function measured( string $slot, Measure $measure ): array {
		return array(
			'value' => SizeName::of( $measure ),
			'text'  => SpecMeasureWords::of( $measure, SlotSize::spec( $slot ) ),
		);
	}

	/**
	 * A part's size, as the answer carries it, and as a share card names it (D-200).
	 *
	 * @since 0.7.0
	 *
	 * @param string $slot The slot's key.
	 * @param Part   $part The part.
	 * @return array{value: string, text: string}|null
	 */
	public static function size( string $slot, Part $part ): ?array {
		$sized = self::sized( $slot, $part );
		return null === $sized ? null : array(
			'value' => $sized['value'],
			'text'  => $sized['text'],
		);
	}
}
