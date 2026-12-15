<?php
/**
 * The Part specs panel's "In the builder" card, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankLimit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Not offered in the builder" (1.2.0, #116, D-351), a deck's "Takes your own graphic" (1.9.0, D-2111) and the part's
 * rank in its slot (1.3.0, #135, D-395), as the page
 * with no script draws them and as the admin kit describes them (D-1176, D-1180). InBuilderForm reads the product
 * through WooCommerce's CRUD and hands its values here, so the card is unit tested apart from the product (TEST-1,
 * D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `InBuilderForm`'s own.
 */
final class InBuilderFields {

	/**
	 * "In the builder": Not offered, a deck's "Takes your own graphic" (1.9.0, D-2111) and the rank, last, in a card
	 * shut unless any is set (D-621). A variation's rank shows its product's as the placeholder; it is asked only where
	 * the rank is drawn.
	 *
	 * @since 1.9.0
	 *
	 * @param string                                                                                                     $id      The form's id.
	 * @param array{id: string, name: string, checked: bool, label: string, note: string}|null                           $offer   Not offered in the builder.
	 * @param array{id: string, name: string, value: string, open: bool, label: string, note: string, help: string}|null $rank    The rank.
	 * @param Closure(): ?int                                                                                            $ranked  A variation's product's rank, or null.
	 * @param array{id: string, name: string, checked: bool, label: string, note: string}|null                           $graphic Takes your own graphic, on a deck.
	 */
	public static function form( string $id, ?array $offer, ?array $rank, Closure $ranked, ?array $graphic = null ): ?Form {
		$boxes  = array_filter(
			array(
				PanelFields::NOT_OFFERED => $offer,
				GraphicBox::FIELD        => $graphic,
			)
		);
		$fields = array();
		$set    = false;
		foreach ( $boxes as $key => $box ) {
			// Each box's note is the plugin's own words, marked as a help and held to its limit (COH-B2-16, D-2332).
			$fields[] = Field::of( $key, $box['name'], $box['label'], 'boolean' )->value( $box['checked'] ? Ticked::ON : '' )->help( $box['note'] )->at( $box['id'] );
			$set      = $set || $box['checked'];
		}
		if ( null !== $rank ) {
			$made     = Field::of( PanelFields::RANK, $rank['name'], $rank['label'], 'integer' )
				->value( $rank['value'] )
				->rules( min: 0, max: RankLimit::MOST )
				->help( $rank['help'] )
				->at( $rank['id'] );
			$whole    = $ranked();
			$fields[] = null === $whole ? $made : $made->placeholder( (string) $whole );
			$set      = $set || '' !== $rank['value'];
		}
		if ( array() === $fields ) {
			return null;
		}
		$card = Card::of( 'builder', __( 'In the builder', 'creative-skateboard-builder' ), array_map( static fn( Field $field ): string => $field->id, $fields ) );
		return Form::of( $id, $fields, array( $set ? $card : $card->closed( '' ) ) );
	}

	/**
	 * The part's rank in its slot: drawn where the panel has fields, and where the part has one, so it can be cleared
	 * on a part no kit takes now.
	 *
	 * @since 1.9.0
	 *
	 * @param int|null    $own       The part's own rank, or null.
	 * @param bool        $variation Whether the part is a variation.
	 * @param list<mixed> $groups    The panel's groups of fields for it.
	 * @param Inputs      $inputs    Where its fields are named and posted.
	 * @return array{id: string, name: string, value: string, open: bool, label: string, note: string, help: string}|null
	 */
	public static function rank( ?int $own, bool $variation, array $groups, Inputs $inputs ): ?array {
		if ( array() === $groups && null === $own ) {
			return null;
		}
		// A variation's note is short enough to be the kit's help too; a product's is the page's, with a shorter help.
		$note = $variation
			? /* translators: A field's help, 140 characters at most. */ __( 'A whole number, higher being better. Left empty, the variation takes its product\'s rank.', 'creative-skateboard-builder' )
			: /* translators: A product's note under its Rank field, drawn whole on the product's page: it is not a field's help, and has no limit of 140 characters. */ __( 'A whole number, higher being better. When the builder offers a better part, it offers the next rank up, and where no part in the slot has a rank, the next price up. Leave it empty for none.', 'creative-skateboard-builder' );
		return array(
			'id'    => $inputs->id( PanelFields::RANK ),
			'name'  => $inputs->name( PanelFields::RANK ),
			'value' => null === $own ? '' : (string) $own,
			'open'  => null !== $own,
			'label' => __( 'Rank in its slot', 'creative-skateboard-builder' ),
			'note'  => $note,
			'help'  => $variation
				? $note
				: /* translators: A field's help, 140 characters at most. */ __( 'A whole number, higher being better. A better part is the next rank up, or the next price up where no part has a rank.', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * "Not offered in the builder": drawn where the panel has fields, and where it is ticked, so it can be unticked on
	 * a part no kit takes now.
	 *
	 * @since 1.9.0
	 *
	 * @param bool        $checked  Whether it is ticked.
	 * @param bool        $variable Whether the part is a variable product, whose box speaks for its variations.
	 * @param list<mixed> $groups   The panel's groups of fields for it.
	 * @param Inputs      $inputs   Where its fields are named and posted.
	 * @return array{id: string, name: string, checked: bool, label: string, note: string}|null
	 */
	public static function offer( bool $checked, bool $variable, array $groups, Inputs $inputs ): ?array {
		if ( array() === $groups && ! $checked ) {
			return null;
		}
		return array(
			'id'      => $inputs->id( PanelFields::NOT_OFFERED ),
			'name'    => $inputs->name( PanelFields::NOT_OFFERED ),
			'checked' => $checked,
			'label'   => __( 'Not offered in the builder', 'creative-skateboard-builder' ),
			'note'    => $variable
				? /* translators: A field's help, 140 characters at most. */ __( 'Ticked, no kit offers this product\'s variations, whatever their own box says. It stays in the shop.', 'creative-skateboard-builder' )
				: /* translators: A field's help, 140 characters at most. */ __( 'Ticked, no kit offers this part. It stays in the shop, and the Catalogue check lists it.', 'creative-skateboard-builder' ),
		);
	}
}
