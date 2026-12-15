<?php
/**
 * What the graphic retention tests share: a graphic's post, an upload of the plain PNG, and the day's run at a time.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;

/**
 * For an IntegrationTestCase whose graphics are uploaded, kept and deleted; `uploadAs()` needs `GraphicKit` beside it.
 */
trait GraphicRetention {

	/**
	 * The post a graphic is recorded as, by its token.
	 *
	 * @param string $token The graphic's token.
	 */
	private function postOfToken( string $token ): int {
		$posts = get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'private', 'name' => $token, 'fields' => 'ids' ) );
		self::assertCount( 1, $posts );
		return (int) $posts[0];
	}

	/**
	 * The post a graphic is recorded as.
	 *
	 * @param Graphic $graphic The graphic.
	 */
	private function postOf( Graphic $graphic ): int {
		return $this->postOfToken( $graphic->token );
	}

	/**
	 * Upload the plain PNG to the graphic kit as a signed-in user, signed out again after.
	 *
	 * @param int $user The user.
	 */
	private function uploadAs( int $user ): Graphic {
		wp_set_current_user( $user );
		$copy = (string) wp_tempnam( 'plain.png' );
		copy( __DIR__ . '/../Fixtures/graphics/plain.png', $copy );
		try {
			return $this->service( GraphicUploads::class )->upload( $copy, (int) filesize( $copy ), self::graphicKit(), 'cb007109' );
		} finally {
			wp_delete_file( $copy );
			wp_set_current_user( 0 );
		}
	}

	/**
	 * The retention as the plugin builds it, its clock at a moment.
	 *
	 * @param int $at The moment, as a timestamp.
	 */
	private function retention( int $at ): GraphicPurge {
		return new GraphicPurge(
			$this->service( GraphicStore::class ),
			$this->service( GraphicOrders::class ),
			$this->service( GraphicTerms::class ),
			$this->service( GraphicRemoval::class ),
			new FakeClock( $at ),
			$this->service( Queue::class ),
			$this->service( GraphicLeftovers::class ),
			$this->service( Logger::class )
		);
	}
}
