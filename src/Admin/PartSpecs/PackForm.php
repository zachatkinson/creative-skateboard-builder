<?php
/**
 * The Part specs panel's Mixed pack card: "Wheels in this pack" and the "Mixed pack" tick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\FittedHelp;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wheel product sold as a mixed pack names the wheels in it, so the 3D view can give each wheel its own face
 * (M18, L2-3, D-1901): up to four wheel products by WooCommerce's own product search, in order, by dragging or by each
 * wheel's Move up and Move down (UX-2, D-2059), and a "Mixed pack" tick
 * for a gallery of a photo a wheel. The server draws both, which are the page with no script; the admin kit shows the
 * search as the server drew it (`Field::drawn()`, D-609), as the Build tab's own product searches are, and the tick as
 * its toggle, from this one description (D-830).
 *
 * @phpstan-type Pack array{id: string, name: string, marker: string, label: string, note: string, placeholder: string, own: int, open: bool, wheels: list<array{id: int, label: string}>, order: array{label: string, up: string, down: string, moved: string}, mixed: array{id: string, name: string, checked: bool, label: string, note: string}}
 *
 * @since 1.8.0
 */
final class PackForm {

	/**
	 * The fields' keys, as `Inputs` names them.
	 *
	 * @since 1.8.0
	 */
	public const string WHEELS = 'pack_wheels';
	public const string MIXED  = 'pack_mixed';

	/**
	 * The name the panel's hidden field is sent under, so a save of the card with nothing listed and no tick takes the
	 * pack off, and another plugin's save, without it, leaves the pack as it is.
	 *
	 * @since 1.8.0
	 */
	public const string MARKER = 'pack';

	/**
	 * The card's fields as the template draws them: on a product's tab, where a kit's wheels slot takes the product or
	 * it holds a pack, so a pack can be taken off a part no kit takes now. None on a variation.
	 *
	 * @since 1.8.0
	 *
	 * @param WC_Product   $product The product.
	 * @param list<string> $slots   The keys of the slots that take it.
	 * @param Inputs       $inputs  Where its fields are named and posted.
	 * @return Pack|null
	 */
	public static function fields( WC_Product $product, array $slots, Inputs $inputs ): ?array {
		$pack = PackMeta::read( $product->get_meta( PackMeta::KEY, true ) );
		if ( $inputs->variable() || ( ! in_array( SlotKey::WHEELS, $slots, true ) && ! PackMeta::holds( $pack ) ) ) {
			return null;
		}
		$wheels = array();
		foreach ( $pack['wheels'] as $id ) {
			$wheel = wc_get_product( $id );
			if ( $wheel instanceof WC_Product ) {
				$wheels[] = array(
					'id'    => $id,
					'label' => wp_strip_all_tags( $wheel->get_formatted_name() ),
				);
			}
		}
		return array(
			'id'          => $inputs->id( self::WHEELS ),
			'name'        => $inputs->name( self::WHEELS ) . '[]',
			'marker'      => $inputs->name( self::MARKER ),
			'label'       => __( 'Wheels in this pack', 'creative-skateboard-builder' ),
			'note'        => __( 'Where this product is a pack of different wheels, the wheels sold alone that are in it, in order, four at most. The 3D view gives each wheel the face of its photo.', 'creative-skateboard-builder' ),
			'placeholder' => __( 'Search for a wheel', 'creative-skateboard-builder' ),
			'own'         => $product->get_id(),
			'open'        => PackMeta::holds( $pack ),
			'wheels'      => $wheels,
			// The wheels' order by keyboard, which pack-order.ts draws under the search (UX-2, D-2059).
			'order'       => array(
				'label' => __( 'Order of the wheels in this pack', 'creative-skateboard-builder' ),
				'up'    => __( 'Move up', 'creative-skateboard-builder' ),
				'down'  => __( 'Move down', 'creative-skateboard-builder' ),
				/* translators: 1: a wheel's name. 2: its place in the pack, such as 2. 3: how many wheels the pack lists. */
				'moved' => __( '%1$s is now wheel %2$d of %3$d.', 'creative-skateboard-builder' ),
			),
			'mixed'       => array(
				'id'      => $inputs->id( self::MIXED ),
				'name'    => $inputs->name( self::MIXED ),
				'checked' => $pack['mixed'],
				'label'   => __( 'Mixed pack', 'creative-skateboard-builder' ),
				// The photo the 3D view splits is tried only for a product that holds a pack, so the tick names it (#261, D-2174).
				'note'    => /* translators: A field's help, 140 characters at most. */ __( 'Ticked, with no wheel listed, faces come from the first four gallery photos, or from a product photo of all four in a square or a row.', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * The card as the admin kit describes it: the search as the server drew it, then the tick. Shut unless the product
	 * holds a pack.
	 *
	 * @since 1.8.0
	 *
	 * @param Pack|null $pack The card's fields, or none.
	 * @param string    $id   The form's id.
	 */
	public static function form( ?array $pack, string $id ): ?Form {
		if ( null === $pack ) {
			return null;
		}
		$fields = array(
			Field::drawn( self::WHEELS, $pack['label'], $pack['id'] . '-field' ),
			FittedHelp::on( Field::of( self::MIXED, $pack['mixed']['name'], $pack['mixed']['label'], 'boolean' )->value( $pack['mixed']['checked'] ? '1' : '' )->at( $pack['mixed']['id'] ), $pack['mixed']['note'] ),
		);
		$card   = Card::of( 'pack', __( 'Mixed pack', 'creative-skateboard-builder' ), array( self::WHEELS, self::MIXED ) );
		return Form::of( $id, $fields, array( $pack['open'] ? $card : $card->closed( '' ) ) );
	}
}
