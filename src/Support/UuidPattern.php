<?php
/**
 * The pattern a UUID the plugin made matches.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one pattern the saved builds' and the cart's UUIDs are read by (the 1.6.0 audit's S3-15): lower-case hex and
 * hyphens, 36 of them, with `\z`, so a trailing newline is not one. Not on `Port\Uuids`, which a request that began on
 * 1.6.0 can hold without it (D-1351).
 *
 * @since 1.7.0
 */
final class UuidPattern {

	/**
	 * The pattern.
	 *
	 * @since 1.7.0
	 */
	public const string PATTERN = '/\A[0-9a-f-]{36}\z/';
}
