<?php
/**
 * A kit's slot with its sources set, and parts' ids, for the offers' tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use LogicException;

/**
 * The slots document's slot with the sources a test gives it, and the ids of the parts a slot offers
 * (WooKitOffersTest, KitSlotOffersTest).
 */
final class SlotSources {

	/**
	 * A slot whose sources are these.
	 *
	 * @param string               $key     The slot.
	 * @param array<string, mixed> $sources Its `sources` object.
	 * @throws LogicException Where the document has no such slot.
	 */
	public static function slot( string $key, array $sources ): Slot {
		$document = KitDocuments::slots();
		foreach ( $document['slots'] as $at => $slot ) {
			if ( $key === $slot['key'] ) {
				$document['slots'][ $at ]['sources'] = $sources;
			}
		}
		return Slots::fromDocument( $document )->get( $key ) ?? throw new LogicException( 'no ' . $key );
	}

	/**
	 * Each part's id.
	 *
	 * @param list<Part> $parts The parts.
	 * @return list<int>
	 */
	public static function ids( array $parts ): array {
		return array_map( static fn( Part $part ): int => $part->id, $parts );
	}
}
