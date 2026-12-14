<?php
/**
 * The cart's build, the form's build and the shop's session each have one reader.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's COH-9, COH-B4-4 and COH-B5-8 (D-2288): a line's build is read by `LineRoles::build()`, the
 * add-to-cart form's by `PostedBuild`, and WooCommerce's session is started by `ShopSession::started()`; a copy
 * elsewhere is what the audit found drifting.
 */
final class OneReaderTest extends TestCase {

	/**
	 * @param string       $pattern What a copy looks like.
	 * @param list<string> $folders Where to look.
	 * @param string       $home    The one file that may hold it.
	 */
	#[DataProvider( 'readers' )]
	public function test_each_is_read_in_one_place( string $pattern, array $folders, string $home ): void {
		$found = array();
		foreach ( $folders as $folder ) {
			foreach ( SourceCode::files( $folder ) as $path ) {
				if ( 1 === preg_match( $pattern, SourceCode::code( $path ) ) ) {
					$found[] = $path;
				}
			}
		}
		sort( $found );
		self::assertSame( array( $home ), $found );
	}

	/**
	 * @return iterable<string, array{0: string, 1: list<string>, 2: string}>
	 */
	public static function readers(): iterable {
		yield 'a line\'s build' => array( '/Build::read\(\s*is_array\(/', array( 'src/Cart', 'src/Hooks' ), 'src/Cart/LineRoles.php' );
		yield 'the form\'s build' => array( '/\$_POST\[\s*(CartHooks|self)::REQUEST/', array( 'src' ), 'src/Cart/PostedBuild.php' );
		yield 'the shop\'s session' => array( '/initialize_session\(/', array( 'src' ), 'src/Adapter/ShopSession.php' );
	}
}
