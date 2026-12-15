<?php
/**
 * A visit to a page with a build in its address, as the SEO and share card tests make it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;

/**
 * For an integration test case: `go_to()` with the build, and the build in `$_GET` as the request would carry it.
 */
trait VisitsBuilds {

	/**
	 * Visits a page, with a build in its address or none.
	 *
	 * @param int                       $post  The page.
	 * @param array<string, mixed>|null $build The build, under `cbuild`.
	 */
	private function visit( int $post, ?array $build = null ): void {
		$url = (string) get_permalink( $post );
		$this->go_to( null === $build ? $url : add_query_arg( array( BuildLink::PARAM => $build ), $url ) );
		unset( $_GET[ BuildLink::PARAM ] );
		if ( null !== $build ) {
			$_GET[ BuildLink::PARAM ] = $build;
		}
	}
}
