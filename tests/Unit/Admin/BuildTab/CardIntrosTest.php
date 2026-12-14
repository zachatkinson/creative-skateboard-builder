<?php
/**
 * Each Build tab card's introduction.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\CardIntros;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-A-9 (D-3317): each card's introduction is said beside its title, each its own.
 */
final class CardIntrosTest extends TestCase {

	public function test_each_card_has_its_own_introduction(): void {
		$cards  = array( Codes::SLOTS, Codes::RULES, Codes::PRESETS, Codes::ASSEMBLY, Codes::PICTURE, Codes::LAYOUT, Cards::GUIDE, Cards::WHEELS );
		$intros = array_map( CardIntros::of( ... ), $cards );
		self::assertSame( $intros, array_values( array_unique( $intros ) ) );
		self::assertStringStartsWith( 'The parts a build is made of,', $intros[0] );
		self::assertStringStartsWith( 'What the builder checks before it offers a part.', $intros[1] );
		self::assertStringStartsWith( 'Up to six builds', $intros[2] );
		self::assertStringStartsWith( 'What the shop charges', $intros[3] );
		self::assertStringStartsWith( 'How the picture of a build stacks its parts', $intros[4] );
		self::assertStringStartsWith( 'How the builder is laid out on a desktop', $intros[5] );
		self::assertStringStartsWith( 'Under the deck step\'s question', $intros[6] );
		self::assertStringStartsWith( 'Before the first step, "Help me choose"', $intros[7] );
	}
}
