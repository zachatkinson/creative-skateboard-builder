<?php
/**
 * The Settings tab's lists of choices, built once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The specs, units, sources, coupon choices and Recommended orders the Settings tab offers, each built here once for
 * the page with no script and for the admin kit (S6-6, D-1175).
 *
 * @since 1.7.0
 */
final class Choices {

	/**
	 * Each spec, by its key.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function specs(): array {
		$specs = array();
		foreach ( SpecKey::cases() as $key ) {
			$specs[ $key->value ] = Labels::spec( $key );
		}
		return $specs;
	}

	/**
	 * The specs that are lengths, which a unit is chosen for.
	 *
	 * @since 1.7.0
	 *
	 * @return list<string>
	 */
	public static function lengths(): array {
		$lengths = array();
		foreach ( SpecKey::cases() as $key ) {
			if ( null !== $key->unit() ) {
				$lengths[] = $key->value;
			}
		}
		return $lengths;
	}

	/**
	 * Each unit, by its code.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function units(): array {
		$units = array();
		foreach ( Unit::cases() as $unit ) {
			$units[ $unit->value ] = Labels::unit( $unit );
		}
		return $units;
	}

	/**
	 * Each source of a part's specs, by its name.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function sources(): array {
		$sources = array();
		foreach ( Origin::cases() as $origin ) {
			$sources[ $origin->value ] = Labels::source( $origin );
		}
		return $sources;
	}

	/**
	 * Where a fixed product discount coupon may apply, and each choice's words.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function coupons(): array {
		return array(
			BuildTerms::ON_KIT   => __( 'The kit alone', 'creative-skateboard-builder' ),
			BuildTerms::ON_PARTS => __( 'The kit and every part', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The Recommended orders a shop may choose, and each choice's words (D-661).
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function orders(): array {
		return array(
			RecommendedOrder::BestSelling->value => __( 'Featured, then by popularity', 'creative-skateboard-builder' ),
			RecommendedOrder::MenuOrder->value   => __( 'The shop\'s own order', 'creative-skateboard-builder' ),
		);
	}
}
