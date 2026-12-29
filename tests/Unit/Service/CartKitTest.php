<?php
/**
 * The kit a build in the cart is checked against.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\CartKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-16: `CartWarnings` and `BuildCheck` each read a public kit or none.
 */
final class CartKitTest extends TestCase {

	public function test_a_public_kit_is_read_and_one_no_longer_public_is_none(): void {
		$kits          = new InMemoryKits();
		$kit           = Shop::kit();
		$kits->kits[7] = array( 'name' => 'Complete', 'kit' => $kit );
		self::assertSame( $kit, CartKit::of( $kits, 7 ) );
		$kits->hidden = array( 7 );
		self::assertNull( CartKit::of( $kits, 7 ) );
		self::assertNull( CartKit::of( $kits, 8 ) );
	}

	public function test_the_services_and_the_start_ask_it(): void {
		foreach ( array( 'src/Service/CartWarnings.php', 'src/Service/BuildCheck.php', 'src/Front/StartChoice.php' ) as $file ) {
			self::assertDoesNotMatchRegularExpression( '/->isPublic\( [^)]+ \) \? \$\w+->kit\(/', SourceCode::code( $file ), $file );
		}
	}
}
