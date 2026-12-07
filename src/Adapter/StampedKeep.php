<?php
/**
 * What is kept of a part against its stamp, over a cache given to it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * KeptByStamp's rule (D-1119, D-289): a part's value in a price context is the object cache's while its stamp holds,
 * else the parts table's while its stamp holds there, else read afresh from the shop and kept in both. The object
 * cache is WordPress's, given as two closures, so the rule is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `KeptByStamp::of()` and its helpers.
 */
final class StampedKeep {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param PartFacts                                   $facts  The parts table, where each value is kept beside its part's facts.
	 * @param Closure(string): mixed                      $cached An entry of the object cache, false where it has none.
	 * @param Closure(string, array<string, mixed>): void $hold   Puts an entry in the object cache, for an hour.
	 */
	public function __construct( private PartFacts $facts, private Closure $cached, private Closure $hold ) {}

	/**
	 * Each part's value in this context, by ID: kept where its stamp holds, else read afresh and kept.
	 *
	 * @since 1.9.0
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
			$entry = ( $this->cached )( KeptByStamp::key( $kind, $id ) );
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
				$this->put( $kind, $context, $id, $stamps[ $id ], $raw, $waiting[ $id ] );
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
			$this->put( $kind, $context, $id, $stamps[ $id ], $raw, $others[ $id ] );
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
	private function put( string $kind, string $context, int $id, string $stamp, mixed $raw, array $others ): void {
		( $this->hold )(
			KeptByStamp::key( $kind, $id ),
			array(
				'stamp'     => $stamp,
				$kind . 's' => array_slice( array( $context => $raw ) + $others, 0, KeptByStamp::CONTEXTS, true ),
			)
		);
	}
}
