<?php
/**
 * WooCommerce's cart is reached in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * D-1216: `WC()->cart` is null on a request that loaded no cart, so it is read through `Support\ShopCart` alone. The
 * 1.10.0 audit's ALL-F-4 found one read beside it, in `Cart\GraphicCartHooks`; ALL-E11 found a count written twice
 * with only a comment between them (D-2984).
 */
final class OneCartReadTest extends TestCase {

	private const SRC = __DIR__ . '/../../src/';

	public function test_no_class_but_shop_cart_reads_the_cart_from_woocommerce(): void {
		$found = array();
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::SRC, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() || 'ShopCart.php' === $file->getFilename() ) {
				continue;
			}
			// Code alone: a comment may name it.
			$code = '';
			foreach ( \PhpToken::tokenize( (string) file_get_contents( $file->getPathname() ) ) as $token ) {
				$code .= $token->is( array( T_COMMENT, T_DOC_COMMENT ) ) ? '' : $token->text;
			}
			if ( 1 === preg_match( '/WC\(\)\s*->\s*cart\b/', $code ) ) {
				$found[] = substr( $file->getPathname(), strlen( self::SRC ) );
			}
		}
		self::assertSame( array(), $found );
	}

	public function test_a_handover_reads_as_many_graphics_as_an_owners_list_does(): void {
		$most = static fn( string $class ): mixed => ( new \ReflectionClassConstant( $class, 'MOST' ) )->getValue();
		self::assertSame( $most( \CreativeBranding\SkateboardBuilder\Adapter\PostGraphics::class ), $most( \CreativeBranding\SkateboardBuilder\Adapter\PostGraphicHandover::class ) );
	}
}
