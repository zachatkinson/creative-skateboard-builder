<?php
/**
 * GraphicMemoryHealth.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\GraphicMemoryHealth;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\TestCase;

/**
 * D-2238: Site Health says when GD's memory holds a shopper's graphic below the setting, and nothing otherwise.
 */
final class GraphicMemoryHealthTest extends TestCase {

	public function test_nothing_is_added_where_the_memory_holds_nothing(): void {
		$graphics = new InMemoryGraphics();
		$health   = new GraphicMemoryHealth( static fn(): InMemoryGraphics => $graphics );
		$tests    = array( 'direct' => array( 'theirs' => array() ) );
		self::assertSame( $tests, $health->tests( $tests ) );
		self::assertSame( 'not tests', $health->tests( 'not tests' ) );
	}

	public function test_where_gd_holds_the_cap_it_is_said_with_the_size_and_what_to_do(): void {
		$graphics       = new InMemoryGraphics();
		$graphics->room = 19500000;
		$health         = new GraphicMemoryHealth( static fn(): InMemoryGraphics => $graphics );
		$tests          = $health->tests( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ) ) );
		self::assertIsArray( $tests );
		self::assertSame( array( 'theirs', GraphicMemoryHealth::TEST_MEMORY ), array_keys( $tests['direct'] ) );
		self::assertSame( array( $health, 'memory' ), $tests['direct']['cbuild_graphic_memory']['test'] );
		self::assertSame( 'The skateboard builder\'s graphics and PHP\'s memory', $tests['direct']['cbuild_graphic_memory']['label'] );
		self::assertSame( array( 'direct' => array( GraphicMemoryHealth::TEST_MEMORY => $tests['direct']['cbuild_graphic_memory'] ) ), $health->tests( array() ) );
		$result = $health->memory();
		self::assertSame( 'Shoppers\' graphics are held to 19.5 megapixels by PHP\'s memory', $result['label'] );
		self::assertSame( array( 'recommended', 'cbuild_graphic_memory', 'orange', 'Skateboard builder' ), array( $result['status'], $result['test'], $result['badge']['color'], $result['badge']['label'] ) );
		self::assertSame( '<p>This site saves images with GD, which holds a whole image in PHP&#039;s memory. With the memory WordPress gives image work, a shopper&#039;s graphic can have up to 19.5 megapixels, fewer than the 30 the shop&#039;s setting allows. Larger ones are refused before they are read, with the size the shop takes.</p>', $result['description'] );
		self::assertSame( '<p>To take the setting&#039;s full size, ask your host for the Imagick PHP extension, or for more memory for image work (WP_MAX_MEMORY_LIMIT).</p>', $result['actions'] );
	}
}
