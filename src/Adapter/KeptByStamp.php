<?php
/**
 * What is kept of a part against its stamp.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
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
	private const array KINDS = array( 'card', 'look' );

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartFacts $facts The parts table, where each value is kept beside its part's facts.
	 */
	public function __construct( private PartFacts $facts ) {}

	/**
	 * Each part's value in this context, by ID: kept where its stamp holds, else read afresh and kept.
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
		$found  = array();
		$others = array();
		foreach ( $stamps as $id => $stamp ) {
			$entry = wp_cache_get( self::key( $kind, $id ), Options::CACHE_GROUP );
			$held  = is_array( $entry ) && ( $entry['stamp'] ?? null ) === $stamp && is_array( $entry[ $kind . 's' ] ?? null ) ? $entry[ $kind . 's' ] : array();
			$value = $read( $held[ $context ] ?? null );
			if ( null === $value ) {
				unset( $held[ $context ] );
				$others[ $id ] = $held;
				continue;
			}
			$found[ $id ] = $value;
		}
		$found  += $this->tabled( $kind, $context, $stamps, $read, $others );
		$waiting = array_diff_key( $others, $found );
		if ( array() === $waiting ) {
			return $found;
		}
		$keep = array();
		foreach ( $fresh( array_keys( $waiting ) ) as $id => $raw ) {
			$value = isset( $stamps[ $id ], $waiting[ $id ] ) ? $read( $raw ) : null;
			if ( null !== $value ) {
				$found[ $id ] = $value;
				$keep[ $id ]  = array(
					'stamp' => $stamps[ $id ],
					$kind   => $raw,
				);
				$this->hold( $kind, $context, $id, $stamps[ $id ], $raw, $waiting[ $id ] );
			}
		}
		if ( array() !== $keep ) {
			$this->facts->keep( $context, $kind, $keep );
		}
		return $found;
	}

	/**
	 * The values the parts table keeps for the parts the object cache did not, each put back in the object cache.
	 *
	 * @template T
	 * @param 'card'|'look'            $kind    What is kept.
	 * @param string                   $context The price context.
	 * @param array<int, string>       $stamps  The parts' stamps, by ID.
	 * @param Closure(mixed): (T|null) $read    A kept value, or null when it is none.
	 * @param array<int, array<mixed>> $others  The other contexts each waiting part's entry holds, by ID.
	 * @return array<int, T>
	 */
	private function tabled( string $kind, string $context, array $stamps, Closure $read, array $others ): array {
		if ( array() === $others ) {
			return array();
		}
		$found = array();
		foreach ( $this->facts->kept( $context, ...array_keys( $others ) ) as $id => $row ) {
			$entry = $row[ $kind ];
			$raw   = is_array( $entry ) && isset( $stamps[ $id ], $others[ $id ] ) && ( $entry['stamp'] ?? null ) === $stamps[ $id ] ? ( $entry[ $kind ] ?? null ) : null;
			$value = $read( $raw );
			if ( null === $value ) {
				continue;
			}
			$found[ $id ] = $value;
			$this->hold( $kind, $context, $id, $stamps[ $id ], $raw, $others[ $id ] );
		}
		return $found;
	}

	/**
	 * Put a part's value in its object cache entry: this context's first, then as many of the others as one holds.
	 *
	 * @param string       $kind    What is kept.
	 * @param string       $context The price context.
	 * @param int          $id      The part's ID.
	 * @param string       $stamp   Its stamp.
	 * @param mixed        $raw     The value, as it is kept.
	 * @param array<mixed> $others  The other contexts its entry holds.
	 */
	private function hold( string $kind, string $context, int $id, string $stamp, mixed $raw, array $others ): void {
		wp_cache_set(
			self::key( $kind, $id ),
			array(
				'stamp'     => $stamp,
				$kind . 's' => array_slice( array( $context => $raw ) + $others, 0, self::CONTEXTS, true ),
			),
			Options::CACHE_GROUP,
			HOUR_IN_SECONDS
		);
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
