<?php
/**
 * The settings tab's card of the kits that differ from the shop's defaults.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\KitsDiffer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-102 (D-4156): the card is its own class, out of `SettingsPage`, which answers WooCommerce's
 * settings API and holds nothing else.
 */
#[CoversClass( KitsDiffer::class )]
final class KitsDifferTest extends TestCase {

	public function test_the_summary_counts_the_kits(): void {
		self::assertSame( '2 kits differ from the shop\'s defaults', KitsDiffer::summary( 2 ) );
		self::assertSame( '1 kit differs from the shop\'s defaults', KitsDiffer::summary( 1 ) );
	}

	public function test_both_row_builders_give_each_kit_its_name_its_first_differences_address_and_its_words(): void {
		$standing = KitsDiffer::standing(
			array(
				7 => array(
					'name'    => 'Kit',
					'edit'    => 'https://shop.example.com/edit?post=7',
					'differs' => array( 'guide' => false ),
				),
			)
		);
		$old      = KitsDiffer::overriding(
			array(
				7 => array(
					'name' => 'Kit',
					'edit' => 'https://shop.example.com/edit?post=7',
					'own'  => array( 'guide' ),
				),
			)
		);
		self::assertSame( array( 'name', 'edit', 'differs' ), array_keys( $standing[0] ?? array() ) );
		self::assertSame( array_keys( $standing[0] ?? array() ), array_keys( $old[0] ?? array() ) );
		self::assertSame( $standing[0]['edit'] ?? null, $old[0]['edit'] ?? null, 'each linked at its first difference' );
		self::assertStringStartsWith( 'https://shop.example.com/edit?post=7#', $standing[0]['edit'] ?? '' );
		self::assertStringEndsWith( ': Off', $standing[0]['differs'] ?? '' );
		self::assertSame( array(), KitsDiffer::standing( array() ) );
	}
}
