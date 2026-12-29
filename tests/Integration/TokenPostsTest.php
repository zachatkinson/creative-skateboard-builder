<?php
/**
 * A graphic's posts, by its token.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\GraphicPosts;
use CreativeBranding\SkateboardBuilder\Adapter\TokenPosts;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.14.0 whole read's SRV-43: `PostGraphics::keep()` found its posts by the token with no check that it is one.
 * WordPress drops an empty `name` from the query, so a token of nothing found every graphic's post.
 */
final class TokenPostsTest extends IntegrationTestCase {

	public function test_a_token_that_is_none_finds_no_post(): void {
		$token = str_repeat( 'a', 32 );
		$id    = self::factory()->post->create(
			array(
				'post_type'   => GraphicKeys::POST_TYPE,
				'post_status' => 'private',
				'post_name'   => $token,
			)
		);
		self::assertNotSame( array(), GraphicPosts::found( array( 'name' => '' ) ), 'WordPress drops the empty name: the risk' );
		self::assertSame( array(), TokenPosts::of( '' ) );
		self::assertSame( array(), TokenPosts::of( 'not a token' ) );
		self::assertSame( array( $id ), array_map( static fn( \WP_Post $post ): int => $post->ID, TokenPosts::of( $token ) ) );
	}
}
