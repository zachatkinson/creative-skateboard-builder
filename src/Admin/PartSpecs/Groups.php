<?php
/**
 * The Part specs panel's groups of fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKind;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The specs under the kind of part each belongs to, each field with its value and where the value in use comes
 * from; the group a kit's slot needs of the part is open (issue #16; D-1176).
 *
 * @since 1.7.0
 */
final class Groups {

	/**
	 * The slot whose parts need each group, by the group's first spec. Sets are any part's.
	 */
	private const array SLOTS = array(
		'deck_width'      => 'deck',
		'axle_width'      => 'trucks',
		'wheel_diameter'  => 'wheels',
		'riser_thickness' => 'risers',
		'bolt_length'     => 'hardware',
		'bearing_bore'    => 'bearings',
		'grip_width'      => 'grip',
	);

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Part  $part  What the panel knows of the parts it draws.
	 * @param Chart $chart The maker's chart, and where each value in use comes from.
	 */
	public function __construct( private Part $part, private Chart $chart ) {}

	/**
	 * The panel's groups of fields for one product, each field with its value and where the value in use comes from.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param string     $id      The prefix of each control's ID.
	 * @param string     $name    The name the fields are sent under.
	 * @param string     $chart   The name the chart field is sent under.
	 * @return list<array{label: string, open: bool, kind: bool, fields: list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}> None when no kit takes the product and it holds nothing.
	 */
	public function of( WC_Product $product, string $id, string $name, string $chart ): array {
		$own    = StoredSpecs::fields( $product->get_meta( Options::META_SPECS, true ) );
		$notes  = $this->chart->inUse( $product );
		$groups = array();
		$slots  = $this->part->slots( $product->get_id() );
		$sets   = $this->part->inSets( $slots );
		foreach ( self::layout() as $label => $keys ) {
			$fields = array();
			// The group a kit's slot needs of this part is open (issue #16), and so is one with a value. A slot that
			// takes more than one unit needs the part's Number in a set (R7), so Sold in sets opens for it (issue #61).
			$kind = in_array( self::SLOTS[ $keys[0]->value ] ?? '', $slots, true ) || ( $sets && SpecKey::SetSize === $keys[0] );
			$open = $kind;
			if ( in_array( SpecKey::AxleWidth, $keys, true ) ) {
				$fields[] = $this->chart->chartField( $product, Ids::field( $id, SpecWriter::TABLE ), $chart );
				$open     = $open || '' !== $fields[0]['value'];
			}
			foreach ( $keys as $key ) {
				$value   = $own[ $key->value ] ?? '';
				$options = null;
				if ( SpecKind::Flag === $key->kind() ) {
					$options = array(
						'1' => __( 'Yes', 'creative-skateboard-builder' ),
						'0' => __( 'No', 'creative-skateboard-builder' ),
					);
				} elseif ( SpecKind::Choice === $key->kind() ) {
					$options = array();
					foreach ( $key->choices() as $choice ) {
						$options[ $choice ] = Labels::choice( $choice );
					}
				} elseif ( null !== $key->unit() ) {
					$value = Labels::typed( $value );
				}
				$open     = $open || '' !== $value || isset( $notes[ $key->value ] );
				$fields[] = array(
					'key'     => $key->value,
					'id'      => Ids::field( $id, $key->value ),
					'name'    => $name . '[' . $key->value . ']',
					'label'   => Labels::field( $key ),
					'value'   => $value,
					'note'    => $notes[ $key->value ] ?? '',
					'options' => $options,
					'charts'  => array(),
				);
			}
			$groups[] = array(
				'label'  => $label,
				'open'   => $open,
				'kind'   => $kind,
				'fields' => $fields,
			);
		}
		// Where the shop has kits and none takes this product, the builder needs nothing of it: no fields, unless
		// it holds a value all the same, which must be seen to be cleared (issue #23). Before the first kit there
		// is no telling, and every product has its fields.
		if ( ! $this->part->noKits() && array() === $slots && ! in_array( true, array_column( $groups, 'open' ), true ) ) {
			return array();
		}
		return $groups;
	}

	/**
	 * The specs in the order the panel shows them, under the kind of part each belongs to. Every group is shown on
	 * every part, and the one its kit slot needs is open (SLOTS).
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, list<SpecKey>>
	 */
	private static function layout(): array {
		return array(
			__( 'Deck', 'creative-skateboard-builder' )   => array( SpecKey::DeckWidth, SpecKey::DeckLength, SpecKey::Wheelbase, SpecKey::HolePattern, SpecKey::NoseLength, SpecKey::TailLength, SpecKey::ConcaveDepth, SpecKey::KickAngle ),
			__( 'Trucks', 'creative-skateboard-builder' ) => array( SpecKey::AxleWidth, SpecKey::DeckMin, SpecKey::DeckMax, SpecKey::TruckHeight, SpecKey::HeightClass, SpecKey::MaxWheel, SpecKey::Baseplate, SpecKey::AxleDiameter ),
			__( 'Wheels', 'creative-skateboard-builder' ) => array( SpecKey::WheelDiameter, SpecKey::WheelWidth, SpecKey::BearingsIncluded ),
			__( 'Risers', 'creative-skateboard-builder' ) => array( SpecKey::RiserThickness ),
			__( 'Hardware', 'creative-skateboard-builder' ) => array( SpecKey::BoltLength ),
			__( 'Bearings', 'creative-skateboard-builder' ) => array( SpecKey::BearingBore, SpecKey::SpacersBuiltIn ),
			__( 'Grip tape', 'creative-skateboard-builder' ) => array( SpecKey::GripWidth, SpecKey::GripLength ),
			__( 'Sold in sets', 'creative-skateboard-builder' ) => array( SpecKey::SetSize ),
		);
	}
}
