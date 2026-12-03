<?php
/**
 * The start of a mount of the admin kit: its box, its description and the box for the server's own controls.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one shape a form's and a table's mount share, so `Mount` and `TableMount` write it the same way. A class of its
 * own, as `Mount` shipped in 1.6.0 and takes no new static method (D-1351, D-1503).
 *
 * @since 1.7.0 From `Mount::shell()`, private.
 */
final class MountShell {

	/**
	 * A mount's start: its box, named by its kind and its ID, what is said before the description, the description as
	 * JSON in a script that is not run, and the box for the server's own controls. `Mount::close()` ends it.
	 *
	 * @since 1.7.0
	 *
	 * @param string       $kind        The mount's class: `cbuild-form` or `cbuild-table`.
	 * @param string       $id          The form's or the table's ID.
	 * @param array<mixed> $description What the kit draws.
	 * @param string       $before      HTML said before the description, already escaped.
	 */
	public static function open( string $kind, string $id, array $description, string $before ): string {
		// JSON_HEX_TAG writes < and > as < and >, so no field's or row's words can end the script early.
		$json = wp_json_encode( $description, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES );
		return sprintf(
			'<div class="%1$s" data-%1$s="%2$s">%4$s<script type="application/json" class="%1$s__description">%3$s</script><div class="%1$s__server">',
			$kind,
			esc_attr( $id ),
			false === $json ? '{}' : $json,
			$before
		);
	}
}
