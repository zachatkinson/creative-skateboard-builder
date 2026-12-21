<?php
/**
 * A field's value, as a request sent it, cleaned as a key or a whole number.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One value a request sent, unslashed, read as a key or as a whole number, or empty or 0 where none was sent: the rule
 * `Queried` reads the address's fields by and `PostedField` the posted form's (D-3980). The readers find the value;
 * this cleans it.
 *
 * @since 1.13.0
 */
final class FieldValue {

	/**
	 * The value.
	 *
	 * @since 1.13.0
	 *
	 * @param string|null $sent The value as sent, unslashed, or null where none was.
	 */
	public function __construct( private readonly ?string $sent ) {}

	/**
	 * The value as a key: lower case letters, digits, dashes and underscores.
	 *
	 * @since 1.13.0
	 */
	public function key(): string {
		return null === $this->sent ? '' : sanitize_key( $this->sent );
	}

	/**
	 * The value as a whole number, 0 or more.
	 *
	 * @since 1.13.0
	 */
	public function number(): int {
		return null === $this->sent ? 0 : absint( $this->sent );
	}
}
