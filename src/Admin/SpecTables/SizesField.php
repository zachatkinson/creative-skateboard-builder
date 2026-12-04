<?php
/**
 * A maker's chart's sizes, as a list of the admin kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsField;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowEdits;
use CreativeBranding\SkateboardBuilder\Admin\Form\Rows;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsTable;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Front\RangeWords;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes a chart's sizes as the list on its page: a row a size, a column a figure, the deck range as one column,
 * and any figure an import gave that no column shows carried with its row (D-640, D-641, D-1183).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `SpecTablesScreen::chartForm()`.
 */
final class SizesField {

	/**
	 * The figures a row shows, in the order the spec names them.
	 */
	public const KEYS = array( SpecKey::AxleWidth, SpecKey::DeckMin, SpecKey::DeckMax, SpecKey::TruckHeight, SpecKey::MaxWheel, SpecKey::Baseplate );

	/**
	 * A chart's sizes as a list of the admin kit, and the place each row typed has in it: a blank row is left out, so
	 * a refusal names the row as the list shows it.
	 *
	 * @since 1.7.0
	 *
	 * @param list<array{size: string, source: string, read_on: string, specs: array<string, string>}> $rows The rows, the blank ones among them.
	 * @return array{field: Field, sent: array<int, int>}
	 */
	public static function of( array $rows ): array {
		$shown   = array();
		$columns = self::columns( $shown );
		// A figure a row holds that no column shows, as an import may give, rides with its row (D-640).
		$carried = array();
		$listed  = array();
		$sent    = array();
		foreach ( $rows as $number => $row ) {
			if ( '' === implode( '', array( $row['size'], $row['source'], $row['read_on'], ...$row['specs'] ) ) ) {
				continue;
			}
			$values = array(
				'size'    => $row['size'],
				'source'  => $row['source'],
				'read_on' => $row['read_on'],
			);
			foreach ( $row['specs'] as $key => $value ) {
				$values[ $key ] = $value;
				if ( ! in_array( $key, $shown, true ) && ! in_array( $key, $carried, true ) ) {
					$carried[] = $key;
				}
			}
			$listed[]            = $values;
			$sent[ $number + 1 ] = count( $listed );
		}
		foreach ( $carried as $key ) {
			$columns[] = Field::of( $key, '[specs][' . $key . ']', $key, 'text' );
		}

		$sizes = Rows::of( 'sizes', $columns, SpecTableEditor::MAX_ROWS )
			->editedBy( self::edits() )
			->range(
				'deck_range',
				// With its unit, as each measure's column is named (the M15 walkthrough's #22).
				self::withUnit( __( 'Deck range', 'creative-skateboard-builder' ), SpecKey::DeckMin ),
				SpecKey::DeckMin->value,
				SpecKey::DeckMax->value,
				__( 'The narrowest deck is wider than the widest deck.', 'creative-skateboard-builder' ),
				array(
					// The builder's one range pattern, its two ends left for the kit to fill (D-1295).
					'both' => RangeWords::of( '%1$s', '%2$s' ),
					/* translators: %s: the narrowest deck a truck fits, with no widest given. */
					'from' => __( 'From %s', 'creative-skateboard-builder' ),
					/* translators: %s: the widest deck a truck fits, with no narrowest given. */
					'to'   => __( 'Up to %s', 'creative-skateboard-builder' ),
				),
				wc_get_price_decimal_separator()
			)
			->carries( $carried )
			->drawnBy( self::table() )
			->listed( $listed );
		return array(
			'field' => RowsField::of( $sizes, 'cbuild_rows', __( 'Sizes', 'creative-skateboard-builder' ) )->at( 'cbuild-row-1-size' ),
			'sent'  => $sent,
		);
	}

