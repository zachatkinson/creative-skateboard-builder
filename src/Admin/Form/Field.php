<?php
/**
 * One field of an admin form, described once for the server's template and the script's DataForm.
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
 * A field's id, the input name its value is posted under, its label, its DataForm type and control, its help, its
 * choices and the limits the server holds it to (M15's principle 2, docs/ADMIN-KIT.md). The strings arrive translated:
 * the kit has no words of its own. Each method returns a new field, so a description shared between screens is never
 * changed by one of them. A description that would draw a broken form is refused where it is written.
 *
 * The limits are hints for the script; the server's own check decides, and its answer comes back through Errors.
 *
 * @since 1.5.0
 */
final class Field {

	/**
	 * The field types DataForm 12.0.1 knows (`FieldTypeName`, D-553).
	 */
	public const TYPES = array( 'text', 'integer', 'number', 'datetime', 'date', 'media', 'boolean', 'email', 'password', 'telephone', 'color', 'url', 'array' );

	/**
	 * The controls DataForm 12.0.1 registers (`dataform-controls/index.tsx`, D-553).
	 */
	public const CONTROLS = array( 'adaptiveSelect', 'array', 'checkbox', 'color', 'combobox', 'datetime', 'date', 'email', 'telephone', 'url', 'integer', 'number', 'password', 'radio', 'select', 'text', 'toggle', 'textarea', 'toggleGroup' );

	/**
	 * The longest help a field or card may carry (M15's principle 4). Held in CI over the plugin's own words and its
	 * shipped translations (`HelpLengthTest`), not at run time: a translation from elsewhere is drawn whole (D-740).
	 */
	public const HELP_LIMIT = 140;

	/**
	 * The most rows a list may hold: the most of any of M15's lists, a maker's chart's 100 sizes (D-640).
	 */
	public const ROWS_LIMIT = 100;

	/**
	 * A list's type: rows of columns, drawn as a table with a modal (docs/ADMIN-KIT.md), not one of DataForm's.
	 */
	private const ROWS = 'rows';

	/**
	 * What the field says of itself beyond its id, name, label and type, keyed as the script reads it.
	 *
	 * @var array<string, mixed>
	 */
	private array $extra = array();

	/**
	 * The field's value, as the input holds it.
	 *
	 * @var string
	 */
	private string $value = '';

	/**
	 * The id of the server's own control, where the screen drew it with one of its own; null for the kit's.
	 *
	 * @var string|null
	 */
	private ?string $control = null;

	/**
	 * A list's column ids, in order; none for any other field.
	 *
	 * @var list<string>
	 */
	private array $columns = array();

	/**
	 * A field.
	 *
	 * @param string $id    Its id: a slug.
	 * @param string $name  The input name its value is posted under.
	 * @param string $label Its label.
	 * @param string $type  Its DataForm type.
	 */
	private function __construct(
		public readonly string $id,
		public readonly string $name,
		public readonly string $label,
		public readonly string $type,
	) {}

