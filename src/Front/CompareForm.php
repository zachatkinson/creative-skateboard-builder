<?php
/**
 * Where My builds' compare form is sent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the compare's form is sent, by GET so it works without JavaScript (#136, D-411), and the fields that keep My
 * builds' own query: a form sent by GET drops the query its action has, as a site without pretty permalinks gives My
 * builds one. The compare's, not the account hooks' (the cohesion review's C-79), and a class of its own, as 1.6.0's
 * `CompareView`, which a request that began on 1.6.0 can hold, can gain no method (D-1352).
 *
 * @since 1.7.0
 */
final class CompareForm {

	/**
	 * The form's action and its fields.
	 *
	 * @since 1.7.0
	 *
	 * @param string $url My builds' address.
	 * @return array{action: string, fields: array<string, string>}
	 */
	public static function of( string $url ): array {
		// The builder's forms read an address the same way, so the two carry the same fields (S3-16, D-1707).
		[ $action, $fields ] = FormFields::form( $url );
		return array(
			'action' => $action,
			'fields' => array_column( $fields, 'value', 'name' ),
		);
	}
}
