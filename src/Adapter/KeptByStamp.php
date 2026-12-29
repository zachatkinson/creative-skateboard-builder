<?php
/**
 * What is kept of a part against its stamp.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KeepRules;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a part's card or look for each price context while its stamp holds, and forgets both (D-1119): in the object cache for an hour
 * at most (docs/STANDARDS.md, Object cache), then beside the part's facts in the parts table, where a site with no
 * persistent object cache keeps them between requests (D-289), and read afresh from the shop when neither holds it.
 *
 * Both caches are keyed the same way: by part, then by price context. A part's object cache entry holds its stamp and
 * a value for each of the last few contexts it was asked in, the newest first.
 *
 * @since 1.7.0
 */
final class KeptByStamp {

	/**
	 * How many price contexts one entry holds; the oldest goes first.
	 */
	public const int CONTEXTS = 4;

	/**
	 * The most variations forgotten with their parents in one go. Past it, a variation's card is read again when its
	 * hour ends.
	 */
	private const int MOST_VARIATIONS = 1000;

	/**
	 * What is kept of a part.
	 */
	private const array KINDS = array( KeptKind::CARD, KeptKind::LOOK );

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartFacts $facts The parts table, where each value is kept beside its part's facts.
	 */
	public function __construct( private PartFacts $facts ) {}

	/**
	 * Each part's value in this context, by ID: kept where its stamp holds, else read afresh and kept. StampedKeep
	 * decides, over WordPress's object cache (TEST-1, D-2141).
	 *
	 * @since 1.7.0
	 *
	 * @template T
	 * @param 'card'|'look'                                $kind    What is kept.
	 * @param string                                       $context The price context.
	 * @param array<int, string>                           $stamps  The parts' stamps (`PartPosts::stamp()`), by ID.
	 * @param Closure(mixed): (T|null)                     $read    A kept value, or null when it is none.
	 * @param Closure(list<int>): array<int, array<mixed>> $fresh   The parts' values read from the shop, by ID.
	 * @return array<int, T>
	 */
	public function of( string $kind, string $context, array $stamps, Closure $read, Closure $fresh ): array {
		// The parts' entries read in one call and kept in one, as KeptLayers reads them (D-3785): with a persistent
		// object cache a call is a round trip, and a step's cards were one a part each way (ROT-S-10).
		$entries = array() === $stamps ? array() : wp_cache_get_multiple( array_map( static fn( int $id ): string => self::key( $kind, $id ), array_keys( $stamps ) ), Options::CACHE_GROUP );
		$held    = array();
		$found   = ( new StampedKeep(
			$this->facts,
			static fn( string $key ): mixed => $entries[ $key ] ?? false,
			static function ( string $key, array $entry ) use ( &$held ): void {
				$held[ $key ] = $entry;
			}
		) )->of( $kind, $context, $stamps, $read, $fresh );
		if ( array() !== $held ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.LowExpiryCacheTime.CacheTimeUndetermined -- KeepRules::FOR, an hour, as the parts table believes an entry (D-289).
			wp_cache_set_multiple( $held, Options::CACHE_GROUP, KeepRules::FOR );
		}
		return $found;
	}

	/**
	 * Forget every card and look kept of these parts and of their variations, in each cache and every price context:
	 * a variation's card shows its parent's name, and its parent's photo and stock where it has none of its own.
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void {
		if ( array() === $ids ) {
			return;
		}
		$children = new WP_Query(
			array(
				'post_parent__in' => $ids,
				'post_type'       => 'product_variation',
				'post_status'     => 'any',
				'fields'          => 'ids',
				'posts_per_page'  => self::MOST_VARIATIONS,
				'orderby'         => 'none',
				'no_found_rows'   => true,
			)
		);
		$moved    = array_merge( $ids, Cast::ints( $children->posts ) );
		$this->facts->clear( ...$moved );
		foreach ( $moved as $id ) {
			foreach ( self::KINDS as $kind ) {
				wp_cache_delete( self::key( $kind, $id ), Options::CACHE_GROUP );
			}
		}
	}

	/**
	 * A part's object cache entry's key.
	 *
	 * @since 1.7.0
	 *
	 * @param string $kind What is kept: `card` or `look`.
	 * @param int    $id   The part's ID.
	 */
	public static function key( string $kind, int $id ): string {
		return $kind . '_' . $id;
	}
}
