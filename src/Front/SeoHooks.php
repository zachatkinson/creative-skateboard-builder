<?php
/**
 * The builder's pages and search engines.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Hookable;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Spec, SEO and sharing: builder state is reached by forms, so crawlers that do not send forms never enter it; a page
 * that carries a build in its address all the same, a shared link among them, gets `noindex, follow` and a canonical
 * to the clean page, so search engines index one page however many builds are shared.
 *
 * - **Which pages.** A singular page that holds a builder: a kit's own page, or a post with the Builder block in its
 *   content. A page with no builder is left alone whatever its address says.
 * - **Which addresses.** Any with a `cbuild` query, whatever it holds: an address that reads as no build is still not
 *   the clean page.
 * - **WordPress and Yoast SEO both.** WordPress prints robots from `wp_robots` and the canonical from
 *   `get_canonical_url`, whose permalink has no query already. Yoast merges its robots into `wp_robots`, keeping a
 *   `noindex`; where `wp_robots` is not in the head it prints its own, so the same is said through
 *   `wpseo_robots_array`. Its canonical is the post's permalink, with no query, and needs nothing.
 * - **Rank Math, SEOPress and All in One SEO** (from 1.7.0, D-1135). Rank Math and All in One SEO take every `wp_robots`
 *   filter away and print their own robots, and SEOPress prints its own beside WordPress's, so each is told through
 *   its own filters, robots and canonical both.
 *
 * @since 0.6.0
 */
final class SeoHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 0.6.0
	 *
	 * @param BuilderPlace $place Which kit a page shows.
	 */
	public function __construct( private BuilderPlace $place ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 0.6.0
	 */
	public function register(): void {
		add_filter( 'wp_robots', array( $this, 'robots' ), 20, 1 );
		add_filter( 'get_canonical_url', array( $this, 'canonical' ), 20, 1 );
		add_filter( 'wpseo_robots_array', array( $this, 'yoastRobots' ), 20, 1 );
		// Rank Math 1.0.283: includes/frontend/paper/class-paper.php:228 and :403, in Yoast's shape (D-1135).
		add_filter( 'rank_math/frontend/robots', array( $this, 'yoastRobots' ), 20, 1 );
		add_filter( 'rank_math/frontend/canonical', array( $this, 'canonical' ), 20, 1 );
		// SEOPress 10.4: inc/functions/options-titles-metas.php:863 and the canonical tag's filter (:1189 and on).
		add_filter( 'seopress_titles_noindex_bypass', array( $this, 'seopressNoindex' ), 20, 1 );
		add_filter( 'seopress_titles_canonical', array( $this, 'seopressCanonical' ), 20, 1 );
		// All in One SEO 5.0.6.1: app/Common/Meta/Robots.php:219, app/Common/Traits/Helpers/WpUri.php:104, :127, :172.
		add_filter( 'aioseo_robots_meta', array( $this, 'aioseoRobots' ), 20, 1 );
		add_filter( 'aioseo_canonical_url', array( $this, 'canonical' ), 20, 1 );
	}

	/**
	 * WordPress's robots for a page with a build in its address: `noindex`, and `follow` unless something said `nofollow` (#88).
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $robots The directives, as `wp_robots` holds them.
	 * @return mixed The directives.
	 */
	public function robots( mixed $robots ): mixed {
		if ( ! is_array( $robots ) || ! $this->isState() ) {
			return $robots;
		}
		unset( $robots['index'] );
		$robots['noindex'] = true;
		// Follow, but where the site or another source said nofollow: a site that discourages search engines keeps it (#88).
		if ( true !== ( $robots['nofollow'] ?? null ) ) {
			$robots['follow'] = true;
		}
		return $robots;
	}

	/**
	 * Yoast SEO's robots for a page with a build in its address: `noindex`, and `follow` unless something said `nofollow` (#88).
	 * From 1.7.0 Rank Math's too, which holds them in the same shape (D-1135).
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $robots The directives, as Yoast and Rank Math hold them: `index` => `noindex`, and so on.
	 * @return mixed The directives.
	 */
	public function yoastRobots( mixed $robots ): mixed {
		if ( ! is_array( $robots ) || ! $this->isState() ) {
			return $robots;
		}
		$robots['index'] = 'noindex';
		// As for WordPress's robots: a nofollow from elsewhere stays (#88).
		if ( 'nofollow' !== ( $robots['follow'] ?? null ) ) {
			$robots['follow'] = 'follow';
		}
		return $robots;
	}

	/**
	 * SEOPress's noindex for a page with a build in its address: `yes`, as a post the shop marked noindex says it, so
	 * SEOPress prints `noindex` and, where nothing said nofollow, `follow`, and no canonical unless the shop asks for one
	 * (D-1135). A noindex the shop set stays as it said it.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $noindex SEOPress's noindex: empty where the page is indexed.
	 * @return mixed The noindex.
	 */
	public function seopressNoindex( mixed $noindex ): mixed {
		return in_array( $noindex, array( null, false, '' ), true ) && $this->isState() ? 'yes' : $noindex;
	}

	/**
	 * SEOPress's canonical tag for a page with a build in its address: its link to the page without the build.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $tag The whole `<link rel="canonical">` tag, its address escaped as SEOPress escapes it.
	 * @return mixed The tag.
	 */
	public function seopressCanonical( mixed $tag ): mixed {
		if ( ! is_string( $tag ) || ! $this->isState() ) {
			return $tag;
		}
		$flags = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401;
		return preg_replace_callback(
			'/\bhref="([^"]*)"/',
			static fn( array $found ): string => 'href="' . htmlspecialchars( remove_query_arg( BuildLink::PARAM, html_entity_decode( $found[1], $flags ) ), $flags ) . '"',
			$tag
		) ?? $tag;
	}

	/**
	 * All in One SEO's robots for a page with a build in its address: `noindex`. It says `follow` by leaving `nofollow`
	 * off, so a `nofollow` from elsewhere stays (#88, D-1135).
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $robots The directives, each keyed by itself, and '' where it is off.
	 * @return mixed The directives.
	 */
	public function aioseoRobots( mixed $robots ): mixed {
		if ( ! is_array( $robots ) || ! $this->isState() ) {
			return $robots;
		}
		$robots['noindex'] = 'noindex';
		return $robots;
	}

	/**
	 * The canonical of a page with a build in its address: the page without it. From 1.7.0 Rank Math's and All in One
	 * SEO's too (D-1135).
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $url The canonical, as WordPress or another filter has it.
	 * @return mixed The canonical.
	 */
	public function canonical( mixed $url ): mixed {
		return is_string( $url ) && '' !== $url && $this->isState() ? remove_query_arg( BuildLink::PARAM, $url ) : $url;
	}

	/**
	 * Whether this request is a page holding a builder, with a build in its address.
	 */
	private function isState(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- whether a query is there; nothing is read from it.
		if ( ! isset( $_GET[ BuildLink::PARAM ] ) || ! is_singular() ) {
			return false;
		}
		$post = get_queried_object();
		return $post instanceof WP_Post && $this->place->kit( $post->ID, $post->post_type ) > 0;
	}
}
