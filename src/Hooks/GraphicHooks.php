<?php
/**
 * Shoppers' graphics' post type and their retention's job.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use CreativeBranding\SkateboardBuilder\Support\PrivatePostType;
use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers `cbuild_graphic`, the private post each upload is recorded as (D-2075), and runs the daily job that
 * deletes graphics on the retention (spec: Your own graphic, Retention). The type is registered on every request, as
 * a post type is, and as `SpecTableHooks` registers its own: no screen, no REST route, no address, no search and no
 * export, and only who manages WooCommerce may touch one through WordPress's own screens.
 *
 * @since 1.9.0
 */
final class GraphicHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicPurge     $purge     The retention, built when its job runs.
	 * @param Closure(): GraphicLeftovers $leftovers Deletes a graphic's file as its post is deleted, built when one is.
	 */
	public function __construct( private Closure $purge, private Closure $leftovers ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'registerType' ), 10, 0 );
		add_action( GraphicJobs::PURGE, array( $this, 'purge' ), 10, 1 );
		add_action( 'before_delete_post', array( $this, 'deleted' ), 10, 2 );
	}

	/**
	 * Register the post type.
	 *
	 * @since 1.9.0
	 */
	public function registerType(): void {
		// phpcs:ignore WordPress.NamingConventions.ValidPostTypeSlug.NotStringLiteral -- The constant is 'cbuild_graphic'; OptionsTest holds its prefix and its length.
		register_post_type( GraphicKeys::POST_TYPE, PrivatePostType::args( __( 'Shoppers\' graphics', 'creative-skateboard-builder' ), __( 'Shopper\'s graphic', 'creative-skateboard-builder' ), false, array( 'title', 'author' ) ) );
	}

	/**
	 * A post is about to be deleted: where it is a graphic's, by any path, its file goes with it (audit SEC-3, D-2272).
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $id   The post's ID.
	 * @param mixed $post The post.
	 */
	public function deleted( mixed $id, mixed $post = null ): void {
		unset( $id );
		if ( $post instanceof WP_Post && GraphicKeys::POST_TYPE === $post->post_type ) {
			( $this->leftovers )()->forget( $post->post_name );
		}
	}

	/**
	 * Delete the graphics that are due: the day's run with nothing, a run an earlier one queued with where it stopped.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $from Where an earlier run stopped, as the queue gives it back.
	 */
	public function purge( mixed $from = 0 ): void {
		( $this->purge )()->run( Cast::int( $from ) );
	}
}
