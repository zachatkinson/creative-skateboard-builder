<?php
/**
 * What the graphic retention tests share: a graphic's post, an upload of the plain PNG, the day's run at a time, and a
 * record deleted with its file left behind.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Hooks\GraphicHooks;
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
 * For an IntegrationTestCase whose graphics are uploaded, kept and deleted, with `GraphicKit` beside it for the kit
 * `uploadAs()` uploads to: its `graphicKit()` is declared here, so a class without it fails as it loads (D-4020).
 */
trait GraphicRetention {

	/**
	 * A kit that takes an upload, as `GraphicKit` makes it.
	 *
	 * @param bool   $on     Whether the switch is on.
	 * @param string $status Its status.
	 */
	abstract protected static function graphicKit( bool $on = true, string $status = 'publish' ): int;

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

	/**
	 * Run the retention at a moment. How many were deleted.
	 *
	 * @param int $at The moment, as a timestamp.
	 */
	private function purge( int $at ): int {
		return $this->retention( $at )->run( 0 );
	}

	/**
	 * Delete graphics' records with the plugin's hook off, so each file stays behind with no record: an orphan.
	 *
	 * @param Graphic ...$graphics The graphics.
	 */
	private function deleteRecordAlone( Graphic ...$graphics ): void {
		$hooks = $this->service( GraphicHooks::class );
		remove_action( 'before_delete_post', array( $hooks, 'deleted' ), 10 );
		try {
			foreach ( $graphics as $graphic ) {
				wp_delete_post( $this->postOf( $graphic ), true );
			}
		} finally {
			add_action( 'before_delete_post', array( $hooks, 'deleted' ), 10, 2 );
		}
	}
}
