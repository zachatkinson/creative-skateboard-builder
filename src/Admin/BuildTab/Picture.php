<?php
/**
 * The Build tab's Picture card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\{Card, Field, RowEdits, Rows};
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\UnitLabel;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Front\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How the picture of a build stacks its parts, a layer for each slot the picture draws, and where the trucks sit on a
 * deck that gives no wheelbase (D-192). The admin kit's list of layers is only moved, so no slot takes two places.
 *
 * @since 1.6.0
 */
final class Picture {

	/**
	 * The layers' list: the picture's first field, which a notice of its section leads to (C-92).
	 */
	public const FIRST = 'layers';

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The picture settings: a layer for each slot the picture draws, and the wheelbase.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The picture document to show.
	 * @param array<mixed> $slots    The slots document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function groups( array $document, array $slots ): array {
		$id      = Cards::IDS . '-picture';
		$name    = Cards::FIELD . '[picture]';
		$layers  = self::layerOrder( $document, $slots );
		$order   = $layers['order'];
		$labels  = $layers['labels'];
		$numbers = array();
		$count   = count( $order );
		for ( $number = 1; $number <= $count; ++$number ) {
			$numbers[ $number ] = 1 === $number ? __( '1, the bottom', 'creative-skateboard-builder' ) : number_format_i18n( $number );
		}
		$fields = array();
		foreach ( $order as $at => $key ) {
			$fields[] = $this->fields->field(
				$id . '-layers-' . $key,
				$name . '[layers][' . $key . ']',
				/* translators: %s: a slot's label, such as Trucks. */
				sprintf( __( '%s layer', 'creative-skateboard-builder' ), $labels[ $key ] ?? $key ),
				'select',
				(string) ( $at + 1 ),
				array( 'options' => $numbers )
			);
		}
		$fields[] = $this->fields->field(
			$id . '-wheelbase',
			$name . '[wheelbase]',
			UnitLabel::of( self::label( 'wheelbase' ), Labels::sign( Unit::Inch ) ),
			'text',
			Cards::measure( is_string( $document['wheelbase'] ?? null ) ? $document['wheelbase'] : '' ),
			array( 'note' => __( 'Where the picture puts the trucks on a deck whose wheelbase is not in its specs, from 10 to 20 in. Leave it empty for the usual on a deck of its width and length.', 'creative-skateboard-builder' ) )
		);
		return array( Cards::group( $id . '-fields', $fields ) );
	}

	/**
	 * The Picture card: the layers as one list, only moved, so no slot takes two places, and the wheelbase.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The picture document to show.
	 * @param array<mixed> $slots    The slots document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( array $document, array $slots ): array {
		$drawn  = self::layerOrder( $document, $slots );
		$layers = Rows::of( 'layers', array( Field::of( 'slot', '[slot]', __( 'Slot', 'creative-skateboard-builder' ), 'text' )->control( 'select' )->choices( $drawn['labels'] ) ), max( 1, count( $drawn['order'] ) ) )
			->editedBy(
				RowEdits::of()
					->words( '', '', __( 'No slot the picture draws yet. Add a deck, trucks, wheels or grip tape to the slots, and save.', 'creative-skateboard-builder' ), '' )
					/* translators: 1: a slot's label, such as Deck. 2: its new place among the picture's layers, from the bottom. 3: how many layers there are. */
					->fixed( __( '%1$s is now layer %2$d of %3$d, from the bottom.', 'creative-skateboard-builder' ) )
			)
			->listed( array_map( static fn( string $slot ): array => array( 'slot' => $slot ), $drawn['order'] ) );
		$fields = array(
			Field::rows( $layers, Cards::name( 'picture.layers' ), self::label( 'layers' ) )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'The bottom layer is drawn first. A part with no layer image shows its labelled photo instead.', 'creative-skateboard-builder' ) )
				->at( Cards::at( 'picture.layers.' . ( $drawn['order'][0] ?? SlotKey::DECK ) ) ),
			Cards::typed( 'wheelbase', 'picture.wheelbase', self::label( 'wheelbase' ), is_string( $document['wheelbase'] ?? null ) ? $document['wheelbase'] : '' )
				->suffix( Labels::sign( Unit::Inch ) )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'From 10 to 20 in. Leave it empty for the usual on a deck of its width and length.', 'creative-skateboard-builder' ) ),
			Field::says(
				'picture_said',
				self::title(),
				array() === $drawn['order']
					? __( 'None yet', 'creative-skateboard-builder' )
					/* translators: %s: the slots the picture draws, bottom first, such as "Grip tape, Deck and Trucks". */
					: sprintf( __( 'From the bottom: %s', 'creative-skateboard-builder' ), Words::joined( array_map( static fn( string $slot ): string => $drawn['labels'][ $slot ], $drawn['order'] ) ) )
			),
		);
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'picture_card', self::title(), array( 'layers', 'wheelbase' ) )->closed( 'picture_said' ),
		);
	}

	/**
	 * The layers as the editor reads them, a number by slot: the admin kit's list posts each slot in its place (D-609),
	 * and the tab with no script a number by slot, which is kept as sent. A slot that comes twice keeps its first place;
	 * a row that names no slot is no layer.
	 *
	 * @since 1.6.0
	 *
	 * @param mixed $sent The layers sent.
	 * @return mixed
	 */
	public static function layers( mixed $sent ): mixed {
		if ( ! is_array( $sent ) || array() === $sent || ! array_is_list( $sent ) ) {
			return $sent;
		}
		$layers = array();
		foreach ( $sent as $at => $row ) {
			$slot = is_array( $row ) ? ( $row['slot'] ?? null ) : null;
			if ( is_string( $slot ) && '' !== $slot && ! isset( $layers[ $slot ] ) ) {
				$layers[ $slot ] = (string) ( $at + 1 );
			}
		}
		return $layers;
	}

	/**
	 * The slots the picture draws, in the order in force, with their labels: the document's order, then the slots it
	 * leaves out in the usual order.
	 *
	 * @param array<mixed> $document The picture document to show.
	 * @param array<mixed> $slots    The slots document to show.
	 * @return array{order: list<string>, labels: array<string, string>}
	 */
	private static function layerOrder( array $document, array $slots ): array {
		$drawn  = array();
		$labels = array();
		foreach ( Cards::rows( $slots, 'slots' ) as $row ) {
			$key = Cards::text( $row, 'key' );
			if ( in_array( $key, Layout::DRAWN, true ) ) {
				$drawn[]        = $key;
				$labels[ $key ] = '' === Cards::text( $row, 'label' ) ? $key : Cards::text( $row, 'label' );
			}
		}
		$order = is_array( $document['order'] ?? null ) ? array_values( array_intersect( array_filter( $document['order'], 'is_string' ), $drawn ) ) : array();
		foreach ( Layout::DRAWN as $key ) {
			if ( in_array( $key, $drawn, true ) && ! in_array( $key, $order, true ) ) {
				$order[] = $key;
			}
		}
		return array(
			'order'  => $order,
			'labels' => $labels,
		);
	}

	/**
	 * A picture field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key, as its path in the card's document ends.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'layers' => __( 'Layers, from the bottom', 'creative-skateboard-builder' ),
			default => __( 'Wheelbase where a deck gives none', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The card's title, said once for its section, its card and a save's notices (the cohesion review's C-88 and
	 * C-91, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function title(): string {
		return __( 'Picture', 'creative-skateboard-builder' );
	}
}
