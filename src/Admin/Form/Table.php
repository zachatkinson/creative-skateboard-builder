<?php
/**
 * A table of records the admin kit draws with DataViews: searched, filtered and paged, over the server's own table.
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
 * What a screen lists and nobody edits in place, such as an import's changes or the Catalogue check's findings (D-630).
 * The screen prints its own table between open() and close(), which is the page with no script; the script draws a
 * DataViews table of the same rows in front of it, with a search, filters on the columns that have them, pages and,
 * where the screen asks, a view kept for each user and an action on the rows picked.
 *
 *     <div class="cbuild-table" data-cbuild-table="{id}">
 *       <script type="application/json" class="cbuild-table__description">{description}</script>
 *       <div class="cbuild-table__server">{the server's table}</div>
 *     </div>
 *
 * The words arrive translated: the kit has none of its own. Each method returns a new table.
 *
 * @since 1.5.0
 */
final class Table {

	/**
	 * The most rows a table carries to the script. The server's own table may list fewer.
	 */
	public const ROWS_LIMIT = 5000;

	/**
	 * The rows a page shows, unless the screen says otherwise.
	 */
	private const PER_PAGE = 20;

	/**
	 * The rows, each its id and a value by column id.
	 *
	 * @var list<array<string, string>>
	 */
	private array $rows = array();

	/**
	 * How many rows there were before the limit.
	 *
	 * @var int
	 */
	private int $total = 0;

	/**
	 * What the table says of itself beyond its id, label and columns, keyed as the script reads it.
	 *
	 * @var array<string, mixed>
	 */
	private array $extra = array();

	/**
	 * The columns held between two widths, as `extra['sized']` says them, kept typed for the next one (D-1000).
	 *
	 * @var array<string, array{minWidth: string, maxWidth: string}>
	 */
	private array $sized = array();

	/**
	 * A table.
	 *
	 * @param string                                                                                                                                                                  $id      Its id.
	 * @param string                                                                                                                                                                  $label   Its name.
	 * @param array<string, array{id: string, label: string, search: bool, type?: string, link?: string, elements?: list<array{value: string, label: string}>, shown?: list<string>}> $columns Its columns, by id.
	 */
	private function __construct(
		public readonly string $id,
		private readonly string $label,
		private array $columns,
	) {}

