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
 * choices and the limits the server holds it to (M15's principle 2, docs/ADMIN-KIT.md); a list's are its `Rows`. The
 * strings arrive translated: the kit has no words of its own. Each method returns a new field, so a description shared between screens is never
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
	public const array TYPES = array( 'text', 'integer', 'number', 'datetime', 'date', 'media', 'boolean', 'email', 'password', 'telephone', 'color', 'url', 'array' );

	/**
	 * The controls DataForm 12.0.1 registers (`dataform-controls/index.tsx`, D-553).
	 */
	public const array CONTROLS = array( 'adaptiveSelect', 'array', 'checkbox', 'color', 'combobox', 'datetime', 'date', 'email', 'telephone', 'url', 'integer', 'number', 'password', 'radio', 'select', 'text', 'toggle', 'textarea', 'toggleGroup' );

	/**
	 * The longest help a field or card may carry (M15's principle 4). Held in CI over the plugin's own words and its
	 * shipped translations (`HelpLengthTest`), not at run time: a translation from elsewhere is drawn whole (D-740).
	 */
	public const int HELP_LIMIT = 140;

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
	 * A list's columns and rows; null for any other field.
	 *
	 * @var Rows|null
	 */
	private ?Rows $rows = null;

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
		self::named( $id, $name, $label );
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
		self::named( $id, $control, $label );
		$made          = new self( $id, '', $label, 'text' );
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
		self::named( $id, $id, $label );
		$made        = new self( $id, '', $label, 'text' );
		$made->value = $words;
		return $made->with( 'readOnly', true );
	}

	/**
	 * A list of rows as a field of its form (docs/ADMIN-KIT.md): this release's screens make one with `RowsField::of()`.
	 *
	 * @api Kept with 1.6.0's parameters for a request that began on 1.6.0, whose screens call it (D-208, D-1614). It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 * @since 1.5.0
	 *
	 * @param string      $id      Its id, as of() takes it.
	 * @param string      $name    The input name its rows are posted under.
	 * @param string      $label   Its label, translated.
	 * @param list<Field> $columns Its columns, each posted inside its row: a name that starts with "[".
	 * @param int         $max     The most rows it holds, Rows::LIMIT at most.
	 *
	 * @throws InvalidArgumentException A list that cannot be drawn.
	 */
	public static function rows( string $id, string $name, string $label, array $columns, int $max ): self {
		self::named( $id, $name, $label );
		$made       = new self( $id, $name, $label, RowsType::NAME );
		$made->rows = Rows::of( $id, $columns, $max );
		return $made;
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
	 * The field's choices, in order. From 1.9.0 a choice may be offered only while other fields of the form hold one of
	 * some values, as a field is shown by `visibleWhen()`; where the field holds a choice no longer offered, the kit
	 * moves it to the first choice offered (#260, D-2173).
	 *
	 * @since 1.5.0
	 * @since 1.9.0 The choices' conditions.
	 *
	 * @param array<array-key, string>                   $choices Each value and its label, translated; a key PHP holds as a number, such as "1", is sent as text.
	 * @param array<string, array<string, list<string>>> $when    By a choice's value, the other fields' ids and the
	 *                                                            values each must hold for it to be offered.
	 *
	 * @throws InvalidArgumentException A condition on a choice the field has not.
	 */
	public function choices( array $choices, array $when = array() ): self {
		$elements = array();
		foreach ( $choices as $value => $label ) {
			$element = array(
				'value' => (string) $value,
				'label' => $label,
			);
			if ( isset( $when[ $value ] ) ) {
				$element['when'] = $when[ $value ];
			}
			$elements[] = $element;
		}
		$unknown = array_diff_key( $when, $choices );
		if ( array() !== $unknown ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" offers "%s" on a condition, and has no such choice.', $this->id, (string) array_key_first( $unknown ) ) ) );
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
	 * takes a function the server cannot send). From 1.8.0 a second call adds a condition, and the field shows while
	 * every one holds, as a trick's switch does under the 3D view and the Trick buttons (D-1904).
	 *
	 * @since 1.5.0
	 *
	 * @param string       $field  The other field's id.
	 * @param list<string> $values The values it shows for.
	 */
	public function visibleWhen( string $field, array $values ): self {
		$when           = $this->extra['visibleWhen'] ?? null;
		$when           = is_array( $when ) ? $when : array();
		$when[ $field ] = $values;
		return $this->with( 'visibleWhen', $when );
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
	 * The first field it is shown with, or null. A field may be shown with more than one from 1.8.0: `Conditions::of()`
	 * names each (COH-C-6, D-2358).
	 *
	 * @since 1.5.0
	 * @api For a request that began on 1.8.0, whose `Rows` calls it (D-1351). It stays while a release a shop updates
	 *      from reads it.
	 */
	public function condition(): ?string {
		return Conditions::of( $this )[0] ?? null;
	}

	/**
	 * The list with its rows, each keyed by its columns' ids.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param list<array<string, string>> $rows The rows.
	 */
	public function listed( array $rows ): self {
		$list = $this->listOnly( 'rows' );
		return $this->relisted( $list->listed( $rows ) );
	}

	/**
	 * The list with the words its buttons and its empty table say.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param string $add  Add's words.
	 * @param string $edit Edit's words.
	 * @param string $none What an empty table says.
	 * @param string $full What a full list says.
	 */
	public function words( string $add, string $edit, string $none, string $full ): self {
		$list = $this->listOnly( 'words' );
		return $this->relisted( $list->editedBy( $list->edits()->words( $add, $edit, $none, $full ) ) );
	}

	/**
	 * The list in an order the shop owner sets, with what is said when a row moves.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param string $moved What is said when a row moves.
	 */
	public function ordered( string $moved ): self {
		$list = $this->listOnly( 'an order' );
		return $this->relisted( $list->editedBy( $list->edits()->ordered( $moved ) ) );
	}

	/**
	 * The list with no two rows alike in its columns, and what is said of one that is.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param list<string> $columns The columns.
	 * @param string       $message What is said of a row like another.
	 */
	public function distinct( array $columns, string $message ): self {
		$list = $this->listOnly( 'rows kept apart' );
		return $this->relisted( $list->editedBy( $list->edits()->distinct( $columns, $message ) ) );
	}

	/**
	 * The list's rows fixed, in an order the shop owner sets.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param string $moved What is said when a row moves.
	 */
	public function fixed( string $moved ): self {
		$list = $this->listOnly( 'a fixed set' );
		return $this->relisted( $list->editedBy( $list->edits()->fixed( $moved ) ) );
	}

	/**
	 * The list with columns each row carries that its table does not show.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param list<string> $columns The columns.
	 */
	public function carries( array $columns ): self {
		$list = $this->listOnly( 'columns carried' );
		return $this->relisted( $list->carries( $columns ) );
	}

	/**
	 * The list's table with a range: two columns shown as one.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param string                $id        The range's id.
	 * @param string                $label     Its label, translated.
	 * @param string                $from      The column it starts from.
	 * @param string                $to        The column it ends at.
	 * @param string                $message   What is said of a range that ends before it starts.
	 * @param array<string, string> $words     Its words for both, from and to.
	 * @param string                $separator The decimal separator.
	 *
	 * @throws InvalidArgumentException A field that is no list, or a range it does not fit.
	 */
	public function range( string $id, string $label, string $from, string $to, string $message, array $words, string $separator = '.' ): self {
		return $this->relisted( $this->listOnly( 'range' )->range( $id, $label, $from, $to, $message, $words, $separator ) );
	}

	/**
	 * The list's table on a phone: its title column, and the columns under it.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param string       $title   The title column.
	 * @param list<string> $columns The columns under it.
	 */
	public function narrow( string $title, array $columns = array() ): self {
		$list = $this->listOnly( 'phone columns' );
		return $this->relisted( $list->drawnBy( $list->table()->narrow( $title, $columns ) ) );
	}

	/**
	 * The list's table with the column each row is named by.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param string $title The column.
	 */
	public function titled( string $title ): self {
		$list = $this->listOnly( 'title' );
		return $this->relisted( $list->drawnBy( $list->table()->titled( $title ) ) );
	}

	/**
	 * The list's table with its columns' headings.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param array<string, string> $headings Each column's heading.
	 */
	public function headed( array $headings ): self {
		$list = $this->listOnly( 'headings' );
		return $this->relisted( $list->drawnBy( $list->table()->headed( $headings ) ) );
	}

	/**
	 * The list's table with columns of figures.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param list<string> $columns The columns.
	 */
	public function figures( array $columns ): self {
		$list = $this->listOnly( 'figures' );
		return $this->relisted( $list->drawnBy( $list->table()->figures( $columns ) ) );
	}

	/**
	 * The list's table with columns that link.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 *
	 * @param list<string> $columns The columns.
	 */
	public function linking( array $columns ): self {
		$list = $this->listOnly( 'links' );
		return $this->relisted( $list->drawnBy( $list->table()->linking( $columns ) ) );
	}

	/**
	 * The list's table drawn compact.
	 *
	 * @api For a request that began on 1.6.0, whose screens call it (D-208, D-1614); `Rows` holds it. It stays
	 *      while a release a shop updates from draws its lists through it (D-1900).
	 */
	public function compact(): self {
		$list = $this->listOnly( 'density' );
		return $this->relisted( $list->drawnBy( $list->table()->compact() ) );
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
		) + ( $this->rows?->toArray() ?? array() ) + $this->extra;
	}

	/**
	 * Refuses a field whose id is no slug, or that has no input name or no label.
	 *
	 * @param string $id    Its id.
	 * @param string $name  Its input name.
	 * @param string $label Its label.
	 *
	 * @throws InvalidArgumentException A description that cannot be drawn.
	 */
	private static function named( string $id, string $name, string $label ): void {
		if ( ! FieldId::is( $id ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'A field id is a slug; "%s" is not.', $id ) ) );
		}
		if ( '' === $name ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" needs an input name.', $id ) ) );
		}
		if ( '' === trim( $label ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" needs a label.', $id ) ) );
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

	/**
	 * The list's rows, refused for any other field.
	 *
	 * @param string $what What was asked of it.
	 *
	 * @throws InvalidArgumentException A field that is no list.
	 */
	private function listOnly( string $what ): Rows {
		if ( null === $this->rows ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The field "%s" is not a list, so it takes no %s.', $this->id, $what ) ) );
		}
		return $this->rows;
	}

	/**
	 * A copy with its list's rows changed.
	 *
	 * @param Rows $rows The rows.
	 */
	private function relisted( Rows $rows ): self {
		$copy       = clone $this;
		$copy->rows = $rows;
		return $copy;
	}
}
