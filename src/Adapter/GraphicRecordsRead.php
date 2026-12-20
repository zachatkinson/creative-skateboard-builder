<?php
/**
 * What this request has read of the shoppers' graphics' records.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The stem and the post of each record the request has read, written or knows to be new, by token (D-2726, D-2727). One
 * object of the container's, given to the store (`PostGraphics`), which fills it, and to the folder (`GraphicFolder`),
 * which looks a graphic's files up by it: until 1.10.0's release audit the two shared it as static properties of
 * `GraphicPosts` (COH-P P-11, D-3020). A folder or a store built by hand keeps one of its own, and asks the database
 * what the other has read.
 *
 * @since 1.10.0
 */
final class GraphicRecordsRead {

	/**
	 * The stems of the records this request has read, written or knows to be new, by token, or null where one keeps
	 * none: a graphic's files are looked up under its record's stem for each name, so a record read already is not
	 * asked again, and a new upload's files ask nothing (D-2726). Safe to keep for the request: a stem names only its
	 * own token's files, and every write of one passes through `remember()`.
	 *
	 * @var array<string, string|null>
	 */
	private array $stems = array();

	/**
	 * The posts of the records this request has read, by token, so deleting one doesn't look it up again (D-2727).
	 *
	 * @var array<string, int>
	 */
	private array $ids = array();

	/**
	 * Remember a record's stem, as read with it, written to it, or none for a token no record has yet (D-2726).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param mixed  $stem  The stem, as its meta holds it, or null.
	 */
	public function remember( string $token, mixed $stem ): void {
		$this->stems[ $token ] = is_string( $stem ) && GraphicToken::is( $stem ) ? $stem : null;
	}

	/**
	 * Remember the post a record was read from (D-2727).
	 *
	 * @since 1.10.0
	 *
	 * @param WP_Post $post The record's post.
	 */
	public function read( WP_Post $post ): void {
		$this->ids[ $post->post_name ] = $post->ID;
	}

	/**
	 * The post of a graphic's record this request read, while it is still that record: the plugin's type, named by the
	 * token. Null where it read none, or the post has gone or changed, so the caller looks it up (D-2727).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function postOf( string $token ): ?int {
		$post = isset( $this->ids[ $token ] ) ? get_post( $this->ids[ $token ] ) : null;
		return $post instanceof WP_Post && GraphicKeys::POST_TYPE === $post->post_type && $post->post_name === $token ? $post->ID : null;
	}

	/**
	 * The stem a graphic's record keeps, or null where it keeps none (1.9.0's, D-2706) or there is no record. A graphic's
	 * files are read and deleted by it first, so a changed key neither hides nor strands them (the lane audit of A4's
	 * fixes, should-fixes 2 and 3, D-2715). Asked of the database once a request, where no read or write said it.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function stemOf( string $token ): ?string {
		if ( ! array_key_exists( $token, $this->stems ) ) {
			$posts = GraphicPosts::found(
				array(
					'name'                   => $token,
					'update_post_meta_cache' => true,
				)
			);
			$this->remember( $token, array() === $posts ? null : get_post_meta( $posts[0]->ID, GraphicNameKey::STEM, true ) );
		}
		return $this->stems[ $token ] ?? null;
	}
}
