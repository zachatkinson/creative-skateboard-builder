<?php
/**
 * Every kit the shop has, read once, in one home.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Port\EveryKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-28: the services, the admin and `Adapter\WheelParts` each wrote the read out. Beside the
 * port, so the adapter asks it too (D-4195).
 */
final class EveryKitTest extends TestCase {

	public function test_the_kits_in_a_list_without_their_names(): void {
		$kits  = new InMemoryKits();
		$first = Shop::kit();
		$then  = Shop::kit();
		$kits->add( 900, $first, Shop::parts() );
		$kits->add( 40, $then, Shop::parts(), 'Cruiser' );
		self::assertSame( array( $first, $then ), EveryKit::of( $kits ) );
		self::assertSame( 1, $kits->read, 'read once' );
	}

	public function test_no_reader_writes_it_out(): void {
		self::assertSame( array( 'Port/EveryKit.php' ), SourceCode::matching( '/array_column\(\s*\$(this->)?kits->all\(\),\s*\'kit\'\s*\)/' ) );
	}
}
