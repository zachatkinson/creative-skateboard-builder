<?php
/**
 * GraphicSwitch.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A kit's "Your own graphic" is off unless its settings hold true (spec: Your own graphic; D-2076).
 */
final class GraphicSwitchTest extends TestCase {

	/**
	 * Settings that leave the switch off.
	 *
	 * @return array<string, array{array<mixed>}>
	 */
	public static function off(): array {
		return array(
			'left out'     => array( array() ),
			'false'        => array( array( 'own_graphic' => false ) ),
			'1, not true'  => array( array( 'own_graphic' => 1 ) ),
			'"1"'          => array( array( 'own_graphic' => '1' ) ),
			'another box'  => array( array( 'guide' => true ) ),
		);
	}

	/**
	 * Only true turns it on.
	 *
	 * @param array<mixed> $settings The kit's settings.
	 */
	#[DataProvider( 'off' )]
	public function test_it_is_off_unless_the_kit_says_true( array $settings ): void {
		self::assertFalse( GraphicSwitch::on( $settings ) );
	}

	public function test_true_turns_it_on(): void {
		self::assertSame( 'own_graphic', GraphicSwitch::KEY );
		self::assertTrue( GraphicSwitch::on( array( 'own_graphic' => true ) ) );
	}
}
