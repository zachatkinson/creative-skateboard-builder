<?php
/**
 * The Part specs panel's "Takes your own graphic" box.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Switches;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A deck's Part spec "Takes your own graphic" (spec: Your own graphic; D-2111), off unless ticked: drawn on a product's
 * tab in the "In the builder" card where a kit's deck slot takes the product, or where it is ticked, so it can be
 * unticked on a part no kit takes now. None on a variation, which takes its product's.
 *
 * @since 1.9.0
 */
final class GraphicBox {

	/**
	 * The field's key, as `Inputs` names it.
	 *
	 * @since 1.9.0
	 */
	public const string FIELD = 'takes_graphic';

	/**
	 * The box as the template and the admin kit draw it, or none.
	 *
	 * @since 1.9.0
	 *
	 * @param WC_Product   $product The product.
	 * @param list<string> $slots   The keys of the slots that take it.
	 * @param Inputs       $inputs  Where its fields are named and posted.
	 * @return array{id: string, name: string, checked: bool, label: string, note: string}|null
	 */
	public static function field( WC_Product $product, array $slots, Inputs $inputs ): ?array {
		$checked = TakesGraphic::of( $product );
		if ( $inputs->variable() || ( ! in_array( SlotKey::DECK, $slots, true ) && ! $checked ) ) {
			return null;
		}
		return array(
			'id'      => $inputs->id( self::FIELD ),
			'name'    => $inputs->name( self::FIELD ),
			'checked' => $checked,
			'label'   => __( 'Takes your own graphic', 'creative-skateboard-builder' ),
			'note'    => sprintf( /* translators: A field's help, 140 characters at most. %s: the Build tab's switch, Your own graphic. */ __( 'Tick for a blank deck. Where a kit\'s "%s" switch is on, a shopper\'s graphic is printed on it in place of this deck\'s picture.', 'creative-skateboard-builder' ), Switches::label( GraphicSwitch::KEY ) ),
		);
	}

	/**
	 * Tick or untick the box on the product WooCommerce is about to write. Only `1` ticks it. A box not ticked sends
	 * nothing, so on a form that held it, it is unticked, and a save of no such form leaves it. Never on a variation.
	 *
	 * @since 1.9.0
	 *
	 * @param WC_Product $product The product.
	 * @param Inputs     $inputs  Where the panel's fields were posted.
	 */
	public static function store( WC_Product $product, Inputs $inputs ): void {
		$sent = $inputs->sent( self::FIELD );
		if ( $inputs->variable() || ( ! $inputs->formSent() && null === $sent ) ) {
			return;
		}
		if ( Ticked::sent( $sent ) ) {
			$product->update_meta_data( GraphicKeys::DECK, TakesGraphic::YES );
		} else {
			$product->delete_meta_data( GraphicKeys::DECK );
		}
	}
}
