<?php
/**
 * NameKeyHealth.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\NameKeyHealth;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A4's lane audit, F2 and F3 (D-2705): Site Health says, critical, where the key shoppers' graphics are named by is
 * missing or not the one the folder's files were stored under, since those files can't be read, and good where it is.
 */
#[CoversClass( NameKeyHealth::class )]
final class NameKeyHealthTest extends TestCase {

	private InMemoryGraphics $graphics;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
	}

	private function health( ?GraphicFiles $files = null ): NameKeyHealth {
		$files ??= $this->graphics;
		return new NameKeyHealth( static fn(): GraphicFiles => $files );
	}

	public function test_the_test_is_added_to_the_direct_ones(): void {
		$health = $this->health();
		$tests  = $health->tests( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ) ) );
		self::assertIsArray( $tests );
		self::assertSame( array( 'theirs', 'cbuild_graphic_name_key' ), array_keys( $tests['direct'] ) );
		self::assertSame( array( $health, 'key' ), $tests['direct']['cbuild_graphic_name_key']['test'] );
		self::assertSame( 'The key shoppers\' graphics are named by', $tests['direct']['cbuild_graphic_name_key']['label'] );
		self::assertSame( array( 'direct' => array( 'cbuild_graphic_name_key' => $tests['direct']['cbuild_graphic_name_key'] ) ), $health->tests( array() ) );
		self::assertSame( 'not tests', $health->tests( 'not tests' ) );
	}

	public function test_where_the_key_holds_it_is_good(): void {
		$result = $this->health()->key();
		self::assertSame( array( 'good', 'cbuild_graphic_name_key', 'blue' ), array( $result['status'], $result['test'], $result['badge']['color'] ) );
		self::assertSame( 'Shoppers\' graphics are named by the site\'s key', $result['label'] );
		self::assertSame( '', $result['actions'] );
	}

	public function test_where_the_key_is_missing_or_changed_it_is_critical_and_says_what_to_do(): void {
		$this->graphics->keyHeld = false;
		$result                  = $this->health()->key();
		self::assertSame( array( 'critical', 'red' ), array( $result['status'], $result['badge']['color'] ) );
		self::assertSame( 'The key shoppers\' graphics are named by is missing or has changed', $result['label'] );
		self::assertSame( '<p>Files of shoppers&#039; graphics stored before the change can&#039;t be read, so an order&#039;s print file can&#039;t be made from them, and the clean-up keeps every file it can&#039;t match to a graphic.</p>', $result['description'] );
		self::assertSame( '<p>Put back the cbuild_graphic_name_key option from the backup these files came with.</p>', $result['actions'] );
	}
}
