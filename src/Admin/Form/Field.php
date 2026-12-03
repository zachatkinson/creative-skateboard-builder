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
	 * A list of rows as a field of its form: a table the shop owner adds to, edits in a modal and removes from, which
	 * its `Rows` describe (docs/ADMIN-KIT.md). Each row posts as the list's name with its place and the column's name
	 * after it: `cbuild[guide][0][size]`.
	 *
	 * @since 1.5.0
	 * @since 1.7.0 Takes the list's `Rows`, which hold its id, its columns, its rows, its edits and its table.
	 *
	 * @param Rows   $rows  The list.
	 * @param string $name  The input name its rows are posted under.
	 * @param string $label Its label, translated.
	 *
	 * @throws InvalidArgumentException A list that cannot be drawn.
	 */
	public static function rows( Rows $rows, string $name, string $label ): self {
		self::named( $rows->id, $name, $label );
		$made       = new self( $rows->id, $name, $label, RowsType::NAME );
		$made->rows = $rows;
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
	 * The field with a note the page draws under it as its help, where the note is within HELP_LIMIT characters. A note
	 * is written for the page, and one that names a long attribute or chart can be over the limit, so the field is then
	 * drawn without (the 1.6.0 cohesion review's §1.13, D-1180; the cohesion review's C-42).
	 *
	 * @since 1.7.0 From `PartSpecs\NoteAsHelp::on()`.
	 *
	 * @param string $note The note, translated, or ''.
	 */
	public function helpWhereFits( string $note ): self {
		// Counted in characters by the pattern alone, which needs no mbstring (#72).
		return '' === $note || preg_match_all( '/./us', $note ) > self::HELP_LIMIT ? $this : $this->help( $note );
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
}
