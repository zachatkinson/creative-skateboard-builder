<?php
/**
 * My builds' address, as the shop sets it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * #208 (options audit A4, D-2192): the endpoint is the shop's field in WooCommerce's Account endpoints, a slug, and
 * `my-builds` where it was never saved or is saved as nothing a slug can be made of, so an update keeps the address.
 */
#[CoversClass( MyBuildsAddress::class )]
final class MyBuildsAddressTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options'] );
	}

	public function test_the_option_and_its_default_are_named(): void {
		self::assertSame( array( 'cbuild_my_builds_endpoint', 'my-builds' ), array( MyBuildsAddress::OPTION, MyBuildsAddress::DEFAULT ) );
	}

	public function test_never_saved_it_is_my_builds_as_before(): void {
		self::assertSame( 'my-builds', MyBuildsAddress::slug() );
	}

	/**
	 * @return iterable<string, array{mixed, string}>
	 */
	public static function saved(): iterable {
		yield 'a slug' => array( 'mes-montages', 'mes-montages' );
		yield 'words, made a slug' => array( 'Mes Montages!', 'mes-montages' );
		yield 'nothing' => array( '', 'my-builds' );
		yield 'nothing a slug is made of' => array( '!!!', 'my-builds' );
		yield 'not text' => array( array( 'mes-montages' ), 'my-builds' );
	}

	/**
	 * @param mixed  $saved What the option holds.
	 * @param string $slug  The endpoint.
	 */
	#[DataProvider( 'saved' )]
	public function test_what_is_saved_is_read_as_a_slug_or_my_builds( mixed $saved, string $slug ): void {
		self::assertSame( $slug, MyBuildsAddress::of( $saved ) );
		$GLOBALS['cbuild_test_options'][ MyBuildsAddress::OPTION ] = $saved;
		self::assertSame( $slug, MyBuildsAddress::slug() );
	}
}
