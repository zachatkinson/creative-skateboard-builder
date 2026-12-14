<?php
/**
 * Shoppers' graphics, recorded as private posts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Port\GraphicNotKept;
use CreativeBranding\SkateboardBuilder\Port\GraphicPage;
use CreativeBranding\SkateboardBuilder\Port\GraphicRecordNames;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\UnreadGraphic;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use WP_Post;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each upload is a private post of `cbuild_graphic` (D-2075, D-2101): its token is the post's name, its owner's key the
 * title, a signed-in shopper the author, its upload the post's date and the order that holds it the parent, 0 where none
 * does (D-2220), each a column WordPress indexes or queries without a meta query; its type, pixels, bytes and order are
 * one meta value. The post type is registered with no
 * screen, no REST route and no address (`Hooks\GraphicHooks`), so nothing but the plugin's route shows one.
 *
 * @since 1.9.0
 */
final class PostGraphics implements GraphicStore, GraphicRecordNames {

	/**
	 * The most graphics one owner's list reads.
	 */
	private const int MOST = 100;

	/**
	 * What this request has read of the records: each one's stem, for the folder, and its post, for a delete.
	 *
	 * @var GraphicRecordsRead
	 */
	private GraphicRecordsRead $read;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicRecordsRead|null $read The records this request has read, the container's one, which the folder
	 *                                      reads too (D-2726, D-3020); a store built by hand keeps its own.
	 */
	public function __construct( ?GraphicRecordsRead $read = null ) {
		$this->read = $read ?? new GraphicRecordsRead();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param Graphic $graphic The graphic.
	 * @throws GraphicNotKept Where the post could not be saved.
	 */
	public function add( Graphic $graphic ): void {
		$gmt = Moment::write( $graphic->uploaded );
		// wp_insert_post() expects slashed data and unslashes it. The date is the Clock's, never the database's.
		$id = wp_insert_post(
			wp_slash(
				// The owner's columns by the one rule the handover writes them by too (D-2741).
				GraphicOwnerColumns::of( $graphic->owner ) + array(
					'post_type'     => GraphicKeys::POST_TYPE,
					'post_status'   => 'private',
					'post_name'     => $graphic->token,
					// The order, where one holds it, so the graphics no order holds are counted by an indexed column.
					'post_parent'   => $graphic->order,
					'post_date_gmt' => $gmt,
					'post_date'     => get_date_from_gmt( $gmt ),
				)
			),
			true
		);
		if ( is_wp_error( $id ) || get_post_field( 'post_name', $id ) !== $graphic->token ) {
			throw new GraphicNotKept( 'The graphic was not recorded.' );
		}
		// Added to the post just made, which has no meta yet: `meta_input` updated each key, reading the meta again and
		// looking for the key's row first, three queries a key where adding is one (D-2727). Added slashed, as
		// add_post_meta() unslashes. From 1.10.0 the stem its files are stored under, so the sweep finds its record in
		// one query (D-2706).
		$meta = self::stemMeta( $graphic->token ) + array(
			GraphicKeys::META => array(
				'type'     => $graphic->type->value,
				'width'    => $graphic->width,
				'height'   => $graphic->height,
				'bytes'    => $graphic->bytes,
				'order'    => $graphic->order,
				// From 1.10.0: every order holding it, and when the last let it go (D-2507).
				'orders'   => $graphic->orders,
				'released' => null === $graphic->released ? '' : Moment::write( $graphic->released ),
			),
		);
		foreach ( $meta as $key => $value ) {
			add_post_meta( $id, $key, wp_slash( $value ) );
		}
		// wp_insert_post() keeps the post where its meta failed: a record that can't be read is none (UPD-3, D-2273).
		if ( null === $this->graphic( get_post( $id ) ) ) {
			wp_delete_post( $id, true );
			throw new GraphicNotKept( 'The graphic\'s details were not recorded.' );
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $token Its token.
	 */
	public function find( string $token ): ?Graphic {
		if ( ! GraphicToken::is( $token ) ) {
			return null;
		}
		return $this->query( array( 'name' => $token ) )[0] ?? null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $owner The owner's key.
	 * @return list<Graphic>
	 */
	public function ofOwner( string $owner ): array {
		$user = GraphicOwner::kept( $owner )->userId();
		return $this->query(
			array(
				// The title is not indexed: a signed-in owner's are found by the author, which is (audit #15, D-2233); a
				// visitor's by the title among the graphics alone, which the type and status's index narrows to.
				'title'          => $owner,
				'author'         => $user > 0 ? $user : '',
				// More than one shopper keeps at its most (`UploadLimits::COUNT_MAX`), with room for those orders hold.
				'posts_per_page' => self::MOST,
			)
		);
	}

	/**
	 * {@inheritDoc} Counted by the posts' parent column, which WordPress indexes, in one query that reads no post.
	 *
	 * @since 1.9.0
	 */
	public function unordered(): int {
		$found = new WP_Query(
			array(
				'post_type'              => GraphicKeys::POST_TYPE,
				'post_status'            => 'private',
				'post_parent'            => 0,
				'fields'                 => 'ids',
				'posts_per_page'         => 1,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		return $found->found_posts;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $from How many to pass over.
	 * @param int $size How many at most.
	 */
	public function page( int $from, int $size ): GraphicPage {
		$graphics   = array();
		$unreadable = array();
		$posts      = $this->posts(
			array(
				'offset'         => $from,
				'posts_per_page' => $size,
			)
		);
		foreach ( $posts as $post ) {
			$graphic = $this->graphic( $post );
			if ( null === $graphic ) {
				$unreadable[] = new UnreadGraphic( $post->ID, Moment::read( $post->post_date_gmt ), $post->post_parent );
				continue;
			}
			$graphics[] = $graphic;
		}
		return new GraphicPage( $graphics, $unreadable );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $id The record's ID.
	 */
	public function discard( int $id ): void {
		if ( GraphicKeys::POST_TYPE === get_post_type( $id ) ) {
			wp_delete_post( $id, true );
		}
	}

	/**
	 * {@inheritDoc} One query, which reads the names alone.
	 *
	 * @since 1.9.0
	 *
	 * @param list<string> $tokens The tokens.
	 * @return list<string>
	 */
	public function recorded( array $tokens ): array {
		$tokens = array_values( array_filter( $tokens, array( GraphicToken::class, 'is' ) ) );
		if ( array() === $tokens ) {
			return array();
		}
		$posts = $this->posts(
			array(
				'post_name__in'          => $tokens,
				'posts_per_page'         => count( $tokens ),
				'update_post_meta_cache' => false,
			)
		);
		$found = array();
		foreach ( $posts as $post ) {
			$found[] = $post->post_name;
		}
		return $found;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $token Its token.
	 */
	public function remove( string $token ): void {
		if ( ! GraphicToken::is( $token ) ) {
			return;
		}
		// The post this request read the record from, where it is still that record, as the day's purge has read each
		// graphic it deletes: a lookup of its own cost a query a graphic (D-2727). A token names one record at most, as
		// add() refuses a post WordPress renamed.
		$read = $this->read->postOf( $token );
		if ( null !== $read ) {
			wp_delete_post( $read, true );
			return;
		}
		foreach ( $this->posts( array( 'name' => $token ) ) as $post ) {
			wp_delete_post( $post->ID, true );
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $stem  The stem its files are stored under.
	 */
	public function keep( string $token, string $stem ): bool {
		$kept = false;
		foreach ( GraphicPosts::found( array( 'name' => $token ) ) as $post ) {
			// A record that keeps it already is not written again: a new graphic's, nearly always (D-2719).
			if ( get_post_meta( $post->ID, GraphicNameKey::STEM, true ) === $stem ) {
				$kept = true;
				continue;
			}
			// As add() writes it: through the post's own meta input, which expects slashed data. Read back, as a filter or
			// a failed write leaves the post saved and the meta not (D-2714).
			wp_update_post(
				wp_slash(
					array(
						'ID'         => $post->ID,
						'meta_input' => array( GraphicNameKey::STEM => $stem ),
					)
				)
			);
			$kept = get_post_meta( $post->ID, GraphicNameKey::STEM, true ) === $stem;
			$this->read->remember( $token, get_post_meta( $post->ID, GraphicNameKey::STEM, true ) );
		}
		return $kept;
	}


	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param list<string> $stems The stems.
	 * @return list<string>
	 */
	public function stemmed( array $stems ): array {
		$found = array();
		foreach ( GraphicPosts::stemmed( $stems ) as $post ) {
			$stem = get_post_meta( $post->ID, GraphicNameKey::STEM, true );
			if ( is_string( $stem ) && in_array( $stem, $stems, true ) ) {
				$found[] = $stem;
			}
		}
		return array_values( array_unique( $found ) );
	}

	/**
	 * The graphics a query finds, the oldest first.
	 *
	 * @param array<string, mixed> $query What to find.
	 * @return list<Graphic>
	 */
	private function query( array $query ): array {
		$graphics = array();
		foreach ( $this->posts( $query ) as $post ) {
			$graphic = $this->graphic( $post );
			if ( null !== $graphic ) {
				$graphics[] = $graphic;
			}
		}
		return $graphics;
	}

	/**
	 * The posts a query finds, with their meta in one more query.
	 *
	 * @param array<string, mixed> $query What to find.
	 * @return list<WP_Post>
	 */
	private function posts( array $query ): array {
		return GraphicPosts::found( $query );
	}

	/**
	 * A post as a graphic, or null where it is not one.
	 *
	 * @param WP_Post|null $post The post.
	 */
	private function graphic( ?WP_Post $post ): ?Graphic {
		if ( null === $post ) {
			return null;
		}
		$meta = Cast::map( get_post_meta( $post->ID, GraphicKeys::META, true ) );
		// Its stem, from the same primed cache, so its files are looked up without a query of their own (D-2726).
		$this->read->remember( $post->post_name, get_post_meta( $post->ID, GraphicNameKey::STEM, true ) );
		$this->read->read( $post );
		$type     = GraphicType::tryFrom( Cast::str( $meta['type'] ?? null ) );
		$uploaded = Moment::read( $post->post_date_gmt );
		if ( null === $type || null === $uploaded || ! GraphicToken::is( $post->post_name ) ) {
			return null;
		}
		// From 1.10.0 the orders holding it and when they let it go, written by `PostGraphicHolds` (D-2507); a graphic kept
		// before has its one order alone.
		$orders = array_values( array_filter( Cast::ints( $meta['orders'] ?? null ), static fn( int $order ): bool => $order > 0 ) );
		return new Graphic( $post->post_name, $post->post_title, $type, Cast::int( $meta['width'] ?? null ), Cast::int( $meta['height'] ?? null ), Cast::int( $meta['bytes'] ?? null ), $uploaded, Cast::int( $meta['order'] ?? null ), $orders, Moment::read( $meta['released'] ?? null ) );
	}

	/**
	 * The stem a graphic's files are stored under, as its record keeps it, the key made where it is missing (D-2704,
	 * D-2706); nothing where the table takes no key.
	 *
	 * @param string $token The graphic's token.
	 * @return array<string, string>
	 */
	private static function stemMeta( string $token ): array {
		$key = GraphicNameKey::made();
		return null === $key ? array() : array( GraphicNameKey::STEM => GraphicStem::of( $token, $key ) );
	}
}
