<?php
/**
 * The Part specs panel's "In the builder": Not offered and the rank.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Support\NotOffered;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PartRank;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Not offered in the builder" (1.2.0, #116, D-351) and the part's rank in its slot (1.3.0, #135, D-395): what the
 * panel draws of each, how the admin kit describes them, and how what is sent is stored (D-1176).
 *
 * @since 1.7.0
 */
final class InBuilder {

	/**
	 * "In the builder": Not offered and the rank, last, in a card shut unless either is set (D-621).
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product                                                                                   $product The product or variation.
	 * @param string                                                                                       $id      The form's id.
	 * @param array{id: string, name: string, checked: bool, label: string, note: string}|null             $offer   Not offered in the builder.
	 * @param array{id: string, name: string, value: string, open: bool, label: string, note: string}|null $rank    The rank.
	 */
	public static function builderForm( WC_Product $product, string $id, ?array $offer, ?array $rank ): ?Form {
		$fields = array();
		$set    = false;
		if ( null !== $offer ) {
			$fields[] = self::helped(
				Field::of( 'not_offered', $offer['name'], $offer['label'], 'boolean' )->value( $offer['checked'] ? '1' : '' )->at( $offer['id'] ),
				$offer['note']
			);
			$set      = $offer['checked'];
		}
		if ( null !== $rank ) {
			$variation = $product->is_type( 'variation' );
			$made      = Field::of( 'rank', $rank['name'], $rank['label'], 'integer' )
				->value( $rank['value'] )
				->rules( min: 0, max: 999999999 )
				->help(
					$variation
						? /* translators: A field's help, 140 characters at most. */ __( 'A whole number, higher being better. Left empty, the variation takes its product\'s rank.', 'creative-skateboard-builder' )
						: /* translators: A field's help, 140 characters at most. */ __( 'A whole number, higher being better. A better part is the next rank up, or the next price up where no part has a rank.', 'creative-skateboard-builder' )
				)
				->at( $rank['id'] );
			$whole     = $variation ? wc_get_product( $product->get_parent_id() ) : null;
			$parent    = $whole instanceof WC_Product ? PartRank::own( $whole ) : null;
			$fields[]  = null === $parent ? $made : $made->placeholder( (string) $parent );
			$set       = $set || '' !== $rank['value'];
		}
		if ( array() === $fields ) {
			return null;
		}
		$card = Card::of( 'builder', __( 'In the builder', 'creative-skateboard-builder' ), array_map( static fn( Field $field ): string => $field->id, $fields ) );
		return Form::of( $id, $fields, array( $set ? $card : $card->closed( '' ) ) );
	}

	/**
	 * A field with its help, where the help is within the kit's limit: a note that names a long attribute or chart
	 * can be over it, and the field is then drawn without.
	 *
	 * @since 1.7.0
	 *
	 * @param Field  $field The field.
	 * @param string $help  The help, or ''.
	 */
	public static function helped( Field $field, string $help ): Field {
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $help, 'UTF-8' ) : (int) preg_match_all( '/./us', $help );
		return '' === $help || $length > Field::HELP_LIMIT ? $field : $field->help( $help );
	}

	/**
	 * The part's rank in its slot (1.3.0, #135, D-395): drawn where the panel has fields, and where the part has one,
	 * so it can be cleared on a part no kit takes now.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product  $product The product or variation.
	 * @param list<mixed> $groups  The panel's groups of fields for it.
	 * @param string      $prefix  The prefix of each control's ID.
	 * @param string      $name    The name the field is sent under.
	 * @return array{id: string, name: string, value: string, open: bool, label: string, note: string}|null
	 */
	public static function rank( WC_Product $product, array $groups, string $prefix, string $name ): ?array {
		$own = PartRank::own( $product );
		if ( array() === $groups && null === $own ) {
			return null;
		}
		return array(
			'id'    => Ids::field( $prefix, 'rank' ),
			'name'  => $name,
			'value' => null === $own ? '' : (string) $own,
			'open'  => null !== $own,
			'label' => __( 'Rank in its slot', 'creative-skateboard-builder' ),
			'note'  => $product->is_type( 'variation' )
				? __( 'A whole number, higher being better. Left empty, the variation takes its product\'s rank.', 'creative-skateboard-builder' )
				: __( 'A whole number, higher being better. When the builder offers a better part, it offers the next rank up, and where no part in the slot has a rank, the next price up. Leave it empty for none.', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * Put the rank sent on the product WooCommerce is about to write: a whole number from 0 to 999,999,999 sets it, an
	 * empty field takes it off, and anything else is not saved. A save with no field, as another plugin's, leaves it.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param mixed      $sent    What the field sent, unslashed, or null.
	 */
	public static function storeRank( WC_Product $product, mixed $sent ): void {
		if ( ! is_string( $sent ) ) {
			return;
		}
		$rank = trim( sanitize_text_field( $sent ) );
		if ( '' === $rank ) {
			$product->delete_meta_data( Options::META_RANK );
		} elseif ( 1 === preg_match( PartRank::PATTERN, $rank ) ) {
			$product->update_meta_data( Options::META_RANK, $rank );
		}
	}

	/**
	 * "Not offered in the builder" (1.2.0, #116, D-351): drawn where the panel has fields, and where it is ticked, so
	 * it can be unticked on a part no kit takes now.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product  $product The product or variation.
	 * @param list<mixed> $groups  The panel's groups of fields for it.
	 * @param string      $prefix  The prefix of each control's ID.
	 * @param string      $name    The name the box is sent under.
	 * @return array{id: string, name: string, checked: bool, label: string, note: string}|null
	 */
	public static function offer( WC_Product $product, array $groups, string $prefix, string $name ): ?array {
		$checked = NotOffered::own( $product );
		if ( array() === $groups && ! $checked ) {
			return null;
		}
		return array(
			'id'      => Ids::field( $prefix, 'not_offered' ),
			'name'    => $name,
			'checked' => $checked,
			'label'   => __( 'Not offered in the builder', 'creative-skateboard-builder' ),
			'note'    => $product->is_type( 'variable' )
				? __( 'Ticked, no kit offers this product\'s variations, whatever their own box says. It stays in the shop.', 'creative-skateboard-builder' )
				: __( 'Ticked, no kit offers this part. It stays in the shop, and the Catalogue check lists it.', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * Tick or untick the box on the product WooCommerce is about to write. Only `1` ticks it. A box not ticked sends
	 * nothing, so on a form that held it, it is unticked, and a save of no such form leaves it. A change tells what is
	 * kept of the part, as `cbuild_parts_changed` does.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param bool       $form    Whether the form the box is on was sent.
	 * @param mixed      $sent    What the box sent, unslashed, or null.
	 */
	public static function storeOffer( WC_Product $product, bool $form, mixed $sent ): void {
		if ( ! $form && null === $sent ) {
			return;
		}
		$ticked = is_string( $sent ) && '1' === sanitize_text_field( $sent );
		$was    = NotOffered::own( $product );
		if ( $was === $ticked ) {
			return;
		}
		if ( $ticked ) {
			$product->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		} else {
			$product->delete_meta_data( Options::META_NOT_OFFERED );
		}
		/** This action is documented in src/Hooks/CardHooks.php */
		do_action( 'cbuild_parts_changed', array( $product->get_id() ) );
	}
}
