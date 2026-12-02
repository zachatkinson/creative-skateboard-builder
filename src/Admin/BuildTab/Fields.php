<?php
/**
 * The Build tab's fields as its template draws them, each with what was not saved of it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws the tab's fields for the form with no script, which the admin kit stands in front of (D-609): each carries the
 * sentence of what was not saved of it, by its ID or the ID of a control inside it.
 *
 * @since 1.6.0
 */
final class Fields {

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param array<string, string> $errors What was not saved, by the ID of the field or of the row it belongs to: the ID
	 *                                      of the sentence that says why.
	 */
	public function __construct( private array $errors = array() ) {}

	/**
	 * A field as the template draws it.
	 *
	 * @since 1.6.0
	 *
	 * @param string                    $id    The control's ID.
	 * @param string                    $name  The name it is sent under.
	 * @param string                    $label Its label.
	 * @param string                    $type  `text`, `textarea`, `checkbox`, `select`, `search`, `hidden` or `static`.
	 * @param string|array<int, string> $value Its value; for a search field, what is chosen, by ID.
	 * @param array<string, mixed>      $more  `options`, `note`, `class`, `multiple`, `data` and `max`, where it has them.
	 * @return array<string, mixed>
	 */
	public function field( string $id, string $name, string $label, string $type, string|array $value, array $more = array() ): array {
		$error = $this->errors[ $id ] ?? '';
		foreach ( $this->errors as $field => $sentence ) {
			// A problem deeper than a field, an ID in a list of them, is the field's.
			if ( '' === $error && str_starts_with( $field, $id . '-' ) && 'hidden' !== $type ) {
				$error = $sentence;
			}
		}
		return $more + array(
			'id'       => $id,
			'name'     => $name,
			'label'    => $label,
			'type'     => $type,
			'value'    => $value,
			'error'    => $error,
			'options'  => array(),
			'note'     => '',
			'class'    => '',
			'multiple' => false,
			'data'     => array(),
			'max'      => 0,
			'choose'   => array(),
		);
	}

	/**
	 * Whether any of these fields was not saved.
	 *
	 * @since 1.6.0
	 *
	 * @param list<array<string, mixed>> $fields The fields.
	 */
	public static function wrong( array $fields ): bool {
		foreach ( $fields as $field ) {
			if ( '' !== ( $field['error'] ?? '' ) ) {
				return true;
			}
		}
		return false;
	}
}
