<?php
/**
 * Work done in one place: the editor's choice, the graphics routes' guard and the graphics' query.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * A4's audit, Routes F8 (D-2698): copies too small for jscpd, each written once. Read from the code's tokens, so a
 * comment that names one is not counted.
 */
final class OneHomeTest extends TestCase {

	/**
	 * Each piece of code, and the one file that may hold it.
	 *
	 * @return iterable<string, array{string, string}>
	 */
	public static function homes(): iterable {
		yield 'the editor WordPress would save with' => array( '_wp_image_editor_choose', 'src/Adapter/ChosenEditor.php' );
		yield 'the graphics routes\' guard' => array( "'graphic_route_'", 'src/Rest/GraphicGuard.php' );
		yield 'the graphics\' query' => array( 'WP_Query', 'src/Adapter/GraphicPosts.php|src/Adapter/PostGraphics.php' );
		// #294's lane audit, 2 and 3 (D-2733): a type's format name, beside the two adapters that ask Imagick for its own
		// format names and the print file's type, a translated choice of the setting's; and the adding of a direct Site
		// Health test.
		yield 'a type\'s format name' => array( "'JPEG'", 'src/Domain/Graphic/TypeName.php|src/Adapter/PictureRaster.php|src/Adapter/PhotoGrid.php|src/Admin/Settings/PrintTermFields.php' );
		yield 'a direct Site Health test, added' => array( "'direct'", 'src/Health/DirectTests.php' );
	}

	#[DataProvider( 'homes' )]
	public function test_it_is_written_in_one_place( string $code, string $home ): void {
		$found = array();
		$root  = dirname( __DIR__, 3 ) . '/';
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . 'src' ) ) as $file ) {
			if ( ! str_ends_with( (string) $file, '.php' ) ) {
				continue;
			}
			$path = substr( (string) $file, strlen( $root ) );
			if ( 'WP_Query' === $code && ! str_contains( (string) file_get_contents( (string) $file ), 'GraphicKeys::POST_TYPE' ) ) {
				continue;
			}
			foreach ( \PhpToken::tokenize( (string) file_get_contents( (string) $file ) ) as $token ) {
				if ( ! $token->isIgnorable() && $code === $token->text ) {
					$found[ $path ] = true;
				}
			}
		}
		$found = array_keys( $found );
		sort( $found );
		$homes = explode( '|', $home );
		sort( $homes );
		self::assertSame( $homes, $found );
	}
}
