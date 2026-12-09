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
		self::assertSame( '<p>Each shopper&#039;s graphic is still found by the name its record keeps, but the clean-up keeps every file in the folder until the key is the folder&#039;s again.</p>', $result['description'] );
		// D-2715: "Use this site's key", a form after the paragraph, posted with its nonce to admin-post.php.
		self::assertSame( '<p>Put back the cbuild_graphic_name_key option from the backup these files came with. If there is none, use this site&#039;s key, and the clean-up starts again.</p><form method="post" action="' . admin_url( 'admin-post.php' ) . '"><input type="hidden" name="action" value="cbuild_graphic_name_key"><input type="hidden" name="_wpnonce" value="' . wp_create_nonce( 'cbuild_graphic_name_key' ) . '"><button type="submit" class="button">Use this site&#039;s key</button></form>', $result['actions'] );
	}
}
