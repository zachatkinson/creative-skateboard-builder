<?php
/**
 * A sentence the shopper's pages, the cart, the order or the routes say is written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-3 (D-3544), under D-1085's rule that a message with two homes is a should-fix: "The
 * builder cannot read this kit's settings…" was written in the Catalogue check's finding and again on the builder's
 * page, "A part has changed since you saved it…" and "The shop no longer sells this kit." in the compare view and again
 * in My builds' template, and the sweep found four more ("The build is back in My builds.", "No %1$s decks match
 * %2$s.", "Nothing is chosen yet." and the unpaid refusal's state). A translated sentence of three words or more is
 * written in the code once where any of its homes is in the shopper's pages, the cart, the order, the routes, the
 * words or their templates; the admin's and Site Health's are `SentencesOnceTest`'s. A label of a word or two, such as
 * a column's heading, may repeat.
 */
final class OneHomeSentencesTest extends TestCase {

	private const OURS = '#^(?:src/(?:Front|Order|Cart|Rest|Words)/|templates/(?:builder|account)/|templates/admin/order-graphic\.php$)#';

	public function test_each_sentence_is_written_once(): void {
		$homes = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $file ) {
				preg_match_all( "/\\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e|_x|_n)\\(\\s*('(?:[^'\\\\]|\\\\.)*\\.')/", SourceCode::code( $file ), $found );
				foreach ( $found[1] as $sentence ) {
					if ( str_word_count( $sentence ) >= 3 ) {
						$homes[ $sentence ][] = $file;
					}
				}
			}
		}
		$twice = array();
		foreach ( $homes as $sentence => $files ) {
			if ( count( $files ) > 1 && array() !== preg_grep( self::OURS, $files ) ) {
				$twice[] = $sentence . ': ' . implode( ', ', $files );
			}
		}
		self::assertSame( array(), $twice );
	}
}
