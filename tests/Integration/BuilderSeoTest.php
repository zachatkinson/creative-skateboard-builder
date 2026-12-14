<?php
/**
 * The builder's pages and search engines.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\SeoHooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * Spec, SEO and sharing: the clean builder page is indexable with its own canonical; a page carrying a build in its
 * address gets `noindex, follow` and a canonical to the clean page, so search engines index one page however many
 * builds are shared. Without an SEO plugin, WordPress prints both; `BuilderYoastTest` runs the same with Yoast SEO.
 */
final class BuilderSeoTest extends IntegrationTestCase {

	/**
	 * A page holding the Builder block.
	 *
	 * @var int
	 */
	private int $page;

	/**
	 * The kit.
	 *
	 * @var int
	 */
	private int $kit;

	public function set_up(): void {
		parent::set_up();
		$this->kit  = KitFactory::kit( 'Complete' )->get_id();
		$this->page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /-->',
			)
		);
		( new SeoHooks( $this->service( BuilderPlace::class ) ) )->register();
	}

	public function tear_down(): void {
		unset( $_GET[ BuildLink::PARAM ] );
		update_option( 'blog_public', '1' );
		remove_all_filters( 'wp_robots' );
		remove_all_filters( 'get_canonical_url' );
		add_filter( 'wp_robots', 'wp_robots_max_image_preview_large' );
		parent::tear_down();
	}

	/**
	 * Visits a page, with a build in its address or none.
	 *
	 * @param int                       $post  The page.
	 * @param array<string, string>|null $build The build, under `cbuild`.
	 */
	private function visit( int $post, ?array $build = null ): void {
		$url = (string) get_permalink( $post );
		$this->go_to( null === $build ? $url : add_query_arg( array( BuildLink::PARAM => $build ), $url ) );
		unset( $_GET[ BuildLink::PARAM ] );
		if ( null !== $build ) {
			$_GET[ BuildLink::PARAM ] = $build;
		}
	}

	/**
	 * What WordPress prints for robots.
	 */
	private static function robots(): string {
		ob_start();
		wp_robots();
		return (string) ob_get_clean();
	}

	/**
	 * What WordPress prints for the canonical.
	 */
	private static function canonical(): string {
		ob_start();
		rel_canonical();
		return (string) ob_get_clean();
	}

	public function test_the_clean_builder_page_is_indexable_with_its_own_canonical(): void {
		$this->visit( $this->page );
		self::assertStringNotContainsString( 'noindex', self::robots() );
		self::assertSame( '<link rel="canonical" href="' . get_permalink( $this->page ) . '" />' . "\n", self::canonical() );
	}

	public function test_a_build_in_the_address_is_noindex_follow_with_the_clean_page_as_canonical(): void {
		$this->visit(
			$this->page,
			array(
				'deck' => '12',
				'step' => 'trucks',
			)
		);
		self::assertStringContainsString( 'noindex, follow', self::robots() );
		self::assertSame( '<link rel="canonical" href="' . get_permalink( $this->page ) . '" />' . "\n", self::canonical() );
	}

	/**
	 * #88: a build link is `noindex`, and `follow` only where nothing said `nofollow`: a site that discourages search
	 * engines, or another plugin, keeps its `nofollow`.
	 */
	public function test_a_build_link_keeps_a_nofollow_the_site_or_another_plugin_set(): void {
		update_option( 'blog_public', '0' );
		add_filter( 'wp_robots', 'wp_robots_noindex' );
		$this->visit( $this->page, array( 'deck' => '12' ) );
		$robots = self::robots();
		self::assertStringContainsString( 'noindex, nofollow', $robots, 'a site that discourages search engines' );
		self::assertDoesNotMatchRegularExpression( '/(?<!no)follow/', $robots );

		update_option( 'blog_public', '1' );
		add_filter(
			'wp_robots',
			static function ( array $robots ): array {
				return array( 'nofollow' => true ) + $robots;
			}
		);
		$robots = self::robots();
		self::assertMatchesRegularExpression( '/\bnoindex\b/', $robots );
		self::assertMatchesRegularExpression( '/\bnofollow\b/', $robots, 'another plugin\'s nofollow' );
		self::assertDoesNotMatchRegularExpression( '/(?<!no)follow/', $robots );
	}

	public function test_a_build_link_that_reads_as_nothing_is_still_a_state_of_the_builder(): void {
		$this->visit( $this->page, array( 'deck' => 'x' ) );
		self::assertStringContainsString( 'noindex, follow', self::robots(), 'Whatever it holds, the address is not the clean page.' );
	}

	public function test_a_kits_own_page_with_a_build_is_noindex_too(): void {
		$this->visit( $this->kit, array( 'deck' => '12' ) );
		self::assertStringContainsString( 'noindex, follow', self::robots() );
	}

	// Audit 16, milestone 6: has_block() does not look inside a synced pattern, so a builder put there was indexed in
	// every state.
	public function test_a_builder_inside_a_synced_pattern_is_a_state_too(): void {
		$pattern = self::factory()->post->create(
			array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /--></div><!-- /wp:group -->',
			)
		);
		$page    = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:block {"ref":' . $pattern . '} /-->',
			)
		);
		$this->visit( $page, array( 'deck' => '12' ) );
		self::assertStringContainsString( 'noindex, follow', self::robots() );
		self::assertSame( '<link rel="canonical" href="' . get_permalink( $page ) . '" />' . "\n", self::canonical() );
	}

	public function test_a_page_without_a_builder_is_left_alone_whatever_its_address(): void {
		$plain = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
		$this->visit( $plain, array( 'deck' => '12' ) );
		$robots = self::robots();
		self::assertStringNotContainsString( 'noindex', $robots );
		// What WordPress says of any public page is still said: with nothing printed, the line above passed too (ALL-L-7).
		self::assertStringContainsString( 'max-image-preview:large', $robots );
		self::assertSame( '<link rel="canonical" href="' . get_permalink( $plain ) . '" />' . "
", self::canonical() );
	}

	public function test_the_hooks_say_the_same_to_another_seo_plugins_canonical_through_wordpress(): void {
		$this->visit( $this->page, array( 'deck' => '12' ) );
		$dirty = add_query_arg( array( BuildLink::PARAM => array( 'deck' => '12' ) ), (string) get_permalink( $this->page ) );
		self::assertSame( get_permalink( $this->page ), apply_filters( 'get_canonical_url', $dirty, get_post( $this->page ) ), 'A canonical another filter wrote with the build in it is made clean.' );
	}

	/**
	 * The page's address with a build in it, as an SEO plugin's canonical could hold it.
	 */
	private function dirty(): string {
		return add_query_arg( array( BuildLink::PARAM => array( 'deck' => '12' ) ), (string) get_permalink( $this->page ) );
	}

	// S10-2: Rank Math 1.0.283 takes every `wp_robots` filter away (includes/frontend/class-head.php:83) and prints its
	// own robots from `rank_math/frontend/robots` (includes/frontend/paper/class-paper.php:228), Yoast's shape, and
	// its canonical from `rank_math/frontend/canonical` (:403). Not installed here: its filters are applied by name.
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The SEO plugins' own.
	public function test_rank_maths_robots_and_canonical_say_noindex_follow_and_the_clean_page(): void {
		$this->visit( $this->page );
		self::assertSame( array( 'index' => 'index', 'follow' => 'follow' ), apply_filters( 'rank_math/frontend/robots', array( 'index' => 'index', 'follow' => 'follow' ) ), 'the clean page is left alone' );

		$this->visit( $this->page, array( 'deck' => '12' ) );
		self::assertSame( array( 'index' => 'noindex', 'follow' => 'follow' ), apply_filters( 'rank_math/frontend/robots', array( 'index' => 'index', 'follow' => 'follow' ) ) );
		self::assertSame( array( 'index' => 'noindex', 'follow' => 'nofollow' ), apply_filters( 'rank_math/frontend/robots', array( 'index' => 'index', 'follow' => 'nofollow' ) ), 'a nofollow from elsewhere stays (#88)' );
		self::assertSame( get_permalink( $this->page ), apply_filters( 'rank_math/frontend/canonical', $this->dirty() ) );
	}

	// S10-2: SEOPress 10.4 keeps `wp_robots` but prints a robots tag of its own (inc/functions/options-titles-metas.php:
	// 1088-1109), with `noindex` where `seopress_titles_noindex_bypass` (:863) answers anything, and `follow` beside it
	// where nothing said nofollow (:1078-1081). It prints no canonical on such a page unless the shop opts in
	// (:1179); then its canonical is a whole tag, through `seopress_titles_canonical` (:1189, :1203, :1216, :1282).
	public function test_seopresss_robots_and_canonical_say_noindex_and_the_clean_page(): void {
		$this->visit( $this->page );
		self::assertSame( '', apply_filters( 'seopress_titles_noindex_bypass', '' ), 'the clean page is left alone' );

		$this->visit( $this->page, array( 'deck' => '12' ) );
		self::assertSame( 'yes', apply_filters( 'seopress_titles_noindex_bypass', '' ), 'as a post the shop marked noindex says it (:811-815), so no canonical unless the shop asks (:1179)' );
		self::assertSame( '1', apply_filters( 'seopress_titles_noindex_bypass', '1' ), 'the shop\'s own noindex stays as it said it' );
		$tag = '<link rel="canonical" href="' . htmlspecialchars( urldecode( $this->dirty() ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) . '">';
		self::assertSame( '<link rel="canonical" href="' . htmlspecialchars( (string) get_permalink( $this->page ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) . '">', apply_filters( 'seopress_titles_canonical', $tag ) );
	}

	// S10-2: All in One SEO 5.0.6.1 takes every `wp_robots` filter away (app/Common/Meta/Robots.php:82) and prints its
	// own from `aioseo_robots_meta` (:219), each directive keyed by itself and '' where it is off; its canonical goes
	// through `aioseo_canonical_url` (app/Common/Traits/Helpers/WpUri.php:104, :127, :172).
	public function test_all_in_one_seos_robots_and_canonical_say_noindex_and_the_clean_page(): void {
		$off = array(
			'noindex'  => '',
			'nofollow' => '',
		);
		$this->visit( $this->page );
		self::assertSame( $off, apply_filters( 'aioseo_robots_meta', $off ), 'the clean page is left alone' );

		$this->visit( $this->page, array( 'deck' => '12' ) );
		self::assertSame( array( 'noindex' => 'noindex' ) + $off, apply_filters( 'aioseo_robots_meta', $off ) );
		self::assertSame(
			array(
				'nofollow' => 'nofollow',
				'noindex'  => 'noindex',
			),
			apply_filters( 'aioseo_robots_meta', array( 'nofollow' => 'nofollow' ) + $off ),
			'a nofollow from elsewhere stays (#88)'
		);
		self::assertSame( get_permalink( $this->page ), apply_filters( 'aioseo_canonical_url', $this->dirty() ) );
	}
	// phpcs:enable
}
