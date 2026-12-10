<?php
/**
 * GraphicHealth.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Health\GraphicHealth;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #294 (D-2731): Site Health says where no image editor the graphics are saved with can save a type a shopper may
 * upload, critical, since every such upload is refused, and that the graphics can be saved where each type is.
 */
#[CoversClass( GraphicHealth::class )]
#[CoversClass( UnsavedTypes::class )]
final class GraphicHealthTest extends TestCase {

	private InMemoryGraphics $graphics;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
	}

	private function health(): GraphicHealth {
		$graphics = $this->graphics;
		return new GraphicHealth( static fn(): InMemoryGraphics => $graphics );
	}

	public function test_the_test_is_added_to_the_direct_ones(): void {
		$health = $this->health();
		$tests  = $health->tests( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ) ) );
		self::assertIsArray( $tests );
		self::assertSame( array( 'theirs', 'cbuild_graphic_editor' ), array_keys( $tests['direct'] ) );
		self::assertSame( array( $health, 'editor' ), $tests['direct']['cbuild_graphic_editor']['test'] );
		self::assertSame( 'An image editor for shoppers\' graphics', $tests['direct']['cbuild_graphic_editor']['label'] );
		self::assertSame( array( 'direct' => array( 'cbuild_graphic_editor' => $tests['direct']['cbuild_graphic_editor'] ) ), $health->tests( array() ) );
		self::assertSame( 'not tests', $health->tests( 'not tests' ) );
	}

	public function test_where_each_type_is_saved_it_is_good(): void {
		$result = $this->health()->editor();
		self::assertSame( array( 'good', 'cbuild_graphic_editor', 'blue' ), array( $result['status'], $result['test'], $result['badge']['color'] ) );
		self::assertSame( 'Shoppers\' graphics can be saved', $result['label'] );
		self::assertSame( '<p>This site&#039;s image editor saves JPEG and PNG images, so a shopper&#039;s own graphic can be taken.</p>', $result['description'] );
		self::assertSame( '', $result['actions'] );
	}

	public function test_where_no_editor_saves_either_type_it_is_critical_and_says_what_to_ask(): void {
		$this->graphics->editable = false;
		$result                   = $this->health()->editor();
		self::assertSame( array( 'critical', 'red' ), array( $result['status'], $result['badge']['color'] ) );
		self::assertSame( 'Shoppers\' graphics are refused: no image editor can save them', $result['label'] );
		self::assertSame( '<p>No image editor on this site can save a JPEG or PNG image, so a shopper who uploads one as their own graphic is refused every time.</p>', $result['description'] );
		self::assertSame( '<p>Ask your host to turn on PHP&#039;s Imagick or GD extension. An image plugin&#039;s own editor is used only where it extends WordPress&#039;s Imagick or GD editor.</p>', $result['actions'] );
	}

	public function test_where_one_type_is_not_saved_it_names_that_one(): void {
		$this->graphics->uneditable = array( GraphicType::Png );
		$result                     = $this->health()->editor();
		self::assertSame( 'critical', $result['status'] );
		self::assertSame( '<p>No image editor on this site can save a PNG image, so a shopper who uploads one as their own graphic is refused every time.</p>', $result['description'] );
		self::assertSame( array( GraphicType::Png ), UnsavedTypes::of( $this->graphics ) );
	}
}
