<?php
/**
 * The Part specs panel's groups of fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\SlotKinds;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\SizesField;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKind;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Support\PartSpecsMeta;
use CreativeBranding\SkateboardBuilder\Words\BushingWords;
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
	 * The slot whose parts need each group, by the group's first spec. Sets are any part's. It reads as the inverse of
	 * `SlotSize::SPECS` today, on purpose apart: that is the spec a shopper picks a slot by, for fit; this is the group
	 * the panel opens, for the staff. Deriving one from the other would tie the panel's grouping to fit (the 1.13.0
	 * release audit's ADM-4, D-3899).
	 */
	private const array SLOTS = array(
		SpecKey::DeckWidth->value      => SlotKey::DECK,
		SpecKey::AxleWidth->value      => SlotKey::TRUCKS,
		SpecKey::WheelDiameter->value  => SlotKey::WHEELS,
		SpecKey::RiserThickness->value => SlotKey::RISERS,
		SpecKey::BoltLength->value     => SlotKey::HARDWARE,
		SpecKey::BearingBore->value    => SlotKey::BEARINGS,
		SpecKey::GripWidth->value      => SlotKey::GRIP,
	);

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PanelLookups $part  What the panel looks up for the parts it draws.
	 * @param Chart        $chart The maker's chart field.
	 * @param InUseNotes   $notes Where each value in use comes from.
	 */
	public function __construct( private PanelLookups $part, private Chart $chart, private InUseNotes $notes ) {}

	/**
	 * The panel's groups of fields for one product, each field with its value and where the value in use comes from.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param Inputs     $inputs  Where its fields are named and posted.
	 * @return list<array{label: string, open: bool, kind: bool, fields: list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}> None when no kit takes the product and it holds nothing.
	 */
	public function of( WC_Product $product, Inputs $inputs ): array {
		$own    = StoredSpecs::fields( PartSpecsMeta::stored( $product ) );
		$notes  = $this->notes->inUse( $product );
		$groups = array();
		$slots  = $this->part->slots( $product->get_id() );
		$sets   = $this->part->inSets( $slots );
		foreach ( self::layout() as $label => $keys ) {
			$fields = array();
			// The group a kit's slot needs of this part is open (issue #16), and so is one with a value. A slot that
			// takes more than one unit needs the part's Number in a set (R7), so Sold in sets opens for it (issue #61).
			$kind   = in_array( self::SLOTS[ $keys[0]->value ] ?? '', $slots, true ) || ( $sets && SpecKey::SetSize === $keys[0] );
			$trucks = in_array( SpecKey::AxleWidth, $keys, true );
			if ( $trucks ) {
				$fields[] = $this->chart->chartField( $product, $inputs->id( PanelFields::TABLE ), $inputs->name( PanelFields::TABLE ) );
			}
			foreach ( $keys as $key ) {
				$fields[] = self::field( $key, $own, $notes, $inputs );
			}
			if ( $trucks ) {
				// The 3D view's bushings (D-2011), a spec of its own class: the trucks' last field.
				$fields[] = self::bushings( $own, $inputs );
			}
			$open     = $kind || array() !== array_filter( $fields, static fn( array $field ): bool => '' !== $field['value'] || isset( $notes[ $field['key'] ] ) );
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
	 * One spec's field, with its value and where the value in use comes from.
	 *
	 * @param SpecKey               $key    The spec.
	 * @param array<string, string> $own    The part's own values.
	 * @param array<string, string> $notes  Where each value in use comes from, by key.
	 * @param Inputs                $inputs The fields' names and IDs.
	 * @return array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array{}}
	 */
	private static function field( SpecKey $key, array $own, array $notes, Inputs $inputs ): array {
		$options = self::options( $key );
		$value   = $own[ $key->value ] ?? '';
		return array(
			'key'     => $key->value,
			'id'      => $inputs->id( $key->value ),
			'name'    => $inputs->name( PanelFields::SPECS ) . '[' . $key->value . ']',
			'label'   => Labels::field( $key ),
			'value'   => null === $options && null !== $key->unit() ? Labels::typed( $value ) : $value,
			'note'    => $notes[ $key->value ] ?? '',
			'options' => $options,
			'charts'  => array(),
		);
	}

	/**
	 * The trucks' bushing colour field, a list of its colours (D-2011).
	 *
	 * @param array<string, string> $own    The part's own values.
	 * @param Inputs                $inputs The fields' names and IDs.
	 * @return array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<string, string>, charts: array{}}
	 */
	private static function bushings( array $own, Inputs $inputs ): array {
		return array(
			'key'     => BushingColour::KEY,
			'id'      => $inputs->id( BushingColour::KEY ),
			'name'    => $inputs->name( PanelFields::SPECS ) . '[' . BushingColour::KEY . ']',
			'label'   => BushingWords::name(),
			'value'   => $own[ BushingColour::KEY ] ?? '',
			'note'    => '',
			'options' => BushingWords::colours(),
			'charts'  => array(),
		);
	}

	/**
	 * A spec's choices, where it is a list: Yes and No for a flag, the spec's own for a choice; null for a value typed.
	 *
	 * @param SpecKey $key The spec.
	 * @return array<int|string, string>|null
	 */
	private static function options( SpecKey $key ): ?array {
		if ( SpecKind::Flag === $key->kind() ) {
			// A flag's words are the ones a value shown reads (the 1.14.0 audit's ADM-306).
			return array(
				'1' => Labels::value( $key, '1' ),
				'0' => Labels::value( $key, '0' ),
			);
		}
		if ( SpecKind::Choice !== $key->kind() ) {
			return null;
		}
		return SizesField::choices( $key );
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
		$kinds = SlotKinds::labels();
		return array(
			$kinds[ SlotKey::DECK ]     => array( SpecKey::DeckWidth, SpecKey::DeckLength, SpecKey::Wheelbase, SpecKey::HolePattern, SpecKey::NoseLength, SpecKey::TailLength, SpecKey::ConcaveDepth, SpecKey::KickAngle ),
			$kinds[ SlotKey::TRUCKS ]   => array( SpecKey::AxleWidth, SpecKey::DeckMin, SpecKey::DeckMax, SpecKey::TruckHeight, SpecKey::HeightClass, SpecKey::MaxWheel, SpecKey::Baseplate, SpecKey::AxleDiameter ),
			$kinds[ SlotKey::WHEELS ]   => array( SpecKey::WheelDiameter, SpecKey::WheelWidth, SpecKey::BearingsIncluded ),
			$kinds[ SlotKey::RISERS ]   => array( SpecKey::RiserThickness ),
			$kinds[ SlotKey::HARDWARE ] => array( SpecKey::BoltLength ),
			$kinds[ SlotKey::BEARINGS ] => array( SpecKey::BearingBore, SpecKey::SpacersBuiltIn ),
			$kinds[ SlotKey::GRIP ]     => array( SpecKey::GripWidth, SpecKey::GripLength ),
			__( 'Sold in sets', 'creative-skateboard-builder' ) => array( SpecKey::SetSize ),
		);
	}
}
