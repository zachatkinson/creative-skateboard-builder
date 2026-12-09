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

	public function test_the_names_that_are_a_records_stem_are_found_and_no_others(): void {
		$stem = (string) $this->graphics->stem( str_repeat( 'b2', 16 ) );
		$none = str_repeat( 'c3', 16 );
		self::assertSame( array( $stem ), GraphicStemsFound::of( $this->graphics, $this->graphics, array( $none, $stem ) ) );
		self::assertSame( array(), GraphicStemsFound::of( $this->graphics, $this->graphics, array( $none ) ) );
		self::assertSame( 4, $this->graphics->tokenReads, 'a name that is no record\'s reads every record, each time' );
	}

	public function test_no_name_asks_nothing(): void {
		self::assertSame( array(), GraphicStemsFound::of( $this->graphics, $this->graphics, array() ) );
		self::assertSame( 0, $this->graphics->tokenReads );
	}

	public function test_every_name_is_kept_where_the_site_has_no_key(): void {
		$this->graphics->nameKey = null;
		$names                   = array( str_repeat( 'c3', 16 ), str_repeat( 'd4', 16 ) );
		self::assertSame( $names, GraphicStemsFound::of( $this->graphics, $this->graphics, $names ) );
	}

	// As 1.9.0's records or folder loaded in the request that updates the plugin (D-1351).
	public function test_every_name_is_kept_where_the_records_or_the_folder_cant_say(): void {
		$names = array( str_repeat( 'c3', 16 ) );
		self::assertSame( $names, GraphicStemsFound::of( $this->createStub( GraphicStore::class ), $this->graphics, $names ) );
		self::assertSame( $names, GraphicStemsFound::of( $this->graphics, $this->createStub( GraphicFiles::class ), $names ) );
		self::assertSame( 0, $this->graphics->tokenReads );
	}
}
