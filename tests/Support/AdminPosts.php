<?php
/**
 * A form sent to an admin screen, as PHP's superglobals carry it in WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * For an integration test of an admin screen's own form.
 */
trait AdminPosts {

	/**
	 * Set a form's fields, slashed as WordPress slashes them, with the form's nonce or none, after clearing the fields
	 * an earlier send set.
	 *
	 * @param list<string>         $clear  The screen's fields, each cleared first.
	 * @param array<string, mixed> $fields The form's fields.
	 * @param string               $nonce  The nonce's action, or empty to send none.
	 */
	private static function posted( array $clear, array $fields, string $nonce ): void {
		foreach ( $clear as $field ) {
			unset( $_POST[ $field ], $_REQUEST[ $field ] );
		}
		foreach ( wp_slash( $fields ) as $name => $value ) {
			$_POST[ $name ] = $value;
		}
		if ( '' !== $nonce ) {
			$_REQUEST['_wpnonce'] = wp_create_nonce( $nonce );
		}
	}
}
