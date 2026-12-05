<?php
/**
 * Which kits a visitor may see, one at a time and many at once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartSlots;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product_Simple;

/**
 * The 1.8.0 release audit's COH-10, with SEC-7's kits half (D-2053): a visitor may see a kit that is a kit,
 * published, and has no password, and `Kits::isPublic()` and `PartSlots::publicOf()`, which `WooKits` answers, say so by one rule.
 */
final class PublicKitsTest extends IntegrationTestCase {

	public function test_a_published_kit_with_no_password_is_public_one_at_a_time_and_among_many(): void {
		$public = KitFactory::kit( 'Public' );
		$draft  = KitFactory::kit( 'Draft' );
		$draft->set_status( 'draft' );
		$draft->save();
		$locked = KitFactory::kit( 'Locked' );
		$locked->set_post_password( 'secret' );
		$locked->save();
		$part = new WC_Product_Simple();
		$part->set_name( 'A deck' );
		$part->set_status( 'publish' );
		$part->save();

		$kits = $this->service( Kits::class );
		$ids  = array( $public->get_id(), $draft->get_id(), $locked->get_id(), $part->get_id(), 999999 );
		// The kits' adapter answers both ports, as the container binds it.
		self::assertInstanceOf( PartSlots::class, $kits );
		self::assertSame( array( $public->get_id() ), $kits->publicOf( ...$ids ) );
		self::assertSame( array( true, false, false, false, false ), array_map( static fn( int $id ): bool => $kits->isPublic( $id ), $ids ) );
	}
}
