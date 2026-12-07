<?php
/**
 * WordPress's privacy tools, as the plugin answers them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Privacy\PrivacyHooks;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): the lists the tools are added to, and a deleted account's builds. The export and the erasure read
 * WordPress's users, PrivacyTest's in wp-env.
 */
final class PrivacyHooksTest extends TestCase {

	private const int KIT = 900;

	private const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private InMemorySavedBuilds $store;

	private PrivacyHooks $hooks;

	protected function setUp(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->store = new InMemorySavedBuilds();
		$saved       = new SavedBuilds( $this->store, new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() ), new CountingUuids(), new FakeClock(), new FakeLogger(), new FakeMoney(), $kits );
		foreach ( array( 7, 8 ) as $user ) {
			self::assertNotSame( '', $saved->save( $user, self::KIT, self::COMPLETE, false, '' )['uuid'] );
		}
		$this->hooks = new PrivacyHooks( static fn(): SavedBuilds => $saved, static fn(): never => throw new LogicException( 'nothing is erased' ) );
	}

	public function test_the_exporter_and_the_eraser_are_added_under_the_plugins_id_beside_the_others(): void {
		$others = array( 'woocommerce' => array( 'callback' => 'strlen' ) );
		self::assertSame(
			$others + array(
				'creative-skateboard-builder' => array(
					'exporter_friendly_name' => 'Saved builds',
					'callback'               => array( $this->hooks, 'export' ),
				),
			),
			$this->hooks->exporters( $others )
		);
		self::assertSame(
			$others + array(
				'creative-skateboard-builder' => array(
					'eraser_friendly_name' => 'Saved builds',
					'callback'             => array( $this->hooks, 'erase' ),
				),
			),
			$this->hooks->erasers( $others )
		);
		self::assertNull( $this->hooks->exporters( null ), 'what is not a list is left as it is' );
		self::assertSame( 'x', $this->hooks->erasers( 'x' ) );
	}

	public function test_a_deleted_account_takes_its_builds_and_no_one_elses(): void {
		$this->hooks->deleted( '7' );
		self::assertSame( array(), $this->store->of( 7 ) );
		self::assertCount( 1, $this->store->of( 8 ) );
		$this->hooks->deleted( 'eight' );
		self::assertCount( 1, $this->store->of( 8 ), 'what is no user ID is no one' );
		$this->hooks->deleted( 8 );
		self::assertSame( array(), $this->store->of( 8 ) );
	}
}
