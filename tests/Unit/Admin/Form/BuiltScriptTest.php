<?php
/**
 * A script's build, as the build wrote it beside the script.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\BuiltScript;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-35 (D-1236): one reader of the build's `.asset.php` files, for the admin kit, Part specs and
 * the cart, and the build's dependencies kept where the page needs more.
 */
#[CoversClass( BuiltScript::class )]
final class BuiltScriptTest extends TestCase {

	private string $dir;

	protected function setUp(): void {
		$this->dir = sys_get_temp_dir() . '/cbuild-built-' . bin2hex( random_bytes( 4 ) ) . '/';
		mkdir( $this->dir . 'build', 0777, true );
	}

	protected function tearDown(): void {
		foreach ( (array) glob( $this->dir . 'build/*' ) as $file ) {
			unlink( (string) $file );
		}
		rmdir( $this->dir . 'build' );
		rmdir( $this->dir );
	}

	private function write( string $name, string $php ): void {
		file_put_contents( $this->dir . 'build/' . $name . '.asset.php', '<?php return ' . $php . ';' );
	}

	public function test_a_build_gives_its_dependencies_and_version_and_none_is_null(): void {
		$this->write( 'one', "array( 'dependencies' => array( 'wp-data', '', 3, 'wp-hooks' ), 'version' => 'abc' )" );
		self::assertSame(
			array(
				'path'         => 'build/one',
				'dependencies' => array( 'wp-data', 'wp-hooks' ),
				'version'      => 'abc',
			),
			BuiltScript::read( 'build/one', $this->dir ),
			'only handles that are words'
		);
		self::assertNull( BuiltScript::read( 'build/none', $this->dir ), 'a checkout that never built it' );
	}

	public function test_a_build_with_no_version_or_no_list_says_so(): void {
		$this->write( 'bare', "array( 'version' => 7 )" );
		self::assertSame(
			array(
				'path'         => 'build/bare',
				'dependencies' => array(),
				'version'      => false,
			),
			BuiltScript::read( 'build/bare', $this->dir )
		);
		$this->write( 'odd', "'not a build'" );
		self::assertSame( array(), BuiltScript::read( 'build/odd', $this->dir )['dependencies'] ?? null );
		$this->write( 'flat', "array( 'dependencies' => 'wp-data', 'version' => 'v' )" );
		self::assertSame( array(), BuiltScript::read( 'build/flat', $this->dir )['dependencies'] ?? null );
		$this->write( 'object', "new \\ArrayObject( array( 'version' => 'v' ) )" );
		self::assertFalse( BuiltScript::read( 'build/object', $this->dir )['version'] ?? null, 'only a list the build wrote' );
	}

	public function test_the_page_needs_the_builds_dependencies_and_its_own_each_once(): void {
		self::assertSame( array( 'wp-data', 'wp-hooks', 'jquery' ), BuiltScript::needs( array( 'dependencies' => array( 'wp-data', 'wp-hooks' ) ), array( 'wp-hooks', 'jquery' ) ) );
	}
}