	/**
	 * A table.
	 *
	 * @since 1.5.0
	 *
	 * @param string                $id      Its id: lowercase letters, digits and hyphens, starting with a letter.
	 * @param string                $label   Its name, translated: the table's region is named by it.
	 * @param array<string, string> $columns Each column's label, translated, by its id: a slug. One at least.
	 *
	 * @throws InvalidArgumentException A table that cannot be drawn.
	 */
	public static function of( string $id, string $label, array $columns ): self {
		if ( 1 !== preg_match( '/^[a-z][a-z0-9-]*$/', $id ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'A table id is a slug; "%s" is not.', $id ) ) );
		}
		if ( '' === trim( $label ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" needs a label.', $id ) ) );
		}
		if ( array() === $columns ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" needs a column.', $id ) ) );
		}
		$described = array();
		foreach ( $columns as $column => $name ) {
			$column = (string) $column;
			if ( 1 !== preg_match( '/^[a-z][a-z0-9_]*$/', $column ) || 'id' === $column ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" has the column "%s", which is not a slug other than id.', $id, $column ) ) );
			}
			$described[ $column ] = array(
				'id'     => $column,
				'label'  => $name,
				'search' => false,
			);
		}
		return new self( $id, $label, $described );
	}

	/**
	 * The table with its rows: each an `id` and a value for each column. A row may also carry the address a linked
	 * column goes to, under the name linked() gave it, so the rows are listed after the links. Past ROWS_LIMIT, the
	 * rest are counted, not carried.
	 *
	 * @since 1.5.0
	 *
	 * @param list<array<string, string>> $rows The rows.
	 *
	 * @throws InvalidArgumentException A row with no id, an id twice, or a value the table has no place for.
	 */
	public function listed( array $rows ): self {
		$known = array_merge( array( 'id' ), array_keys( $this->columns ), array_column( $this->columns, 'link' ) );
		$seen  = array();
		$kept  = array();
		foreach ( $rows as $row ) {
			$id = $row['id'] ?? '';
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'Each row of the table "%s" needs an id of its own; "%s" is not.', $this->id, $id ) ) );
			}
			$seen[ $id ] = $id;
			foreach ( array_keys( $row ) as $key ) {
				if ( ! in_array( $key, $known, true ) ) {
					throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" has no column "%s".', $this->id, $key ) ) );
				}
			}
			if ( count( $kept ) < self::ROWS_LIMIT ) {
				$full = array();
				foreach ( $known as $key ) {
					$full[ $key ] = $row[ $key ] ?? '';
				}
				$kept[] = $full;
			}
		}
		$copy        = clone $this;
		$copy->rows  = $kept;
		$copy->total = count( $rows );
		return $copy;
	}

	/**
	 * The table with these columns searched by its search field.
	 *
	 * @since 1.5.0
	 *
	 * @param list<string> $columns The columns' ids.
	 * @param string       $label   The search field's label, translated, such as "Search by part".
	 *
	 * @throws InvalidArgumentException A column the table has not.
	 */
	public function searched( array $columns, string $label ): self {
		$copy = clone $this;
		foreach ( $columns as $column ) {
			$copy->known( $column );
			$copy->columns[ $column ]['search'] = true;
		}
		return $copy->with( 'search', $label );
	}

	/**
	 * The table with a column of whole numbers, such as a file's rows: sorted as numbers and written as the page's
	 * language writes them. Each row's value in it is digits alone.
	 *
	 * @since 1.5.0
	 *
	 * @param string $column The column's id.
	 *
	 * @throws InvalidArgumentException A column the table has not.
	 */
	public function numbered( string $column ): self {
		$this->known( $column );
		$copy                             = clone $this;
		$copy->columns[ $column ]['type'] = 'integer';
		return $copy;
	}

	/**
	 * The table filtered by a column's values: the filter offers these choices, and the rows' values in the column are
	 * among them. The column shows each value's label.
	 *
	 * @since 1.5.0
	 *
	 * @param string                $column  The column's id.
	 * @param array<string, string> $choices Each value and its label, translated, in order.
	 * @param list<string>          $shown   The values the table opens filtered to; none for every row.
	 *
	 * @throws InvalidArgumentException A column the table has not, or a value it does not offer.
	 */
	public function filtered( string $column, array $choices, array $shown = array() ): self {
		$this->known( $column );
		$elements = array();
		foreach ( $choices as $value => $label ) {
			$elements[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}
		foreach ( $shown as $value ) {
			if ( ! array_key_exists( $value, $choices ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" opens filtered to "%s", which its column "%s" does not offer.', $this->id, $value, $column ) ) );
			}
		}
		$described             = $this->columns[ $column ];
		$described['elements'] = $elements;
		if ( array() !== $shown ) {
			$described['shown'] = array_values( $shown );
		}
		$copy                     = clone $this;
		$copy->columns[ $column ] = $described;
		return $copy;
	}

	/**
	 * The table with a column drawn as a link to the address each row holds under another name.
	 *
	 * @since 1.5.0
	 *
	 * @param string $column The column's id.
	 * @param string $link   The name each row's address is under: a slug that is no column's.
	 *
	 * @throws InvalidArgumentException A column the table has not, or a name that is one.
	 */
	public function linked( string $column, string $link ): self {
		$this->known( $column );
		if ( 1 !== preg_match( '/^[a-z][a-z0-9_]*$/', $link ) || 'id' === $link || isset( $this->columns[ $link ] ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" links its column "%s" by "%s", which is not a name of its own.', $this->id, $column, $link ) ) );
		}
		$copy                             = clone $this;
		$copy->columns[ $column ]['link'] = $link;
		return $copy;
	}

	/**
	 * The table with a row action that opens the address its linked column goes to, such as Fix.
	 *
	 * @since 1.5.0
	 *
	 * @param string $column The linked column's id.
	 * @param string $label  The action's label, translated.
	 * @param string $named  Each row's button's name for a screen reader, translated, with one `%s` for the row's
	 *                       value in the column, such as "Fix %s", so a list of buttons is not one word over and
	 *                       over; none for the label alone.
	 *
	 * @throws InvalidArgumentException A column that is not linked, or a name with no `%s` or more than one.
	 */
	public function opens( string $column, string $label, string $named = '' ): self {
		$this->known( $column );
		if ( ! isset( $this->columns[ $column ]['link'] ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" opens by its column "%s", which links nowhere.', $this->id, $column ) ) );
		}
		if ( '' !== $named && 1 !== substr_count( $named, '%s' ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" names its buttons with one %%s.', $this->id ) ) );
		}
		return $this->with(
			'opens',
			array_merge(
				array(
					'column' => $column,
					'label'  => $label,
				),
				'' === $named ? array() : array( 'named' => $named )
			)
		);
	}

	/**
	 * The table with an action on the rows picked, whose column holds one of some values: it asks once, with how many
	 * are picked, then posts their ids under a name with the screen's own submit button, as the server's form does with
	 * no script through a checkbox for each such row.
	 *
	 * @since 1.5.0
	 *
	 * @param string                                                                             $name    The input name the ids are posted under, such as `cbuild_parts[]`.
	 * @param string                                                                             $submit  The id of the server's submit button that sends them.
	 * @param string                                                                             $column  The column whose value makes a row one the action takes.
	 * @param list<string>                                                                       $values  Those values.
	 * @param array{label: string, lead: string, count: string, confirm: string, cancel: string} $words   The action's label, what the question says, how many are picked as a pattern of one `%s`, and its two buttons, translated.
	 *
	 * @throws InvalidArgumentException A column the table has not, or a name or button with nothing in it.
	 */
	public function picked( string $name, string $submit, string $column, array $values, array $words ): self {
		$this->known( $column );
		if ( '' === $name || '' === $submit || array() === $values ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" needs a name, a button and the values its action takes.', $this->id ) ) );
		}
		if ( 1 !== substr_count( $words['count'], '%s' ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" counts its rows with one %%s.', $this->id ) ) );
		}
		return $this->with(
			'picked',
			array(
				'name'   => $name,
				'submit' => $submit,
				'column' => $column,
				'values' => array_values( $values ),
				'words'  => $words,
			)
		);
	}

	/**
	 * What the table shows at a phone's width, 782 pixels and under, so no column is cut or needs a sideways scroll
	 * (the M15 walkthrough's #3, D-792): a column as DataViews' title, a column under it in the same cell, and the
	 * columns beside them. The view a user keeps stays the wider one.
	 *
	 * @since 1.5.0
	 *
	 * @param string       $title       The title column's id.
	 * @param string       $description The column shown under it, or '' for none.
	 * @param list<string> $columns     The columns beside them.
	 *
	 * @throws InvalidArgumentException A column the table has not, or one named twice.
	 */
	public function narrow( string $title, string $description = '', array $columns = array() ): self {
		$under = '' === $description ? array() : array( $description );
		$named = array( $title, ...$under, ...$columns );
		foreach ( $named as $column ) {
			$this->known( $column );
		}
		if ( count( $named ) !== count( array_unique( $named ) ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" names a column twice for a phone.', $this->id ) ) );
		}
		return $this->with(
			'narrow',
			array( 'title' => $title ) + ( '' === $description ? array() : array( 'description' => $description ) ) + array( 'columns' => array_values( $columns ) )
		);
	}

	/**
	 * The table's title column at every width, as core's tables have one (D-1000): DataViews' primary column, the title
	 * bold and taking the width the other columns leave, with a column under it in grey, such as a part's SKU under its
	 * name. A linked title opens its row. narrow() still says what a phone's width shows.
	 *
	 * @since 1.5.0
	 *
	 * @param string $title       The title column's id.
	 * @param string $description The column shown under it, or '' for none.
	 *
	 * @throws InvalidArgumentException A column the table has not, or the same column twice.
	 */
	public function titled( string $title, string $description = '' ): self {
		$this->known( $title );
		if ( '' === $description ) {
			return $this->with( 'titled', array( 'title' => $title ) );
		}
		$this->known( $description );
		if ( $title === $description ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" shows its column "%s" under itself.', $this->id, $title ) ) );
		}
		return $this->with(
			'titled',
			array(
				'title'       => $title,
				'description' => $description,
			)
		);
	}

	/**
	 * The table with a column of sentences held between two widths, such as what a finding says to fix, so it wraps
	 * where it would take the title's room (D-1000).
	 *
	 * @since 1.5.0
	 *
	 * @param string $column The column's id.
	 * @param string $min    The narrowest it is drawn, in rem, such as `16rem`.
	 * @param string $max    The widest, in rem.
	 *
	 * @throws InvalidArgumentException A column the table has not, or a width that is not a number of rem.
	 */
	public function sized( string $column, string $min, string $max ): self {
		$this->known( $column );
		foreach ( array( $min, $max ) as $width ) {
			if ( 1 !== preg_match( '/^\d+(\.\d+)?rem$/', $width ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" sizes its column "%s" in rem, not "%s".', $this->id, $column, $width ) ) );
			}
		}
		if ( (float) $min > (float) $max ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" holds its column "%s" narrower than its narrowest.', $this->id, $column ) ) );
		}
		$sized            = $this->sized;
		$sized[ $column ] = array(
			'minWidth' => $min,
			'maxWidth' => $max,
		);
		$copy             = $this->with( 'sized', $sized );
		$copy->sized      = $sized;
		return $copy;
	}

	/**
	 * The table's view kept for each user, in core's preferences under the screen's scope (views.ts, D-580).
	 *
	 * @since 1.5.0
	 *
	 * @param string $screen The screen, as its entry is named.
	 */
	public function kept( string $screen ): self {
		return $this->with( 'kept', $screen );
	}

	/**
	 * The table with this many rows a page.
	 *
	 * @since 1.5.0
	 *
	 * @param int $rows From 5 to 100.
	 *
	 * @throws InvalidArgumentException Another number.
	 */
	public function paged( int $rows ): self {
		if ( $rows < 5 || $rows > 100 ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" shows from 5 to 100 rows a page.', $this->id ) ) );
		}
		return $this->with( 'perPage', $rows );
	}

	/**
	 * What the table says where no row is left to show, translated.
	 *
	 * @since 1.5.0
	 *
	 * @param string $words The words.
	 */
	public function empty( string $words ): self {
		return $this->with( 'empty', $words );
	}

	/**
	 * Words the script draws under the table, translated, such as how many rows it was not given (beyond()).
	 *
	 * @since 1.5.0
	 *
	 * @param string $words The words.
	 */
	public function footnote( string $words ): self {
		return $this->with( 'footnote', $words );
	}

	/**
	 * How many rows were not carried, past ROWS_LIMIT.
	 *
	 * @since 1.5.0
	 */
	public function beyond(): int {
		return $this->total - count( $this->rows );
	}

	/**
	 * The table as the script reads it.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array_merge(
			array(
				'id'      => $this->id,
				'label'   => $this->label,
				'columns' => array_values( $this->columns ),
				'rows'    => $this->rows,
				'perPage' => self::PER_PAGE,
				'menu'    => Mount::menu(),
			),
			$this->extra
		);
	}

	/**
	 * The mount's start, with the table's description.
	 *
	 * @since 1.5.0
	 * @api Called by name from `templates/admin/check.php` and `templates/admin/import.php`, which the dead-code
	 *      detector does not read (D-1196, D-1194).
	 */
	public function open(): string {
		// JSON_HEX_TAG writes < and > as < and >, so no row's words can end the script early.
		$json = wp_json_encode( $this->toArray(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES );
		return sprintf(
			'<div class="cbuild-table" data-cbuild-table="%1$s"><script type="application/json" class="cbuild-table__description">%2$s</script><div class="cbuild-table__server">',
			esc_attr( $this->id ),
			false === $json ? '{}' : $json
		);
	}

	/**
	 * The mount's end.
	 *
	 * @since 1.5.0
	 * @api Called by name from `templates/admin/check.php` and `templates/admin/import.php`, which the dead-code
	 *      detector does not read (D-1196, D-1194).
	 */
	public static function close(): string {
		return '</div></div>';
	}

	/**
	 * Refuses a column the table has not.
	 *
	 * @param string $column The column's id.
	 *
	 * @throws InvalidArgumentException A column the table has not.
	 */
	private function known( string $column ): void {
		if ( ! isset( $this->columns[ $column ] ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" has no column "%s".', $this->id, $column ) ) );
		}
	}

	/**
	 * A copy with one more thing said.
	 *
	 * @param string $key   What, as the script reads it.
	 * @param mixed  $value Its value.
	 */
	private function with( string $key, mixed $value ): self {
		$copy                = clone $this;
		$copy->extra[ $key ] = $value;
		return $copy;
	}
}
