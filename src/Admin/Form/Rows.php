<?php
/**
 * A list's columns and the rows they hold, described once for the server's template and the script's table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The columns a list's rows hold: each a field whose name is what follows a row's place, such as `[size]`, the rows
 * the server holds, the most it may hold, the columns carried unseen and two shown as one range (docs/ADMIN-KIT.md).
 * How the shop owner changes its rows is its `RowEdits`, and how its table draws them its `RowsTable`; a list refuses
 * either when it names a column the list has not, or one its table does not show. `Field::rows()` makes it a field of
 * its form. Each method returns a new list.
 *
 * @since 1.7.0
 */
final class Rows {

	/**
	 * The most rows a list may hold: the most of any of M15's lists, a maker's chart's 100 sizes (D-640).
	 */
	public const int LIMIT = 100;

	/**
	 * Each row's values, by column id, every column in each.
	 *
	 * @var list<array<string, string>>
	 */
	private array $rows = array();

	/**
	 * The columns a row carries and posts as it was given them, shown nowhere.
	 *
	 * @var list<string>|null
	 */
	private ?array $carried = null;

	/**
	 * Two columns shown as one, as the script reads it.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $range = null;

	/**
	 * How the shop owner changes the rows.
	 *
	 * @var RowEdits
	 */
	private RowEdits $edits;

	/**
	 * How the table draws the rows.
	 *
	 * @var RowsTable
	 */
	private RowsTable $table;

	/**
	 * A list.
	 *
	 * @param string                     $id      Its id.
	 * @param list<string>               $columns Its column ids, in order.
	 * @param list<array<string, mixed>> $shapes  Each column as the script reads it.
	 * @param int                        $max     The most rows it holds.
	 * @param list<Field>                $fields  Its columns, as they were given.
	 */
	private function __construct(
		public readonly string $id,
		private readonly array $columns,
		private readonly array $shapes,
		private readonly int $max,
		private readonly array $fields,
	) {
		$this->edits = RowEdits::of();
		$this->table = RowsTable::of();
	}

	/**
	 * Its columns, as `of()` was given them.
	 *
	 * @since 1.7.0
	 *
	 * @return list<Field>
	 */
	public function fields(): array {
		return $this->fields;
	}

	/**
	 * The most rows it holds.
	 *
	 * @since 1.7.0
	 */
	public function max(): int {
		return $this->max;
	}

	/**
	 * How the shop owner edits its rows.
	 *
	 * @since 1.7.0
	 */
	public function edits(): RowEdits {
		return $this->edits;
	}

	/**
	 * How its table draws its rows.
	 *
	 * @since 1.7.0
	 */
	public function table(): RowsTable {
		return $this->table;
	}

