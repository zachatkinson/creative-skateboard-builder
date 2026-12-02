<?php
/**
 * New identifiers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A build in the cart is told from another of the same parts by an identifier of its own (spec: Data model).
 *
 * @since 0.5.0
 */
interface Uuids {

	/**
	 * What a UUID sent back is read by: 36 of lowercase hex digits and hyphens, with nothing after (S3-15).
	 *
	 * @since 1.7.0
	 */
	public const string PATTERN = '/\A[0-9a-f-]{36}\z/';

	/**
	 * A new version 4 UUID.
	 *
	 * @since 0.5.0
	 */
	public function next(): string;
}
