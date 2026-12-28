<?php
/**
 * A link of the builder's, followed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;

/**
 * The build an address carries, as the builder reads it when the link is followed (the 1.14.0 audit's TUNIT-31, where
 * the tests of the builder's links each read the query by hand).
 */
final class FollowedLink {

	/**
	 * The build an address carries.
	 *
	 * @param string $url The address.
	 */
	public static function of( string $url ): BuildLink {
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
		return BuildLink::read( $query[ BuildLink::PARAM ] ?? null );
	}
}
