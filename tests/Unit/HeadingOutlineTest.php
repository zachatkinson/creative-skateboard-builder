<?php
/**
 * The headings each page of the builder draws go down one level at a time.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 audit's UX-9 and UX-10 (D-1803): the error summary's h3 came before the step's h2, and the Catalogue
 * check's lists were h3s under the page's h1 (WCAG 1.3.1; axe's heading-order). Read from the templates as the page
 * puts them together, each `require __DIR__` in its place: under the page's h1, whether the theme's or the builder's,
 * no heading is more than one level below the one before it. A heading with `role="none"` is no heading (D-1290), and
 * one in a `<dialog>` heads the dialog alone.
 */
final class HeadingOutlineTest extends TestCase {

	/**
	 * The pages: the builder, and each admin screen under the builder's header.
	 *
	 * @return iterable<string, array{string}>
	 */
	public static function pages(): iterable {
		$root = dirname( __DIR__, 2 ) . '/templates';
		yield 'builder/builder.php' => array( $root . '/builder/builder.php' );
		foreach ( glob( $root . '/admin/*.php' ) ?: array() as $file ) {
			if ( str_contains( (string) file_get_contents( $file ), "require __DIR__ . '/builder-header.php'" ) ) {
				yield 'admin/' . basename( $file ) => array( $file );
			}
		}
	}

	#[DataProvider( 'pages' )]
	public function test_no_heading_skips_a_level( string $page ): void {
		$skips    = array();
		$previous = array( 1, 'the page\'s h1' );
		foreach ( self::outline( $page ) as list( $level, $where ) ) {
			if ( $level > $previous[0] + 1 ) {
				$skips[] = "h{$level} at {$where}, after h{$previous[0]} at {$previous[1]}";
			}
			$previous = array( $level, $where );
		}
		self::assertSame( array(), $skips );
	}

	/**
	 * The headings a template draws, its included templates' in their places.
	 *
	 * @param string $file The template.
	 * @return list<array{int, string}>
	 */
	private static function outline( string $file ): array {
		$source = (string) file_get_contents( $file );
		preg_match_all( "#require __DIR__ \\. '/([a-z0-9-]+\\.php)'|<(/?)dialog\\b|<h([1-6])\\b([^>]*)>#", $source, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL );
		$headings = array();
		$dialog   = 0;
		foreach ( $found as $one ) {
			if ( null !== $one[1][0] ) {
				array_push( $headings, ...( 0 === $dialog ? self::outline( dirname( $file ) . '/' . $one[1][0] ) : array() ) );
				continue;
			}
			if ( null !== $one[2][0] ) {
				$dialog += '/' === $one[2][0] ? -1 : 1;
				continue;
			}
			if ( 0 < $dialog || str_contains( (string) $one[4][0], 'role="none"' ) ) {
				continue;
			}
			$headings[] = array( (int) $one[3][0], basename( $file ) . ':' . ( substr_count( substr( $source, 0, (int) $one[0][1] ), "\n" ) + 1 ) );
		}
		return $headings;
	}
}
