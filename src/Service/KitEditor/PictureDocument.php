<?php
/**
 * The picture document from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Service\SentFields;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The picture card's layers and wheelbase anchor become the picture document here (S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class PictureDocument {

	/**
	 * The picture document from the tab's fields: a layer number for each slot the picture draws, and the wheelbase
	 * anchor. The order is the slots by their numbers, equal numbers in the order sent; a slot with none is left to
	 * the usual order (D-192).
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $sent      The fields.
	 * @param string       $separator The shop's decimal separator.
	 * @return array<string, mixed>
	 */
	public static function from( array $sent, string $separator ): array {
		$layers = array();
		foreach ( SentFields::map( $sent['layers'] ?? null ) as $slot => $number ) {
			if ( is_string( $slot ) && is_string( $number ) && ctype_digit( trim( $number ) ) ) {
				// Digits: asort() compares them as numbers, so 9 comes before 10.
				$layers[ $slot ] = $number;
			}
		}
		// asort() keeps equal numbers in the order they came in (PHP 8.0).
		asort( $layers );
		$wheelbase = SentFields::text( $sent, 'wheelbase' );
		return array(
			'schema_version' => 1,
			'order'          => array_keys( $layers ),
			'wheelbase'      => '' === $wheelbase ? '' : SentFields::measure( $wheelbase, Unit::Inch, $separator ),
		);
	}
}
