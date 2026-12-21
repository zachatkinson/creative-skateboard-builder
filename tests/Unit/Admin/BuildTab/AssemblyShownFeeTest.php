<?php
/**
 * The shut Assembly card reads its fee as the editors do.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyShown;
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole-codebase audit's W1-3 (D-3899): `AssemblyShown::summary()` read the fee with its own
 * `str_replace()`, where `Service\AssemblyFields::decimal()` is where both editors read an amount. An empty fee, as a
 * shown unsaved value gives, said "Always assembled,  fee"; the editors read nothing typed as none.
 */
final class AssemblyShownFeeTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_decimal'] );
	}

	public function test_an_empty_fee_is_said_as_none(): void {
		$none = PlainText::of( wc_price( 0.0 ) );
		self::assertSame( sprintf( 'Always assembled, %s fee', $none ), AssemblyShown::summary( '', AssemblyChoice::Always->value, false ) );
		self::assertSame( sprintf( '%s fee', $none ), AssemblyShown::summary( '', AssemblyChoice::Shopper->value, false ) );
	}

	public function test_a_fee_typed_with_the_shops_separator_is_its_price(): void {
		$GLOBALS['cbuild_test_decimal'] = ',';
		self::assertSame( sprintf( 'Chosen at the start, %s fee', PlainText::of( wc_price( 12.5 ) ) ), AssemblyShown::summary( '12,50', AssemblyChoice::Shopper->value, true ) );
		self::assertSame( 'Never assembled', AssemblyShown::summary( 'abc', AssemblyChoice::Never->value, false ) );
		self::assertSame( 'abc fee', AssemblyShown::summary( 'abc', AssemblyChoice::Shopper->value, false ) );
	}
}
