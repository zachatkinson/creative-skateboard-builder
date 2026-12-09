<?php
/**
 * The Catalogue check's finding of a variation that takes any value.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\AnyValues;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A variation set to "Any" of an attribute is no part of the builder's, as the cart can't add it without the value a
 * shopper would choose on its product's page, so the check names it, to give it a value of its own (the 1.9.0 audit's
 * ALL-E3, D-2377). A class of its own, as 1.8.0's `CatalogueCheck` ships without the code (D-1612).
 *
 * @since 1.9.0
 */
final class AnyValueFindings {

	/**
	 * The finding's code. Its `values.attributes` names each attribute, one a line.
	 *
	 * @since 1.9.0
	 */
	public const string CODE = 'variation_takes_any';

	/**
	 * The findings of these parts: one for each variation that takes any value. None where the parts kept out can't
	 * say, as 1.8.0's can't.
	 *
	 * @since 1.9.0
	 *
	 * @param PartsKeptOut|null $kept The parts the shop keeps out, which say which variations take any value.
	 * @param int               ...$ids Part IDs.
	 * @return list<CheckFinding>
	 */
	public static function of( ?PartsKeptOut $kept, int ...$ids ): array {
		$found = array();
		foreach ( self::reading( $kept )?->takingAny( ...$ids ) ?? array() as $id => $attributes ) {
			$found[] = new CheckFinding( self::CODE, $id, values: array( 'attributes' => implode( "\n", $attributes ) ) );
		}
		return $found;
	}

	/**
	 * The parts kept out as they say which variations take any value, or null for those that can't, as 1.8.0's
	 * (D-1352).
	 *
	 * @param PartsKeptOut|null $kept The parts the shop keeps out.
	 */
	private static function reading( ?PartsKeptOut $kept ): ?AnyValues {
		return $kept instanceof AnyValues ? $kept : null;
	}
}
