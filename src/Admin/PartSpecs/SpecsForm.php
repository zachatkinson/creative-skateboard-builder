<?php
/**
 * The Part specs panel's specs, as the admin kit describes them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The specs' form as the admin kit describes it (D-621): the groups a kit's slot needs of the part, and any group
 * that holds a value, each a card, and the Picture card around the server's Layer image field (D-1066).
 *
 * @phpstan-type Group array{label: string, open: bool, kind: bool, fields: list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}
 *
 * What it draws is SpecsFields', from the values this reads through WooCommerce's CRUD (TEST-1, D-2141).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `PartSpecsPanel`.
 */
final class SpecsForm {

	/**
	 * The measurements a card draws side by side, where both are in it: a deck's width and length, its nose and tail,
	 * the deck widths a truck fits, a truck's height and its class, a wheel's diameter and width, and a sheet of grip's
	 * width and length (the admin styling research's Should 6, D-1066).
	 *
	 * @since 1.7.0 In 1.6.0, a constant of the panel's layout class.
	 *
	 * @var list<array{string, string}>
	 */
	public const array PAIRS = array(
		array( SpecKey::DeckWidth->value, SpecKey::DeckLength->value ),
		array( SpecKey::NoseLength->value, SpecKey::TailLength->value ),
		array( SpecKey::DeckMin->value, SpecKey::DeckMax->value ),
		array( SpecKey::TruckHeight->value, SpecKey::HeightClass->value ),
		array( SpecKey::WheelDiameter->value, SpecKey::WheelWidth->value ),
		array( SpecKey::GripWidth->value, SpecKey::GripLength->value ),
	);

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PanelLookups $part What the panel looks up for the parts it draws.
	 */
	public function __construct( private PanelLookups $part ) {}


	/**
	 * The specs' form, or null where the panel draws none of its fields. Where no slot says what kind of part it is,
	 * as before the shop's first kit or in a kit's own slot alone, every group is shown, those holding nothing shut
	 * (D-105, D-621).
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product                         $product The product or variation.
	 * @param string                             $id      The form's id.
	 * @param list<Group>                        $groups  The panel's groups of fields.
	 * @param Errors                             $errors  What the last save refused, by field.
	 * @param array{id: string, open: bool}|null $layer   The Layer image field, its control's id and whether its card is
	 *                                                    open; the Picture card is the server's part around it.
	 */
	public function of( WC_Product $product, string $id, array $groups, Errors $errors, ?array $layer ): ?Form {
		return SpecsFields::of( $id, $groups, $errors, $layer, fn(): array => array( $this->part->elsewhere( $product ), $this->part->order() ) );
	}
}
