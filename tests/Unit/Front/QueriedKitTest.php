<?php
/**
 * The queried post's kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\QueriedKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeBuilderPosts;
use PHPUnit\Framework\TestCase;
use WP_Post;

/**
 * The 1.13.0 whole read's F6-2: the SEO, share and title hooks ask QueriedKit for the queried post and its kit.
 */
final class QueriedKitTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_queried'] );
		parent::tearDown();
	}

	public function test_a_kits_own_page_gives_the_post_and_the_kit(): void {
		$post                          = new WP_Post( 12, 'product' );
		$GLOBALS['cbuild_test_queried'] = $post;
		self::assertSame(
			array(
				'post' => $post,
				'kit'  => 12,
			),
			QueriedKit::of( new BuilderPlace( new FakeBuilderPosts( kits: array( 12 ) ) ) )
		);
	}

	public function test_no_post_or_a_post_with_no_kit_gives_none(): void {
		$place = new BuilderPlace( new FakeBuilderPosts( kits: array( 12 ) ) );
		self::assertNull( QueriedKit::of( $place ), 'nothing queried' );
		$GLOBALS['cbuild_test_queried'] = (object) array(
			'ID'        => 12,
			'post_type' => 'product',
		);
		self::assertNull( QueriedKit::of( $place ), 'not a post, though it has a kit\'s fields' );
		$GLOBALS['cbuild_test_queried'] = new WP_Post( 13, 'product' );
		self::assertNull( QueriedKit::of( $place ), 'a product that is no kit' );
	}
}
