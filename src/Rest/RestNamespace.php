<?php
/**
 * The REST API's namespace.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The REST API's namespace: the state route's, Site Health's, and every address of it the plugin writes (S3-22),
 * which `OneOwnerTest` holds to this one copy. Not on `Options`, which a request that began on 1.6.0 holds without it
 * (D-1351).
 *
 * @since 1.7.0
 */
final class RestNamespace {

	/**
	 * The namespace.
	 *
	 * @since 1.7.0
	 */
	public const string NAME = 'cbuild/v1';
}
