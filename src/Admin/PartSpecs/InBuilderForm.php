<?php
/**
 * The Part specs panel's "In the builder" card: Not offered and the rank.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\FittedHelp;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "In the builder" card, "Not offered in the builder" (1.2.0, #116, D-351), the part's rank in its slot (1.3.0,
 * #135, D-395) and a deck's "Takes your own graphic" (1.9.0, D-2111), as the page with no script draws it and as the admin kit describes it (D-1176, D-1180).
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
		$boxes  = array_filter(
			array(
				'not_offered'     => $offer,
				GraphicBox::FIELD => $graphic,
			)
		);
		$fields = array();
		$set    = false;
		foreach ( $boxes as $key => $box ) {
			$fields[] = FittedHelp::on( Field::of( $key, $box['name'], $box['label'], 'boolean' )->value( $box['checked'] ? '1' : '' )->at( $box['id'] ), $box['note'] );
			$set      = $set || $box['checked'];
		}
		if ( null !== $rank ) {
			$fields[] = self::rankField( $product, $rank );
			$set      = $set || '' !== $rank['value'];
		}
		if ( array() === $fields ) {
			return null;
		}
		$card = Card::of( 'builder', __( 'In the builder', 'creative-skateboard-builder' ), array_map( static fn( Field $field ): string => $field->id, $fields ) );
		return Form::of( $id, $fields, array( $set ? $card : $card->closed( '' ) ) );
	}

	/**
	 * The rank's field, with its product's rank shown in a variation's empty field.
	 *
	 * @param WC_Product                                                                                            $product The product or variation.
	 * @param array{id: string, name: string, value: string, open: bool, label: string, note: string, help: string} $rank    The rank.
	 */
	private static function rankField( WC_Product $product, array $rank ): Field {
		$made   = Field::of( 'rank', $rank['name'], $rank['label'], 'integer' )
			->value( $rank['value'] )
			->rules( min: 0, max: 999999999 )
			->help( $rank['help'] )
			->at( $rank['id'] );
		$whole  = $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : null;
		$parent = $whole instanceof WC_Product ? HeldSettings::rank( $whole ) : null;
		return null === $parent ? $made : $made->placeholder( (string) $parent );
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
		$own = HeldSettings::rank( $product );
		if ( array() === $groups && null === $own ) {
			return null;
		}
		// A variation's note is short enough to be the kit's help too; a product's is the page's, with a shorter help.
		$note = $product->is_type( 'variation' )
			? /* translators: A field's help, 140 characters at most. */ __( 'A whole number, higher being better. Left empty, the variation takes its product\'s rank.', 'creative-skateboard-builder' )
			: __( 'A whole number, higher being better. When the builder offers a better part, it offers the next rank up, and where no part in the slot has a rank, the next price up. Leave it empty for none.', 'creative-skateboard-builder' );
		return array(
			'id'    => $inputs->id( 'rank' ),
			'name'  => $inputs->name( 'rank' ),
			'value' => null === $own ? '' : (string) $own,
			'open'  => null !== $own,
			'label' => __( 'Rank in its slot', 'creative-skateboard-builder' ),
			'note'  => $note,
			'help'  => $product->is_type( 'variation' )
				? $note
				: /* translators: A field's help, 140 characters at most. */ __( 'A whole number, higher being better. A better part is the next rank up, or the next price up where no part has a rank.', 'creative-skateboard-builder' ),
		);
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
		$checked = HeldSettings::notOffered( $product );
		if ( array() === $groups && ! $checked ) {
			return null;
		}
		return array(
			'id'      => $inputs->id( 'not_offered' ),
			'name'    => $inputs->name( 'not_offered' ),
			'checked' => $checked,
			'label'   => __( 'Not offered in the builder', 'creative-skateboard-builder' ),
			'note'    => $product->is_type( 'variable' )
				? __( 'Ticked, no kit offers this product\'s variations, whatever their own box says. It stays in the shop.', 'creative-skateboard-builder' )
				: __( 'Ticked, no kit offers this part. It stays in the shop, and the Catalogue check lists it.', 'creative-skateboard-builder' ),
		);
	}
}