	/**
	 * A field.
	 *
	 * @since 1.5.0
	 *
	 * @param string $id    Its id: lowercase letters, digits and underscores, starting with a letter.
	 * @param string $name  The input name its value is posted under, as the server form names it.
	 * @param string $label Its label, translated.
	 * @param string $type  One of TYPES.
	 *
	 * @throws InvalidArgumentException A description that cannot be drawn.
	 */
	public static function of( string $id, string $name, string $label, string $type ): self {
		if ( 1 !== preg_match( '/^[a-z][a-z0-9_]*$/', $id ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'A field id is a slug; "%s" is not.', $id ) ) );
		}
		if ( '' === $name ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" needs an input name.', $id ) ) );
		}
		if ( '' === trim( $label ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" needs a label.', $id ) ) );
		}
		if ( ! in_array( $type, self::TYPES, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" has the type "%s", which DataForm has not.', $id, $type ) ) );
		}
		return new self( $id, $name, $label, $type );
	}

	/**
	 * A part of the server's form shown in its card as the server drew it: the element of that id is moved into the
	 * card, and back when the kit gives the page back, so its controls post as they always did. For what DataForm can't
	 * draw yet, such as a list WooCommerce's own search fields fill (D-609). It posts nothing of the kit's.
	 *
	 * @since 1.5.0
	 *
	 * @param string $id      Its id, as of() takes it.
	 * @param string $label   Its label, translated: what the summary of refusals names it.
	 * @param string $control The id of the element the server drew.
	 *
	 * @throws InvalidArgumentException A description that cannot be drawn.
	 */
	public static function drawn( string $id, string $label, string $control ): self {
		if ( '' === $control ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" needs the id of what the server drew.', $id ) ) );
		}
		$made          = new self( self::of( $id, $control, $label, 'text' )->id, '', $label, 'text' );
		$made->control = $control;
		return $made->with( 'control', 'drawn' )->with( 'drawn', $control );
	}

	/**
	 * Words that are only read, such as what a closed card holds, for its summary (DataForm's card `summary` names a
	 * field). It has no control and posts nothing (D-609).
	 *
	 * @since 1.5.0
	 *
	 * @param string $id    Its id, as of() takes it.
	 * @param string $label Its label, translated.
	 * @param string $words What it says, translated.
	 *
	 * @throws InvalidArgumentException A description that cannot be drawn.
	 */
	public static function says( string $id, string $label, string $words ): self {
		$made        = new self( self::of( $id, $id, $label, 'text' )->id, '', $label, 'text' );
		$made->value = $words;
		return $made->with( 'readOnly', true );
	}

	/**
	 * A list of rows, each a value for each column: a table the shop owner adds to, edits in a modal, removes from with
	 * an Undo, and, once ordered(), reorders. Each row posts as the list's name with its place and the column's name
	 * after it: `cbuild[guide][0][size]`.
	 *
	 * @since 1.5.0
	 *
	 * @param string      $id      Its id, as of() takes it.
	 * @param string      $name    The input name its rows are posted under.
	 * @param string      $label   Its label, translated.
	 * @param list<Field> $columns Its columns: fields whose names are what follows a row's place, such as `[size]`.
	 * @param int         $max     The most rows it holds, from 1 to ROWS_LIMIT.
	 *
	 * @throws InvalidArgumentException A list that cannot be drawn.
	 */
	public static function rows( string $id, string $name, string $label, array $columns, int $max ): self {
		$list = self::of( $id, $name, $label, 'text' );
		if ( array() === $columns ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" needs a column.', $id ) ) );
		}
		if ( $max < 1 || $max > self::ROWS_LIMIT ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" holds at least one row and at most %d rows.', $id, self::ROWS_LIMIT ) ) );
		}
		$described = array();
		$ids       = array_map( static fn( Field $column ): string => $column->id, $columns );
		foreach ( $columns as $column ) {
			if ( isset( $described[ $column->id ] ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has the column "%s" twice.', $id, $column->id ) ) );
			}
			if ( self::ROWS === $column->type ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has a list inside a list.', $id ) ) );
			}
			if ( ! str_starts_with( $column->name, '[' ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The column "%s" of the list "%s" is posted inside its row: its name starts with "[".', $column->id, $id ) ) );
			}
			// A column may be shown by another of its row, in the modal: the table shows what the row holds (D-608).
			$by = $column->condition();
			if ( null !== $by && ( $by === $column->id || ! in_array( $by, $ids, true ) ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The column "%s" of the list "%s" is shown by "%s", which is no other column of its row.', $column->id, $id, $by ) ) );
			}
			$described[ $column->id ] = $column->toArray();
		}
		$made          = new self( $id, $name, $label, self::ROWS );
		$made->extra   = $list->extra;
		$made->columns = array_keys( $described );
		return $made->with( 'columns', array_values( $described ) )
			->with( 'rows', array() )
			->with( 'max', $max )
			->with( 'ordered', false );
	}

	/**
	 * The list with its rows, as the server holds them.
	 *
	 * @since 1.5.0
	 *
	 * @param list<array<string, string>> $rows Each row's values, by column id.
	 *
	 * @throws InvalidArgumentException A field that is not a list, or a row with a column the list has not.
	 */
	public function listed( array $rows ): self {
		$this->listOnly( 'rows' );
		$listed = array();
		foreach ( $rows as $row ) {
			foreach ( array_keys( $row ) as $key ) {
				if ( ! in_array( $key, $this->columns, true ) ) {
					throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has no column "%s".', $this->id, $key ) ) );
				}
			}
			$full = array();
			foreach ( $this->columns as $column ) {
				$full[ $column ] = $row[ $column ] ?? '';
			}
			$listed[] = $full;
		}
		return $this->with( 'rows', $listed );
	}

	/**
	 * The list's words, translated.
	 *
	 * @since 1.5.0
	 *
	 * @param string $add   Its Add button, such as "Add a mapping".
	 * @param string $edit  Its modal's title for a row, such as "Edit the mapping".
	 * @param string $none  What it says with no rows: what a row is for, and the first step.
	 * @param string $full  What it says once it holds its most rows, such as "The mapping holds 50 lines at most.".
	 *
	 * @throws InvalidArgumentException A field that is not a list.
	 */
	public function words( string $add, string $edit, string $none, string $full ): self {
		$this->listOnly( 'words' );
		return $this->with(
			'words',
			array(
				'add'   => $add,
				'edit'  => $edit,
				'empty' => $none,
				'full'  => $full,
			)
		);
	}

	/**
	 * The list in an order that matters: each row moves up and down, and a screen reader hears where it went, as the
	 * Build tab's Slots say it (#203).
	 *
	 * @since 1.5.0
	 * @since 1.6.0 What a move says.
	 *
	 * @param string $moved Where a moved row now is, translated: `%1$s` the words its first column shows, `%2$d` its
	 *                      place from 1, `%3$d` how many rows there are. "%1$s is now layer %2$d of %3$d.".
	 *
	 * @throws InvalidArgumentException A field that is not a list.
	 */
	public function ordered( string $moved ): self {
		$this->listOnly( 'an order' );
		return $this->with( 'ordered', true )->with( 'moved', $moved );
	}

	/**
	 * The list's rows kept apart: the modal refuses a row whose values in these columns are another row's (D-608).
	 * The server still refuses a duplicate it is sent.
	 *
	 * @since 1.5.0
	 *
	 * @param list<string> $columns The columns' ids: one at least.
	 * @param string       $message What the modal says, translated.
	 *
	 * @throws InvalidArgumentException A field that is not a list, or a column it has not.
	 */
	public function distinct( array $columns, string $message ): self {
		$this->listOnly( 'rows kept apart' );
		if ( array() === $columns ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" keeps its rows apart by one column at least.', $this->id ) ) );
		}
		foreach ( $columns as $column ) {
			if ( ! in_array( $column, $this->columns, true ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has no column "%s".', $this->id, $column ) ) );
			}
		}
		return $this->with(
			'distinct',
			array(
				'columns' => array_values( $columns ),
				'message' => $message,
			)
		);
	}

	/**
	 * The list as a fixed set of rows, in an order that matters: none is added, edited or removed, and each moves up
	 * and down (D-608).
	 *
	 * @since 1.5.0
	 * @since 1.6.0 What a move says.
	 *
	 * @param string $moved Where a moved row now is, as ordered() takes it.
	 *
	 * @throws InvalidArgumentException A field that is not a list.
	 */
	public function fixed( string $moved ): self {
		$this->listOnly( 'a fixed set' );
		return $this->ordered( $moved )->with( 'fixed', true );
	}

	/**
	 * Columns a row carries and posts as it was given them, shown neither in the table nor the modal: values the screen
	 * keeps and does not edit, such as a figure a chart holds that none of its columns shows (D-640).
	 *
	 * @since 1.5.0
	 *
	 * @param list<string> $columns The columns' ids.
	 *
	 * @throws InvalidArgumentException A field that is not a list, a column it has not, or one its range shows.
	 */
	public function carries( array $columns ): self {
		$this->listOnly( 'columns carried' );
		$range = $this->extra['range'] ?? null;
		$ends  = is_array( $range ) ? array( $range['from'] ?? '', $range['to'] ?? '' ) : array();
		foreach ( $columns as $column ) {
			$this->hasColumn( $column );
			if ( in_array( $column, $ends, true ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The column "%s" of the list "%s" is shown in its range, so it is not carried.', $column, $this->id ) ) );
			}
		}
		return $this->with( 'carried', array_values( $columns ) );
	}

	/**
	 * What the list's table shows at a phone's width, 782 pixels and under, so no column is cut or needs a sideways
	 * scroll (the M15 walkthrough's #3, D-792): a column as DataViews' title and the columns beside it. A row's Edit
	 * shows the rest.
	 *
	 * @since 1.5.0
	 *
	 * @param string       $title   The title column's id, or the range's.
	 * @param list<string> $columns The columns beside it.
	 *
	 * @throws InvalidArgumentException A field that is not a list, a column its table does not show, or one named twice.
	 */
	public function narrow( string $title, array $columns = array() ): self {
		$this->listOnly( 'phone columns' );
		$named = array( $title, ...$columns );
		$this->shows( $named );
		if ( count( $named ) !== count( array_unique( $named ) ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" names a column twice for a phone.', $this->id ) ) );
		}
		return $this->with(
			'narrow',
			array(
				'title'   => $title,
				'columns' => array_values( $columns ),
			)
		);
	}

	/**
	 * The list's table with a column as its title at every width, as core's tables have one (D-1000): DataViews'
	 * primary column, its words bold, taking the width the other columns leave.
	 *
	 * @since 1.5.0
	 *
	 * @param string $title The title column's id, or the range's.
	 *
	 * @throws InvalidArgumentException A field that is not a list, or a column its table does not show.
	 */
	public function titled( string $title ): self {
		$this->listOnly( 'title' );
		$this->shows( array( $title ) );
		return $this->with( 'titled', $title );
	}

	/**
	 * The list's table with short headings, as core's are, so none wraps: each column's heading in a few words, such as
	 * "Axle (in)", while its label stays its name for a screen reader and in the modal (D-1000).
	 *
	 * @since 1.5.0
	 *
	 * @param array<string, string> $headings Each heading, translated, by the column's id or the range's.
	 *
	 * @throws InvalidArgumentException A field that is not a list, a column its table does not show, or no words.
	 */
	public function headed( array $headings ): self {
		$this->listOnly( 'headings' );
		$this->shows( array_keys( $headings ) );
		foreach ( $headings as $column => $words ) {
			if ( '' === trim( $words ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" gives its column "%s" a heading of no words.', $this->id, $column ) ) );
			}
		}
		return $this->with( 'headed', $headings );
	}

	/**
	 * The list's table with columns of figures typed as words, such as an axle's 8.25 or a deck range's "7.75 to 8.5",
	 * drawn at their cells' end, as DataViews draws a column of numbers (D-1000).
	 *
	 * @since 1.5.0
	 *
	 * @param list<string> $columns The columns' ids, or the range's.
	 *
	 * @throws InvalidArgumentException A field that is not a list, or a column its table does not show.
	 */
	public function figures( array $columns ): self {
		$this->listOnly( 'figures' );
		$this->shows( $columns );
		return $this->with( 'figures', array_values( $columns ) );
	}

	/**
	 * The list's table with columns whose web addresses are drawn as links named by their site, such as
	 * "independenttrucks.com", each with its whole address as its title; the row's Edit shows the address as typed
	 * (D-1000). The words around an address are drawn as they are, and the column wraps between 10 and 16 rem, so a
	 * source of several addresses keeps the title's room.
	 *
	 * @since 1.5.0
	 *
	 * @param list<string> $columns The columns' ids.
	 *
	 * @throws InvalidArgumentException A field that is not a list, or a column its table does not show.
	 */
	public function linking( array $columns ): self {
		$this->listOnly( 'links' );
		$this->shows( $columns );
		return $this->with( 'linking', array_values( $columns ) );
	}

	/**
	 * The list's table drawn compact, DataViews' density with the least room around each row, for a table of many short
	 * figures such as a maker's chart (D-1000).
	 *
	 * @since 1.5.0
	 *
	 * @throws InvalidArgumentException A field that is not a list.
	 */
	public function compact(): self {
		$this->listOnly( 'density' );
		return $this->with( 'compact', true );
	}

	/**
	 * Refuses a column the list's table does not show: it shows each column but those carried and a range's two ends,
	 * and shows the range in their place.
	 *
	 * @param list<string> $named The columns' ids.
	 *
	 * @throws InvalidArgumentException A column its table does not show.
	 */
	private function shows( array $named ): void {
		$range  = $this->extra['range'] ?? null;
		$hidden = array_merge(
			(array) ( $this->extra['carried'] ?? array() ),
			is_array( $range ) ? array( $range['from'] ?? '', $range['to'] ?? '' ) : array()
		);
		$shown  = array_filter( $this->columns, static fn( string $column ): bool => ! in_array( $column, $hidden, true ) );
		if ( is_array( $range ) ) {
			$shown[] = $range['id'] ?? '';
		}
		foreach ( $named as $column ) {
			if ( ! in_array( $column, $shown, true ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" shows no column "%s" in its table.', $this->id, $column ) ) );
			}
		}
	}

	/**
	 * Two columns shown as one range: one column of the table, saying both ends in the words given, and one field of
	 * the modal with the two side by side. The modal refuses a row whose first is over its second where both are plain
	 * numbers or fractions, and says the message on the first (D-640). The server still refuses what it is sent.
	 *
	 * @since 1.5.0
	 *
	 * @param string                $id        The range's id, as of() takes it: no column's.
	 * @param string                $label     Its label, translated.
	 * @param string                $from      The first column's id.
	 * @param string                $to        The second column's id.
	 * @param string                $message   What the modal says when the first is over the second, translated.
	 * @param array<string, string> $words     The table's words, translated: `both` with %1$s and %2$s, `from` and `to`
	 *                                         with %s, for the first or the second alone.
	 * @param string                $separator The decimal separator the columns are typed with.
	 *
	 * @throws InvalidArgumentException A field that is not a list, or a range that cannot be drawn.
	 */
	public function range( string $id, string $label, string $from, string $to, string $message, array $words, string $separator = '.' ): self {
		$this->listOnly( 'range' );
		self::of( $id, $id, $label, 'text' );
		if ( in_array( $id, $this->columns, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" has the id of a column.', $id, $this->id ) ) );
		}
		$this->hasColumn( $from );
		$this->hasColumn( $to );
		if ( $from === $to ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" goes from one column to another.', $id, $this->id ) ) );
		}
		$carried = $this->extra['carried'] ?? array();
		if ( is_array( $carried ) && ( in_array( $from, $carried, true ) || in_array( $to, $carried, true ) ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" shows a column that is carried.', $id, $this->id ) ) );
		}
		if ( ! isset( $words['both'], $words['from'], $words['to'] ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The range "%s" of the list "%s" needs its words for both, from and to.', $id, $this->id ) ) );
		}
		return $this->with(
			'range',
			array(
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
			)
		);
	}

	/**
	 * Refuses a column a list has not.
	 *
	 * @param string $column The column's id.
	 *
	 * @throws InvalidArgumentException A column the list has not.
	 */
	private function hasColumn( string $column ): void {
		if ( ! in_array( $column, $this->columns, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The list "%s" has no column "%s".', $this->id, $column ) ) );
		}
	}

	/**
	 * Refuses a list's method on a field that is not one.
	 *
	 * @param string $what What was asked of it.
	 *
	 * @throws InvalidArgumentException A field that is not a list.
	 */
	private function listOnly( string $what ): void {
		if ( self::ROWS !== $this->type ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" is not a list, so it takes no %s.', $this->id, $what ) ) );
		}
	}

	/**
	 * The field with its value.
	 *
	 * @since 1.5.0
	 *
	 * @param string $value The value, as the input holds it.
	 */
	public function value( string $value ): self {
		$copy        = clone $this;
		$copy->value = $value;
		return $copy;
	}

	/**
	 * The field with its help.
	 *
	 * @since 1.5.0
	 *
	 * @param string $help The help, translated. Its words in English are HELP_LIMIT characters at most, with a translators'
	 *                     comment that says so, and CI holds them and the shipped translations to it; a longer
	 *                     translation from elsewhere is drawn whole, and the browser wraps it (D-740).
	 */
	public function help( string $help ): self {
		return $this->with( 'description', $help );
	}

	/**
	 * The field drawn with a control of DataForm's.
	 *
	 * @since 1.5.0
	 *
	 * @param string $control One of CONTROLS.
	 *
	 * @throws InvalidArgumentException A control DataForm has not.
	 */
	public function control( string $control ): self {
		if ( ! in_array( $control, self::CONTROLS, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" asks for the control "%s", which DataForm has not.', $this->id, $control ) ) );
		}
		return $this->with( 'control', $control );
	}

	/**
	 * The field's choices, in order.
	 *
	 * @since 1.5.0
	 *
	 * @param array<string, string> $choices Each value and its label, translated.
	 */
	public function choices( array $choices ): self {
		$elements = array();
		foreach ( $choices as $value => $label ) {
			$elements[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}
		return $this->with( 'elements', $elements );
	}

	/**
	 * The limits the server holds the field to, given to the script as hints.
	 *
	 * @since 1.5.0
	 *
	 * @param bool        $required  Whether it needs a value.
	 * @param int|null    $min       Its least value.
	 * @param int|null    $max       Its greatest value.
	 * @param int|null    $maxLength Its longest value, in characters.
	 * @param string|null $pattern   A pattern its value matches, in JavaScript's syntax.
	 *
	 * @throws InvalidArgumentException A least value over the greatest.
	 */
	public function rules( bool $required = false, ?int $min = null, ?int $max = null, ?int $maxLength = null, ?string $pattern = null ): self {
		if ( null !== $min && null !== $max && $min > $max ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" has a min over its max.', $this->id ) ) );
		}
		$rules = array_filter(
			array(
				'required'  => $required ? true : null,
				'min'       => $min,
				'max'       => $max,
				'maxLength' => $maxLength,
				'pattern'   => $pattern,
			),
			static fn( mixed $rule ): bool => null !== $rule
		);
		return $this->with( 'rules', $rules );
	}

	/**
	 * The field with a unit or a word after its control.
	 *
	 * @since 1.5.0
	 *
	 * @param string $suffix The suffix, translated.
	 */
	public function suffix( string $suffix ): self {
		return $this->with( 'suffix', $suffix );
	}

	/**
	 * The field's placeholder, such as the value a variation takes from its parent.
	 *
	 * @since 1.5.0
	 *
	 * @param string $placeholder The placeholder, translated.
	 */
	public function placeholder( string $placeholder ): self {
		return $this->with( 'placeholder', $placeholder );
	}

	/**
	 * The field shown but not changed here, since its value comes from elsewhere.
	 *
	 * @since 1.5.0
	 *
	 * @param string $source Where its value comes from, translated.
	 */
	public function readOnly( string $source ): self {
		return $this->with( 'readOnly', true )->with( 'source', $source );
	}

	/**
	 * The field shown only while another field of the form holds one of some values (DataForm's `isVisible`, which
	 * takes a function the server cannot send).
	 *
	 * @since 1.5.0
	 *
	 * @param string       $field  The other field's id.
	 * @param list<string> $values The values it shows for.
	 */
	public function visibleWhen( string $field, array $values ): self {
		return $this->with( 'visibleWhen', array( $field => $values ) );
	}

	/**
	 * The field with the id of the control the screen drew for it, which the summary's links go to with no script: for
	 * a screen whose controls kept the ids they had before the kit (D-608).
	 *
	 * @since 1.5.0
	 *
	 * @param string $control The control's id.
	 */
	public function at( string $control ): self {
		$copy          = clone $this;
		$copy->control = $control;
		return $copy;
	}

	/**
	 * The id of the control the screen drew for it, or null for the kit's own.
	 *
	 * @since 1.5.0
	 */
	public function controlId(): ?string {
		return $this->control;
	}

	/**
	 * The field it is shown with, or null.
	 *
	 * @since 1.5.0
	 */
	public function condition(): ?string {
		$when = $this->extra['visibleWhen'] ?? null;
		return is_array( $when ) ? (string) array_key_first( $when ) : null;
	}

	/**
	 * The field as the script reads it.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array(
			'id'    => $this->id,
			'name'  => $this->name,
			'label' => $this->label,
			'type'  => $this->type,
			'value' => $this->value,
		) + $this->extra;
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
