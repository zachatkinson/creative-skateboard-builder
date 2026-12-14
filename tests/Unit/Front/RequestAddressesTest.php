<?php
/**
 * The builder's addresses read from the request: the build a link sends, a kit's redirect to its builder, and the
 * first kit a visitor may start.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\KitRedirect;
use CreativeBranding\SkateboardBuilder\Front\RequestedBuild;
use CreativeBranding\SkateboardBuilder\Front\StartAddress;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeBuilderPosts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): `RequestedBuild`, `KitRedirect` and `StartAddress` need no more of WordPress than the unit suite's
 * shims, so they are mutated here. BuilderKitPageTest, BuilderStepTest and BuilderAddressTest prove them in wp-env
 * too.
 */
final class RequestAddressesTest extends TestCase {

	private const int KIT = 7;

	/**
	 * The request as it was before each test.
	 *
	 * @var array{0: array<mixed>, 1: mixed}
	 */
	private array $before;

	protected function setUp(): void {
		$this->before = array( $_GET, $_SERVER['QUERY_STRING'] ?? null );
		$_GET         = array();
		unset( $_SERVER['QUERY_STRING'] );
	}

	protected function tearDown(): void {
		$_GET = $this->before[0];
		if ( null === $this->before[1] ) {
			unset( $_SERVER['QUERY_STRING'] );
		} else {
			$_SERVER['QUERY_STRING'] = $this->before[1];
		}
		unset( $GLOBALS['cbuild_test_filters'], $GLOBALS['cbuild_test_menu_order'] );
	}

	public function test_the_build_a_link_sends_is_read_unslashed_and_as_text(): void {
		self::assertNull( RequestedBuild::sent(), 'none sent' );
		self::assertSame( array(), RequestedBuild::link()->picks );
		$_GET[ BuildLink::PARAM ] = array(
			SlotKey::DECK => '101',
			'_q'          => "Tom\\'s <b>deck</b>",
		);
		self::assertSame(
			array(
				SlotKey::DECK => '101',
				'_q'          => 'Tom\'s deck',
			),
			RequestedBuild::sent()
		);
		self::assertSame( array( SlotKey::DECK => 101 ), RequestedBuild::link()->picks );
	}

	/**
	 * A redirect with the kit's builder moved, as a filter may move it.
	 */
	private static function moved(): KitRedirect {
		$GLOBALS['cbuild_test_filters']['cbuild_builder_url'] = static fn( string $start, int $kit ): string => 'https://shop.test/build/' . $kit . '/';
		return new KitRedirect( null );
	}

	public function test_a_kit_whose_builder_is_its_own_page_is_not_redirected(): void {
		$_GET['utm_source'] = 'mail';
		self::assertNull( ( new KitRedirect( null ) )->of( self::KIT ) );
	}

	public function test_a_kit_whose_builder_is_elsewhere_goes_there_with_what_the_request_carries(): void {
		self::assertSame( 'https://shop.test/build/7/', self::moved()->of( self::KIT ), 'nothing to carry' );

		$_GET['utm_source']       = 'mail';
		$_GET[ BuildLink::PARAM ] = array( SlotKey::DECK => '101' );
		$_SERVER['QUERY_STRING']  = 'utm_source=other&gclid=abc';
		self::assertSame( 'https://shop.test/build/7/?utm_source=mail&gclid=abc&cbuild%5Bdeck%5D=101', self::moved()->of( self::KIT ), 'the request\'s own value kept where the query string has the key too, and the build sent' );
	}

	public function test_a_query_string_that_is_no_text_or_an_empty_build_carries_nothing_more(): void {
		$_GET[ BuildLink::PARAM ] = array();
		$_SERVER['QUERY_STRING']  = array( 'gclid' => 'abc' );
		self::assertSame( 'https://shop.test/build/7/', self::moved()->of( self::KIT ) );
		$_SERVER['QUERY_STRING'] = '';
		self::assertSame( 'https://shop.test/build/7/', self::moved()->of( self::KIT ) );
		$_GET[ BuildLink::PARAM ] = 'deck';
		self::assertSame( 'https://shop.test/build/7/', self::moved()->of( self::KIT ), 'a build sent as no list' );
	}

	/**
	 * The start's address over these kits, each on its own page.
	 */
	private static function start( InMemoryKits $kits ): StartAddress {
		return new StartAddress( $kits, new BuilderAddress( static fn(): InMemoryKits => $kits, new BuilderPlace( new FakeBuilderPosts( array(), array(), array() ) ) ) );
	}

	private static function kit(): Kit {
		return KitDocuments::kit( KitDocuments::slots() );
	}

	public function test_the_start_is_the_first_kit_a_visitor_may_see(): void {
		self::assertNull( self::start( new InMemoryKits() )->of(), 'no kit' );
		$kits = new InMemoryKits();
		foreach ( array( 5, 6, 8 ) as $id ) {
			$kits->add( $id, self::kit(), array() );
		}
		$GLOBALS['cbuild_test_menu_order'] = array(
			5 => 3,
			6 => 1,
			8 => 2,
		);
		self::assertSame( 'https://shop.test/?p=6', self::start( $kits )->of(), 'first by the shop\'s order' );
		$kits->hidden = array( 6 );
		self::assertSame( 'https://shop.test/?p=8', self::start( $kits )->of(), 'one a visitor may not see is passed over' );
		$kits->hidden = array( 5, 6, 8 );
		self::assertNull( self::start( $kits )->of(), 'none a visitor may see' );
	}
}
