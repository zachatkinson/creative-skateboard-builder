<?php
/**
 * A kit's slots' offered parts, read together.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of a kit's stored slots' offered parts, the kept parts of them all read in one query, not one a slot (the 1.10.0
 * audit's PERF-6, D-3228), and whether a slot asked for is the stored one read. `WooKitOffers` holds what it reads while
 * work is done together. A class of its own, as a release adds no member to a shipped class (D-1351), and so its logic
 * is tested apart from the kit's reading through WooCommerce.
 *
 * @since 1.11.0
 */
final class KitSlotOffers {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param KeptPartFacts                            $kept   What is kept of the parts.
	 * @param Clock                                    $clock  The time.
	 * @param PriceContext                             $prices This visitor's price context.
	 * @param Closure(list<int>): array<int, PartFact> $says   What the shop says of parts not kept.
	 */
	public function __construct( private KeptPartFacts $kept, private Clock $clock, private PriceContext $prices, private Closure $says ) {}

	/**
	 * Each slot's sources and parts, by its key: what each finds, then the kept parts of them all in one read.
	 *
	 * @since 1.11.0
	 * @since 1.13.0 The moment, `$now`: a caller whose `says` closure carries a moment gives the same one, so the kept
	 *               rows are judged at the moment the shop's answer is stamped with (the whole read's W3-12, D-3905).
	 *
	 * @param list<Slot> $slots A kit's stored slots.
	 * @param int|null   $now   The moment the kept rows are judged at, a UTC timestamp; the clock's where none is given.
	 * @return array<string, array{SlotSources, list<Part>}>
	 */
	public function of( array $slots, ?int $now = null ): array {
		$found = array();
		$ids   = array();
		foreach ( $slots as $one ) {
			$found[ $one->key ] = WooSourceFinds::found( $one->sources );
			array_push( $ids, ...$found[ $one->key ], ...$one->sources->products );
		}
		if ( array() === $ids ) {
			return array();
		}
		// Each ID once, in the order first found, as a list.
		$kept = $this->kept->fresh( $this->prices->key(), $now ?? $this->clock->now()->getTimestamp(), array_keys( array_flip( $ids ) ), $this->says );
		$read = array();
		foreach ( $slots as $one ) {
			$read[ $one->key ] = array( $one->sources, WooSlotParts::of( $one->sources, $found[ $one->key ], $kept ) );
		}
		return $read;
	}

	/**
	 * A slot's parts from what was read, where they were read for its sources; where nothing was, or another slot's
	 * sources, as a draft's, were, the slot read alone.
	 *
	 * @since 1.11.0
	 *
	 * @param array{SlotSources, list<Part>}|null $read  What was read for its key.
	 * @param Slot                                $slot  The slot asked for.
	 * @param Closure(): list<Part>               $alone Reads the slot alone.
	 * @return list<Part>
	 */
	public static function taken( ?array $read, Slot $slot, Closure $alone ): array {
		if ( null === $read ) {
			return $alone();
		}
		$one   = $read[0];
		$other = $slot->sources;
		return array( $one->categories, $one->brands, $one->products, $one->attributes ) === array( $other->categories, $other->brands, $other->products, $other->attributes ) ? $read[1] : $alone();
	}
}
