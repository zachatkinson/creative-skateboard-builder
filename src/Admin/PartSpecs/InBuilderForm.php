<?php
/**
 * The Part specs panel's "In the builder" card: Not offered and the rank.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "In the builder" card, "Not offered in the builder" (1.2.0, #116, D-351), the part's rank in its slot (1.3.0,
 * #135, D-395) and a deck's "Takes your own graphic" (1.9.0, D-2111), as the page with no script draws it and as the
 * admin kit describes it (D-1176, D-1180). What it draws is InBuilderFields', from the values this reads through
 * WooCommerce's CRUD (TEST-1, D-2141).
 *
 * @since 1.7.0
 */
final class InBuilderForm {

	/**
	 * "In the builder": Not offered and the rank, last, in a card shut unless either is set (D-621).
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product                                                                                                 $product The product or variation.
	 * @param string                                                                                                     $id      The form's id.
	 * @param array{id: string, name: string, checked: bool, label: string, note: string}|null                           $offer   Not offered in the builder.
	 * @param array{id: string, name: string, value: string, open: bool, label: string, note: string, help: string}|null $rank    The rank.
	 * @param array{id: string, name: string, checked: bool, label: string, note: string}|null                           $graphic Takes your own graphic, on a deck (from 1.9.0, D-2111).
	 */
	public static function builderForm( WC_Product $product, string $id, ?array $offer, ?array $rank, ?array $graphic = null ): ?Form {
		return InBuilderFields::form(
			$id,
			$offer,
			$rank,
			static function () use ( $product ): ?int {
				$whole = $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : null;
				return $whole instanceof WC_Product ? HeldSettings::rank( $whole ) : null;
			},
			$graphic
		);
	}

	/**
	 * The part's rank in its slot (1.3.0, #135, D-395): drawn where the panel has fields, and where the part has one,
	 * so it can be cleared on a part no kit takes now.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product  $product The product or variation.
	 * @param list<mixed> $groups  The panel's groups of fields for it.
	 * @param Inputs      $inputs  Where its fields are named and posted.
	 * @return array{id: string, name: string, value: string, open: bool, label: string, note: string, help: string}|null
	 */
	public static function rank( WC_Product $product, array $groups, Inputs $inputs ): ?array {
		return InBuilderFields::rank( HeldSettings::rank( $product ), $product->is_type( 'variation' ), $groups, $inputs );
	}

	/**
	 * "Not offered in the builder" (1.2.0, #116, D-351): drawn where the panel has fields, and where it is ticked, so
	 * it can be unticked on a part no kit takes now.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product  $product The product or variation.
	 * @param list<mixed> $groups  The panel's groups of fields for it.
	 * @param Inputs      $inputs  Where its fields are named and posted.
	 * @return array{id: string, name: string, checked: bool, label: string, note: string}|null
	 */
	public static function offer( WC_Product $product, array $groups, Inputs $inputs ): ?array {
		return InBuilderFields::offer( HeldSettings::notOffered( $product ), $product->is_type( 'variable' ), $groups, $inputs );
	}
}
