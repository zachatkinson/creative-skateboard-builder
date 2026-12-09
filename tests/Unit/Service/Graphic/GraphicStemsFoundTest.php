<?php
/**
 * GraphicStemsFound.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicStemsFound;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * A4's audit, Routes F7 (D-2700): which stored names are a record's stem, and every name kept where nothing can say.
 */
final class GraphicStemsFoundTest extends TestCase {

	private InMemoryGraphics $graphics;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		foreach ( array( 'a1', 'b2' ) as $mark ) {
			$token                              = str_repeat( $mark, 16 );
			$this->graphics->records[ $token ] = new Graphic( $token, 'user:1', GraphicType::Png, 10, 10, 5, new DateTimeImmutable( '@0' ), 0 );
		}
	}

	public function test_the_names_that_are_a_records_stem_are_found_and_no_others_in_one_ask(): void {
		$stem = (string) $this->graphics->stem( str_repeat( 'b2', 16 ) );
		$none = str_repeat( 'c3', 16 );
		self::assertSame( array( $stem ), GraphicStemsFound::of( $this->graphics, array( $none, $stem ) ) );
		self::assertSame( array(), GraphicStemsFound::of( $this->graphics, array( $none ) ) );
		self::assertSame( 2, $this->graphics->stemQueries, 'one ask each, however many records (D-2706)' );
	}

	public function test_no_name_asks_nothing(): void {
		self::assertSame( array(), GraphicStemsFound::of( $this->graphics, array() ) );
		self::assertSame( 0, $this->graphics->stemQueries );
	}

	// As 1.9.0's records loaded in the request that updates the plugin (D-1351).
	public function test_every_name_is_kept_where_the_records_cant_say(): void {
		$names = array( str_repeat( 'c3', 16 ) );
		self::assertSame( $names, GraphicStemsFound::of( $this->createStub( GraphicStore::class ), $names ) );
		self::assertSame( 0, $this->graphics->stemQueries );
	}

	public function test_the_key_holds_where_the_folder_cant_say_and_as_the_folder_says(): void {
		self::assertTrue( GraphicStemsFound::keyHolds( $this->createStub( GraphicFiles::class ) ), 'a folder of 1.9.0\'s' );
		self::assertTrue( GraphicStemsFound::keyHolds( $this->graphics ) );
		$this->graphics->keyHeld = false;
		self::assertFalse( GraphicStemsFound::keyHolds( $this->graphics ) );
	}
}
