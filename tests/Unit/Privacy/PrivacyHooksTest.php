<?php
/**
 * WordPress's privacy tools, as the plugin answers them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Privacy\PrivacyHooks;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): the lists the tools are added to, and a deleted account's builds. The export and the erasure read
 * WordPress's users, PrivacyTest's in wp-env.
 */
final class PrivacyHooksTest extends TestCase {

	private const int KIT = 900;

	private InMemorySavedBuilds $store;

	private PrivacyHooks $hooks;

	protected function setUp(): void {
		$kits = Answers::shopKits( self::KIT );
		$this->store = new InMemorySavedBuilds();
		$saved       = Answers::savedBuilds( $this->store, $kits, new FakeMoney() );
		foreach ( array( 7, 8 ) as $user ) {
			self::assertNotSame( '', $saved->save( $user, self::KIT, Shop::COMPLETE, false, '' )['uuid'] );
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

	// The 1.14.0 audit's ADM-515: on one site and across the network, what is no user ID, or user 0, is no one, read
	// by Cast::int both ways. SavedBuilds::forget() refuses user 0 too, so the source check is what fails without it.
	public function test_no_user_is_forgotten_for_an_id_that_is_no_one(): void {
		$this->hooks->deleted( '0' );
		$this->hooks->deleted( -8 );
		self::assertCount( 1, $this->store->of( 7 ) );
		self::assertCount( 1, $this->store->of( 8 ) );
		self::assertStringNotContainsString( 'is_numeric(', \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::code( 'src/Privacy/PrivacyHooks.php' ) );
	}
}
