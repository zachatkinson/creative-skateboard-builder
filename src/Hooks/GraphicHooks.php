<?php
/**
 * Shoppers' graphics' post type and their retention's job.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\SameOrigin;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Service\SignInGraphics;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\HookGuards;
use CreativeBranding\SkateboardBuilder\Support\PrivatePostType;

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
		if ( null !== $this->signIn ) {
			// wp-includes/user.php:138 (WordPress 7.2): the request that signs in, before WooCommerce moves the session
			// on the next. One another site sent carries nothing (the release audit's SEC-2, D-2831).
			add_action( 'wp_login', array( $this, 'signedIn' ), 10, 0 );
			// includes/class-wc-session-handler.php:254 (WooCommerce 11.3.1, since 8.8.0): a guest's session moved to the
			// account they signed in to, on the first request that finds them signed in (#296, D-2739).
			add_action( 'woocommerce_guest_session_to_user_id', array( $this, 'carried' ), 10, 2 );
		}
	}

	/**
	 * A visitor signed in: their graphics go with them, unless the request came from another site. A named callback,
	 * not a closure (the 1.11.0 audit's NF-6, D-3645).
	 *
	 * @since 1.11.0
	 */
	public function signedIn(): void {
		if ( null !== $this->signIn ) {
			( $this->signIn )()->signedIn( SameOrigin::is() );
		}
	}

	/**
	 * A guest's session moved to the account they signed in to.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $guest The guest's session key, not read.
	 * @param mixed $user  The account's ID.
	 */
	public function carried( mixed $guest, mixed $user = '' ): void {
		unset( $guest );
		if ( null !== $this->signIn ) {
			( $this->signIn )()->carry( Cast::int( $user ) );
		}
	}

	/**
	 * From 1.10.0, what carries a visitor's graphics into the account they sign in to, built when one does; none in a
	 * copy an earlier release's container built (#296).
	 *
	 * @var (Closure(): SignInGraphics)|null
	 */
	private ?Closure $signIn = null;

	/**
	 * The same, carrying a visitor's graphics into the account they sign in to (#296, D-2739). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): SignInGraphics $sign_in What carries them, built when one signs in.
	 */
	public function withSignIn( Closure $sign_in ): self {
		$copy         = clone $this;
		$copy->signIn = $sign_in;
		return $copy;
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
		if ( HookGuards::of( $post, GraphicKeys::POST_TYPE ) ) {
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
