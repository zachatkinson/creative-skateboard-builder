<?php
/**
 * The builds My builds is asked to compare.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Port\UuidPattern;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The request's `cbuild_compare[]`, read for `MyBuildsPage`: `CompareView` builds the table, and read the request too
 * (the m23 whole read's F6-11, refiled as the 1.14.0 whole read's FRT-104). `CompareView::asked()` stays, asking this,
 * as 1.13.0's code calls it (D-208).
 *
 * @since 1.14.0
 */
final class CompareAsked {

	/**
	 * The UUIDs this request asks to compare, each once, in the order sent; any that is no UUID is left out.
	 *
	 * @since 1.14.0
	 *
	 * @return list<string>|null Null where no compare is asked.
	 */
	public static function uuids(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A view of the customer's own builds, read by GET; it changes nothing.
		if ( ! isset( $_GET[ CompareView::PARAM ] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- As above; each is checked against a UUID's form below.
		$sent  = is_array( $_GET[ CompareView::PARAM ] ) ? wp_unslash( $_GET[ CompareView::PARAM ] ) : array();
		$uuids = array();
		foreach ( $sent as $uuid ) {
			if ( is_string( $uuid ) && 1 === preg_match( UuidPattern::PATTERN, $uuid ) && ! in_array( $uuid, $uuids, true ) ) {
				$uuids[] = $uuid;
			}
		}
		return $uuids;
	}
}
