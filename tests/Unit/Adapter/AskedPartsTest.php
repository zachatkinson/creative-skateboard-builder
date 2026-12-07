<?php
/**
 * A build's parts, as the shop says each is now.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\AskedParts;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): each ID read once, together, and a slot keeps its part only where its sources offer it (issue #26,
 * D-134).
 */
#[CoversClass( AskedParts::class )]
final class AskedPartsTest extends TestCase {

	/**
	 * A slot that lists these products.
	 *
	 * @param list<int> $products The products.
	 */
	private static function slot( string $key, array $products ): Slot {
		$document = KitDocuments::slots();
		foreach ( $document['slots'] as $at => $slot ) {
			if ( $key === $slot['key'] ) {
				$document['slots'][ $at ]['sources'] = array( 'products' => $products );
			}
		}
		return Slots::fromDocument( $document )->get( $key ) ?? self::fail( 'no ' . $key );
	}

	/**
	 * A part the shop says is one.
	 */
	private static function fact( int $id, bool $sellable = true ): PartFact {
		return new PartFact( $id, 0, $sellable, 'brand', 100 + $id, true, null, array(), array(), 1_800_000_000 );
	}

	public function test_each_id_is_read_once_together_and_a_slot_keeps_only_a_part_its_sources_offer(): void {
		$asked = array();
		$deck  = self::slot( 'deck', array( 20, 22 ) );

		$parts = AskedParts::of(
			array(
				'deck'   => array( $deck, 20 ),
				'again'  => array( $deck, 20 ),
				'wheels' => array( self::slot( 'wheels', array( 30 ) ), 40 ),
				7        => array( $deck, 22 ),
			),
			static function ( array $ids ) use ( &$asked ): array {
				$asked[] = $ids;
				return array(
					20 => self::fact( 20 ),
					40 => self::fact( 40 ),
					22 => self::fact( 22, false ),
				);
			}
		);

		self::assertSame( array( array( 20, 40, 22 ) ), $asked );
		self::assertSame( array( 'deck', 'again' ), array_keys( $parts ) );
		self::assertSame( array( 20, 120 ), array( $parts['deck']->id, $parts['deck']->price ) );
	}

	public function test_nothing_asked_reads_nothing(): void {
		self::assertSame( array(), AskedParts::of( array(), static fn(): array => self::fail( 'read' ) ) );
	}
}
