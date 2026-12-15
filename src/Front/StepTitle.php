<?php
/**
 * The page's title on a page with a build in its address.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The builder's step before the page's own title, in the page's own pattern around it; the clean page keeps its own,
 * for search, and an SEO plugin's title is kept where nothing is to be said (D-149). `PageHooks::title()` held this;
 * the hook now calls it (the 1.11.0 release audit's D-15, D-3547).
 *
 * @since 1.11.0
 */
final class StepTitle {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param BuilderPlace           $place Which kit a page shows.
	 * @param Closure(): BuilderPage $page  The renderer, made at its first ask.
	 * @param Closure(): OwnTitle    $own   The page's own title, shared with the renderer.
	 */
	public function __construct( private BuilderPlace $place, private Closure $page, private Closure $own ) {}

	/**
	 * The title, or the one given where the page says no step.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $title The title an SEO plugin has written, or an empty string for WordPress's own.
	 */
	public function of( mixed $title ): mixed {
		$sent = RequestedBuild::sent();
		$own  = ( $this->own )();
		if ( $own->asking() || PageTitle::asking() || ! is_array( $sent ) || array() === $sent || ! is_singular() ) {
			return $title;
		}
		$post = get_queried_object();
		$kit  = $post instanceof WP_Post ? $this->place->kit( $post->ID, $post->post_type ) : 0;
		if ( ! $post instanceof WP_Post || $kit < 1 ) {
			return $title;
		}
		$step = ( $this->page )()->title( $kit, RequestedBuild::link(), (string) get_permalink( $post ) );
		if ( null === $step || '' === $step ) {
			return $title;
		}
		$around = PageTitle::around( $own->read() );
		return esc_html( $around['before'] . $step . $around['after'] );
	}
}
