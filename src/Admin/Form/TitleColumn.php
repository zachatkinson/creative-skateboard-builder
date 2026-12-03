<?php
/**
 * A DataViews table's title column and what a phone's width shows, in the one shape the script reads.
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
 * Describes a DataViews table's title column and its phone view in one shape, for a screen's `Table` and a list's
 * `RowsTable` alike, which `assets/src/admin/form/title-column.ts` reads (the cohesion review's C-47, D-1230): the
 * title, the column under it where there is one, and at a phone's width the columns beside them (D-792, D-1000).
 *
 * @since 1.7.0
 */
final class TitleColumn {

	/**
	 * The title column at every width: DataViews' primary column, with a column under it in grey, or none.
	 *
	 * @since 1.7.0
	 *
	 * @param string $title       The title column's id.
	 * @param string $description The column shown under it, or '' for none.
	 * @return array{title: string, description?: string}
	 *
	 * @throws InvalidArgumentException The same column twice.
	 */
	public static function titled( string $title, string $description = '' ): array {
		if ( $title === $description ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'A table shows its column "%s" under itself.', $title ) ) );
		}
		return array( 'title' => $title ) + ( '' === $description ? array() : array( 'description' => $description ) );
	}

	/**
	 * What a phone's width shows: the title column, the column under it, and the columns beside them.
	 *
	 * @since 1.7.0
	 *
	 * @param string       $title       The title column's id.
	 * @param string       $description The column shown under it, or '' for none.
	 * @param list<string> $columns     The columns beside them.
	 * @return array{title: string, description?: string, columns: list<string>}
	 *
	 * @throws InvalidArgumentException A column named twice.
	 */
	public static function narrow( string $title, string $description = '', array $columns = array() ): array {
		$shape = array( 'title' => $title ) + ( '' === $description ? array() : array( 'description' => $description ) ) + array( 'columns' => array_values( $columns ) );
		$named = self::named( $shape );
		$twice = array_diff_key( $named, array_unique( $named ) );
		if ( array() !== $twice ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'A table names the column "%s" twice for a phone.', reset( $twice ) ) ) );
		}
		return $shape;
	}

	/**
	 * The columns a shape names, in its order.
	 *
	 * @since 1.7.0
	 *
	 * @param array{title: string, description?: string, columns?: list<string>} $shape A title or a phone's view.
	 * @return list<string>
	 */
	public static function named( array $shape ): array {
		return array( $shape['title'], ...( isset( $shape['description'] ) ? array( $shape['description'] ) : array() ), ...( $shape['columns'] ?? array() ) );
	}
}