	/**
	 * A list's columns.
	 *
	 * @since 1.7.0
	 *
	 * @param string      $id      Its id: the field's, as `Field::of()` takes it.
	 * @param list<Field> $columns Its columns: fields whose names are what follows a row's place, such as `[size]`.
	 * @param int         $max     The most rows it holds, from 1 to LIMIT.
	 *
	 * @throws InvalidArgumentException A list that cannot be drawn.
	 */
	public static function of( string $id, array $columns, int $max ): self {
		if ( array() === $columns ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" needs a column.', $id ) ) );
		}
		if ( $max < 1 || $max > self::LIMIT ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" holds at least one row and at most %d rows.', $id, self::LIMIT ) ) );
		}
		$described = array();
		$ids       = array_map( static fn( Field $column ): string => $column->id, $columns );
		foreach ( $columns as $column ) {
			if ( isset( $described[ $column->id ] ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has the column "%s" twice.', $id, $column->id ) ) );
			}
			self::column( $id, $column, $ids );
			$described[ $column->id ] = $column->toArray();
		}
		return new self( $id, array_keys( $described ), array_values( $described ), $max, $columns );
	}

	/**
	 * Refuses a column that cannot be drawn in a row.
	 *
	 * @param string       $id     The list's id.
	 * @param Field        $column The column.
	 * @param list<string> $ids    Every column's id.
	 *
	 * @throws InvalidArgumentException A column that cannot be drawn in a row.
	 */
	private static function column( string $id, Field $column, array $ids ): void {
		if ( RowsType::NAME === $column->type ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has a list inside a list.', $id ) ) );
		}
		if ( ! str_starts_with( $column->name, '[' ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The column "%s" of the list "%s" is posted inside its row: its name starts with "[".', $column->id, $id ) ) );
		}
		// A column may be shown by others of its row, in the modal: the table shows what the row holds (D-608). Each one,
		// as the modal and the row's keeping read every condition (D-1904, COH-C-6, D-2358).
		foreach ( Conditions::of( $column ) as $by ) {
			if ( $by === $column->id || ! in_array( $by, $ids, true ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The column "%s" of the list "%s" is shown by "%s", which is no other column of its row.', $column->id, $id, $by ) ) );
			}
		}
	}

	/**
	 * The list with its rows, as the server holds them.
	 *
	 * @since 1.7.0
	 *
	 * @param list<array<string, string>> $rows Each row's values, by column id.
	 *
	 * @throws InvalidArgumentException A row with a column the list has not.
	 */
	public function listed( array $rows ): self {
		$listed = array();
		foreach ( $rows as $row ) {
			array_map( fn( string $key ) => $this->has( $key ), array_keys( $row ) );
			$full = array();
			foreach ( $this->columns as $column ) {
				$full[ $column ] = $row[ $column ] ?? '';
			}
			$listed[] = $full;
		}
		$copy       = clone $this;
		$copy->rows = $listed;
		return $copy;
	}

	/**
	 * Columns a row carries and posts as it was given them, shown neither in the table nor the modal: values the screen
	 * keeps and does not edit, such as a figure a chart holds that none of its columns shows (D-640).
	 *
	 * @since 1.7.0
	 *
	 * @param list<string> $columns The columns' ids.
	 *
	 * @throws InvalidArgumentException A column the list has not, one its range shows, or one its table shows by name.
	 */
	public function carries( array $columns ): self {
		$ends = null === $this->range ? array() : array( $this->range['from'], $this->range['to'] );
		foreach ( $columns as $column ) {
			$this->has( $column );
			if ( in_array( $column, $ends, true ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The column "%s" of the list "%s" is shown in its range, so it is not carried.', $column, $this->id ) ) );
			}
		}
		$copy          = clone $this;
		$copy->carried = array_values( $columns );
		return $copy->drawnBy( $this->table );
	}

	/**
	 * Two columns shown as one range: one column of the table, saying both ends in the words given, and one field of
	 * the modal with the two side by side. The modal refuses a row whose first is over its second where both are plain
	 * numbers or fractions, and says the message on the first (D-640). The server still refuses what it is sent.
	 *
	 * @since 1.7.0
	 *
	 * @param string                $id        The range's id, as `Field::of()` takes it: no column's.
	 * @param string                $label     Its label, translated.
	 * @param string                $from      The first column's id.
	 * @param string                $to        The second column's id.
	 * @param string                $message   What the modal says when the first is over the second, translated.
	 * @param array<string, string> $words     The table's words, translated: `both` with %1$s and %2$s, `from` and `to`
	 *                                         with %s, for the first or the second alone.
	 * @param string                $separator The decimal separator the columns are typed with.
	 *
	 * @throws InvalidArgumentException A range that cannot be drawn.
	 */
	public function range( string $id, string $label, string $from, string $to, string $message, array $words, string $separator = '.' ): self {
		if ( ! FieldId::is( $id ) || '' === trim( $label ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" is not a slug with a label.', $id, $this->id ) ) );
		}
		if ( in_array( $id, $this->columns, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" has the id of a column.', $id, $this->id ) ) );
		}
		$this->has( $from );
		$this->has( $to );
		if ( $from === $to ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" goes from one column to another.', $id, $this->id ) ) );
		}
		$carried = $this->carried ?? array();
		if ( in_array( $from, $carried, true ) || in_array( $to, $carried, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" shows a column that is carried.', $id, $this->id ) ) );
		}
		if ( ! isset( $words['both'], $words['from'], $words['to'] ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" needs its words for both, from and to.', $id, $this->id ) ) );
		}
		$copy        = clone $this;
		$copy->range = array(
			'id'        => $id,
			'label'     => $label,
			'from'      => $from,
			'to'        => $to,
			'message'   => $message,
			'words'     => array(
				'both' => $words['both'],
				'from' => $words['from'],
				'to'   => $words['to'],
			),
			'separator' => $separator,
		);
		return $copy->drawnBy( $this->table );
	}

	/**
	 * The list with how the shop owner changes its rows.
	 *
	 * @since 1.7.0
	 *
	 * @param RowEdits $edits Its words, its order and the columns that keep its rows apart.
	 *
	 * @throws InvalidArgumentException Rows kept apart by a column the list has not.
	 */
	public function editedBy( RowEdits $edits ): self {
		array_map( fn( string $column ) => $this->has( $column ), $edits->apart() );
		$copy        = clone $this;
		$copy->edits = $edits;
		return $copy;
	}

	/**
	 * The list with how its table draws its rows.
	 *
	 * @since 1.7.0
	 *
	 * @param RowsTable $table Its title, headings and the columns it draws apart.
	 *
	 * @throws InvalidArgumentException A column its table does not show.
	 */
	public function drawnBy( RowsTable $table ): self {
		$hidden = array_merge( $this->carried ?? array(), null === $this->range ? array() : array( $this->range['from'], $this->range['to'] ) );
		$shown  = array_filter( $this->columns, static fn( string $column ): bool => ! in_array( $column, $hidden, true ) );
		if ( null !== $this->range ) {
			$shown[] = $this->range['id'];
		}
		foreach ( $table->named() as $column ) {
			if ( ! in_array( $column, $shown, true ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" shows no column "%s" in its table.', $this->id, $column ) ) );
			}
		}
		$copy        = clone $this;
		$copy->table = $table;
		return $copy;
	}

	/**
	 * Refuses a column the list has not.
	 *
	 * @param string $column The column's id.
	 *
	 * @throws InvalidArgumentException A column the list has not.
	 */
	private function has( string $column ): void {
		if ( ! in_array( $column, $this->columns, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has no column "%s".', $this->id, $column ) ) );
		}
	}

	/**
	 * The list as the script reads it, its edits and table with it.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array_filter(
			array(
				'columns' => $this->shapes,
				'rows'    => $this->rows,
				'max'     => $this->max,
				'carried' => $this->carried,
				'range'   => $this->range,
			),
			static fn( mixed $said ): bool => null !== $said
		) + $this->edits->toArray() + $this->table->toArray();
	}
}
