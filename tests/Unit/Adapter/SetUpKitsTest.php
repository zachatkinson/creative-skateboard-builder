<?php
/**
 * The kits that have been set up, read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's SRV-3 (D-4163): the Overview's kits that differ and the settings' kits that set their own
 * features each read the live kits, primed them, and passed over a kit with no slots stored (D-476), word for word.
 * `SetUpKits` reads them once; `OverviewScreenTest` reads both lists leave the same kit out in wp-env.
 */
final class SetUpKitsTest extends TestCase {

	public function test_no_adapter_but_set_up_kits_passes_over_a_kit_never_set_up(): void {
		self::assertSame( array( 'Adapter/SetUpKits.php' ), SourceCode::holding( 'KitDocuments::read( $product, Options::META_KIT_SLOTS )' ) );
		self::assertSame( array( 'Adapter/SetUpKits.php' ), array_values( array_filter( SourceCode::holding( 'WooKitMeta::live()' ), static fn( string $file ): bool => in_array( $file, array( 'Adapter/OptionShopDefaults.php', 'Adapter/WooShopStanding.php', 'Adapter/SetUpKits.php' ), true ) ) ) );
	}
}
