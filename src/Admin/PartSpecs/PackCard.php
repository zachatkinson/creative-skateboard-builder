<?php
/**
 * A wheel pack's card in the Part specs panel, from the pack the product holds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitWords;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The pack's card as the template draws it, with no product: PackForm::fields() reads the pack and names its wheels
 * through WooCommerce's CRUD (UX-2, D-2059).
 *
 * @since 1.9.0 Until 1.8.0, part of PackForm::fields() (TEST-1, D-2141).
 *
 * @phpstan-import-type Pack from PackForm
 */
final class PackCard {

	/**
	 * The card's fields from the pack the product holds: drawn where a kit's wheels slot takes the product or it holds
	 * a pack, and none on a variation.
	 *
	 * @since 1.9.0
	 *
	 * @param array{wheels: list<int>, mixed: bool}          $pack   The pack the product holds.
	 * @param list<string>                                   $slots  The keys of the slots that take it.
	 * @param Inputs                                         $inputs Where its fields are named and posted.
	 * @param int                                            $own    The product's ID, which the search leaves out.
	 * @param Closure(): list<array{id: int, label: string}> $wheels The wheels it lists that are still there, named;
	 *                                                                asked only for a card drawn.
	 * @return Pack|null
	 */
	public static function of( array $pack, array $slots, Inputs $inputs, int $own, Closure $wheels ): ?array {
		if ( $inputs->variable() || ( ! in_array( SlotKey::WHEELS, $slots, true ) && ! PackMeta::holds( $pack ) ) ) {
			return null;
		}
		return array(
			'id'          => $inputs->id( PackForm::WHEELS ),
			'name'        => $inputs->name( PackForm::WHEELS ) . '[]',
			'marker'      => $inputs->name( PackForm::MARKER ),
			'label'       => __( 'Wheels in this pack', 'creative-skateboard-builder' ),
			'note'        => __( 'Where this product is a pack of different wheels, the wheels sold alone that are in it, in order, four at most. The 3D view gives each wheel the face of its photo.', 'creative-skateboard-builder' ),
			'placeholder' => __( 'Search for a wheel', 'creative-skateboard-builder' ),
			'own'         => $own,
			'open'        => PackMeta::holds( $pack ),
			'wheels'      => $wheels(),
			// The wheels' order by keyboard, which pack-order.ts draws under the search (UX-2, D-2059).
			'order'       => array(
				'label'     => __( 'Order of the wheels in this pack', 'creative-skateboard-builder' ),
				'up'        => KitWords::list()['moveUp'],
				'down'      => KitWords::list()['moveDown'],
				// Each button's name for a screen reader, one pattern with the wheel's name (F4-2, D-3936).
				'upNamed'   => KitWords::list()['moveUpNamed'],
				'downNamed' => KitWords::list()['moveDownNamed'],
				/* translators: 1: a wheel's name. 2: its place in the pack, such as 2. 3: how many wheels the pack lists. */
				'moved'     => __( '%1$s is now wheel %2$s of %3$s.', 'creative-skateboard-builder' ),
			),
			'mixed'       => array(
				'id'      => $inputs->id( PackForm::MIXED ),
				'name'    => $inputs->name( PackForm::MIXED ),
				'checked' => $pack['mixed'],
				'label'   => __( 'Mixed pack', 'creative-skateboard-builder' ),
				// The photo the 3D view splits is tried only for a product that holds a pack, so the tick names it (#261, D-2174).
				'note'    => /* translators: A field's help, 140 characters at most. */ __( 'Ticked, with no wheel listed, faces come from the first four gallery photos, or from a product photo of all four in a square or a row.', 'creative-skateboard-builder' ),
			),
		);
	}
}
