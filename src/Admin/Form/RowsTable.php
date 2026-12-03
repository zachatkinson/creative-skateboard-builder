<?php
/**
 * How a list's table draws its rows, described once for the script's DataViews table.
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
 * A list's table: its title column, its short headings, its columns of figures and of links, what it shows at a
 * phone's width and its density, each named by a column's id or the range's (D-792, D-1000). `Rows::drawnBy()` checks
 * that the table shows each column it names. Each method returns a new table. The strings arrive translated.
 *
 * @since 1.7.0
 */
final class RowsTable {

	/**
	 * What it says, keyed as the script reads it.
	 *
	 * @var array<string, mixed>
	 */
	private array $said = array();

	/**
	 * The columns it names, by what it says of them.
	 *
	 * @var array<string, list<string>>
	 */
	private array $named = array();

	/**
	 * A table drawn as DataViews draws one, with no column named.
	 *
	 * @since 1.7.0
	 */
	public static function of(): self {
		return new self();
	}

	/**
	 * What the table shows at a phone's width, 782 pixels and under, so no column is cut or needs a sideways scroll
	 * (the M15 walkthrough's #3, D-792): a column as DataViews' title and the columns beside it. A row's Edit shows the
	 * rest.
	 *
	 * @since 1.7.0
	 *
	 * @param string       $title   The title column's id, or the range's.
	 * @param list<string> $columns The columns beside it.
	 *
	 * @throws InvalidArgumentException A column named twice.
	 */
	public function narrow( string $title, array $columns = array() ): self {
		$named = array( $title, ...$columns );
		if ( count( $named ) !== count( array_unique( $named ) ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'A list\'s table names the column "%s" twice for a phone.', $title ) ) );
		}
		return $this->with(
			'narrow',
			array(
				'title'   => $title,
				'columns' => array_values( $columns ),
			),
			$named
		);
	}

	/**
	 * A column as the table's title at every width, as core's tables have one (D-1000): DataViews' primary column, its
	 * words bold, taking the width the other columns leave.
	 *
	 * @since 1.7.0
	 *
	 * @param string $title The title column's id, or the range's.
	 */
	public function titled( string $title ): self {
		return $this->with( 'titled', $title, array( $title ) );
	}

	/**
	 * Short headings, as core's are, so none wraps: each column's heading in a few words, such as "Axle (in)", while
	 * its label stays its name for a screen reader and in the modal (D-1000).
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, string> $headings Each heading, translated, by the column's id or the range's.
	 *
	 * @throws InvalidArgumentException A heading of no words.
	 */
	public function headed( array $headings ): self {
		foreach ( $headings as $column => $words ) {
			if ( '' === trim( $words ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'A list\'s table gives its column "%s" a heading of no words.', $column ) ) );
			}
		}
		return $this->with( 'headed', $headings, array_map( 'strval', array_keys( $headings ) ) );
	}

	/**
	 * Columns of figures typed as words, such as an axle's 8.25 or a deck range's "7.75 to 8.5", drawn at their cells'
	 * end, as DataViews draws a column of numbers (D-1000).
	 *
	 * @since 1.7.0
	 *
	 * @param list<string> $columns The columns' ids, or the range's.
	 */
	public function figures( array $columns ): self {
		return $this->with( 'figures', array_values( $columns ), array_values( $columns ) );
	}

	/**
	 * Columns whose web addresses are drawn as links named by their site, such as "independenttrucks.com", each with
	 * its whole address as its title; the row's Edit shows the address as typed (D-1000). The words around an address
	 * are drawn as they are, and the column wraps between 10 and 16 rem, so a source of several addresses keeps the
	 * title's room.
	 *
	 * @since 1.7.0
	 *
	 * @param list<string> $columns The columns' ids.
	 */
	public function linking( array $columns ): self {
		return $this->with( 'linking', array_values( $columns ), array_values( $columns ) );
	}

	/**
	 * The table drawn compact, DataViews' density with the least room around each row, for a table of many short
	 * figures such as a maker's chart (D-1000).
	 *
	 * @since 1.7.0
	 */
	public function compact(): self {
		return $this->with( 'compact', true, array() );
	}

	/**
	 * Every column it names, once.
	 *
	 * @since 1.7.0
	 *
	 * @return list<string>
	 */
	public function named(): array {
		return array_values( array_unique( array_merge( ...array_values( $this->named ) ) ) );
	}

	/**
	 * The table as the script reads it.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return $this->said;
	}

	/**
	 * A copy with one more thing said.
	 *
	 * @param string       $key     What, as the script reads it.
	 * @param mixed        $value   Its value.
	 * @param list<string> $columns The columns it names.
	 */
	private function with( string $key, mixed $value, array $columns ): self {
		$copy                = clone $this;
		$copy->said[ $key ]  = $value;
		$copy->named[ $key ] = $columns;
		return $copy;
	}
}
