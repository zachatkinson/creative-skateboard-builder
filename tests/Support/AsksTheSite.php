<?php
/**
 * A test's requests: a user signed in, a REST request dispatched with the routes it reaches, a form's summary read.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * For IntegrationTestCase: what a test asks of the site as a request, out of the base class (the 1.11.0 release audit's D-18, D-3581).
 */
trait AsksTheSite {

	/**
	 * A new user with this role, signed in (the 1.11.0 audit's ALL-L-2: eleven tests each wrote it).
	 *
	 * @param string $role The role.
	 * @return int The user's ID.
	 */
	protected function signedInAs( string $role ): int {
		$user = (int) self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user );
		return $user;
	}

	/**
	 * Dispatch a request as the server would, its headers added (ALL-L-2: written in five tests).
	 *
	 * @param \WP_REST_Request<array<string, mixed>> $request The request.
	 */
	protected static function dispatched( \WP_REST_Request $request ): \WP_REST_Response {
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( \WP_REST_Response::class, $response );
		return $response;
	}

	/**
	 * A form's summary notice in this markup, at its opening tag, or a failure where there is none. Its attributes are
	 * read, not matched as text: WordPress 7.2's `wp_get_admin_notice()` writes them through the HTML API, in another
	 * order than 7.1's (wp-includes/functions.php:9403, D-2400).
	 *
	 * @param string $html The markup.
	 */
	protected static function summary( string $html ): \WP_HTML_Tag_Processor {
		$tag = new \WP_HTML_Tag_Processor( $html );
		self::assertTrue( $tag->next_tag( array( 'class_name' => 'cbuild-form__summary' ) ), 'a form summary' );
		return $tag;
	}

	/**
	 * Registers the REST routes this test reaches, once each, on its own server (#274, D-2603). The plugin adds its
	 * routes once a process, at the first `rest_api_init`, and WordPress takes the hooks back after each test, so a
	 * test registers what it asks for. A server not yet built is built here, which fires `rest_api_init` once; one the
	 * test already built is given the routes by firing it again.
	 *
	 * @param class-string<\CreativeBranding\SkateboardBuilder\Hookable> ...$hookables The routes' classes.
	 */
	protected function restRoutes( string ...$hookables ): \WP_REST_Server {
		foreach ( $hookables as $hookable ) {
			$this->service( $hookable )->register();
		}
		if ( null === ( $GLOBALS['wp_rest_server'] ?? null ) ) {
			return rest_get_server();
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, to build the routes.
		do_action( 'rest_api_init', rest_get_server() );
		return rest_get_server();
	}
}