	/**
	 * The columns every chart shows: its size, its figures in the order the spec names them, its source and the day it
	 * was read.
	 *
	 * @param list<string> $shown Filled with the figures' keys.
	 * @return list<Field>
	 */
	private static function columns( array &$shown ): array {

		$columns = array(
			Field::of( 'size', '[size]', __( 'Size', 'creative-skateboard-builder' ), 'text' )
				->rules( required: true, maxLength: TableRow::MAX_SIZE )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'As the maker names it, such as 149 or 5.2.', 'creative-skateboard-builder' ) ),
		);
		$shown   = array();
		foreach ( self::KEYS as $key ) {
			$shown[] = $key->value;
			$column  = Field::of( $key->value, '[specs][' . $key->value . ']', Labels::field( $key ), 'text' );
			$choices = self::choices( $key );
			if ( array() !== $choices ) {
				$column = $column->control( 'select' )->choices( array( '' => __( 'Not set', 'creative-skateboard-builder' ) ) + $choices );
			}
			$columns[] = $column;
		}
		$columns[] = Field::of( 'source', '[source]', __( 'Source', 'creative-skateboard-builder' ), 'text' )
			->rules( maxLength: TableRow::MAX_SOURCE )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Where the figures were read, such as the maker\'s page.', 'creative-skateboard-builder' ) );
		$columns[] = Field::of( 'read_on', '[read_on]', __( 'Read on', 'creative-skateboard-builder' ), 'date' );
		return $columns;
	}

	/**
	 * The figures as the server's own form draws its columns, with no script: each one's label and, for a choice, its
	 * choices, by spec key.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, array{label: string, choices: array<string, string>}>
	 */
	public static function drawn(): array {
		$columns = array();
		foreach ( self::KEYS as $key ) {
			$columns[ $key->value ] = array(
				'label'   => Labels::field( $key ),
				'choices' => self::choices( $key ),
			);
		}
		return $columns;
	}

	/**
	 * A figure's choices, each with its words; none for a figure that is typed.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecKey $key The figure.
	 * @return array<string, string>
	 */
	public static function choices( SpecKey $key ): array {
		$choices = array();
		foreach ( $key->choices() as $choice ) {
			$choices[ $choice ] = Labels::choice( $choice );
		}
		return $choices;
	}

	/**
	 * A column's label or heading with the unit its figure is measured in: "Axle (in)".
	 *
	 * @since 1.7.0
	 *
	 * @param string  $words The label.
	 * @param SpecKey $key   The figure whose unit it takes.
	 */
	public static function withUnit( string $words, SpecKey $key ): string {
		return sprintf(
			/* translators: 1: a spec's name, such as Deck width. 2: its unit, such as in or mm. */
			_x( '%1$s (%2$s)', 'the label of a field, with its unit', 'creative-skateboard-builder' ),
			$words,
			Labels::short( $key ) ?? ''
		);
	}

	/**
	 * How the shop owner changes a chart's sizes: added and edited, each size on one row.
	 */
	private static function edits(): RowEdits {
		return RowEdits::of()
			->words(
				__( 'Add a size', 'creative-skateboard-builder' ),
				__( 'Edit the size', 'creative-skateboard-builder' ),
				__( 'This chart has no sizes yet. Add a size for each truck the maker lists, with its figures.', 'creative-skateboard-builder' ),
				/* translators: %s: the most sizes a maker's chart holds, 100. */
				sprintf( _n( 'A chart holds %s size at most.', 'A chart holds %s sizes at most.', SpecTableEditor::MAX_ROWS, 'creative-skateboard-builder' ), number_format_i18n( SpecTableEditor::MAX_ROWS ) )
			)
			->distinct( array( 'size' ), __( 'Another row has this size. Give each size one row.', 'creative-skateboard-builder' ) );
	}
	/**
	 * How a chart's table draws its sizes: the size as the title at every width; short headings with their units, the
	 * figures at their cells' end, a source's addresses as links named by their site, and compact rows, as core's
	 * tables are (D-1000). A phone shows the size and its axle width; a row's Edit shows the rest (D-792).
	 */
	private static function table(): RowsTable {
		return RowsTable::of()
			->titled( 'size' )
			->headed( self::headings() )
			->figures( array( SpecKey::AxleWidth->value, 'deck_range', SpecKey::TruckHeight->value, SpecKey::MaxWheel->value ) )
			->linking( array( 'source' ) )
			->compact()
			->narrow( 'size', array( SpecKey::AxleWidth->value ) );
	}
	/**
	 * A chart's headings in its table, short, each measure's with its unit, so none wraps: "Axle (in)" for "Axle width
	 * (in)", "Wheel (mm)" for "Largest wheel without risers (mm)" (D-1000). The labels stay the columns' names.
	 *
	 * @return array<string, string>
	 */
	private static function headings(): array {
		$unit = self::withUnit( ... );
		return array(
			SpecKey::AxleWidth->value   => $unit( _x( 'Axle', 'a short column heading for a truck\'s axle width', 'creative-skateboard-builder' ), SpecKey::AxleWidth ),
			'deck_range'                => $unit( _x( 'Deck', 'a short column heading for the range of deck widths a truck fits', 'creative-skateboard-builder' ), SpecKey::DeckMin ),
			SpecKey::TruckHeight->value => $unit( _x( 'Height', 'a short column heading for a truck\'s height', 'creative-skateboard-builder' ), SpecKey::TruckHeight ),
			SpecKey::MaxWheel->value    => $unit( _x( 'Wheel', 'a short column heading for the largest wheel a truck takes without risers', 'creative-skateboard-builder' ), SpecKey::MaxWheel ),
			SpecKey::Baseplate->value   => _x( 'Baseplate', 'a short column heading for a truck\'s baseplate hole pattern', 'creative-skateboard-builder' ),
		);
	}
}
