<?php
/**
 * The page's own title, read while the builder's hook stands aside.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\OwnTitle;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 audit's SPEC-16, the 1.6.0 audit's S3-32 (D-1799): whether the page's own title is being read was a
 * static flag on `PageTitle`. It is the state of one object the page's hooks share.
 */
final class OwnTitleTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_document_title'] );
		parent::tearDown();
	}

	public function test_the_title_is_read_as_text_with_the_object_asking_only_while_it_reads(): void {
		$own   = new OwnTitle();
		$other = new OwnTitle();
		$seen  = array();
		$GLOBALS['cbuild_test_document_title'] = static function () use ( $own, $other, &$seen ): string {
			$seen = array( $own->asking(), $other->asking() );
			return 'Build a complete &#8211; <b>Shop</b>';
		};
		self::assertFalse( $own->asking() );
		self::assertSame( 'Build a complete – Shop', $own->read() );
		self::assertSame( array( true, false ), $seen, 'the one reading asks; another object does not' );
		self::assertFalse( $own->asking(), 'and stops once it has read' );
	}

	public function test_quotes_and_the_entities_of_html5_in_the_title_read_as_their_characters(): void {
		$GLOBALS['cbuild_test_document_title'] = static fn(): string => 'Tom&#039;s &quot;Park&quot; &apos;Shop&apos;';
		self::assertSame( 'Tom\'s "Park" \'Shop\'', ( new OwnTitle() )->read() );
	}

	public function test_a_title_that_fails_still_ends_the_asking(): void {
		$own = new OwnTitle();
		$GLOBALS['cbuild_test_document_title'] = static fn(): string => throw new \RuntimeException( 'a theme\'s filter failed' );
		try {
			$own->read();
		} catch ( \RuntimeException ) {
			self::assertFalse( $own->asking() );
			return;
		}
		self::fail( 'the failure is not caught' );
	}

	// S11-14: the kit has one name, the product type's, in the Site Editor's template list too.
	public function test_the_kit_template_is_named_as_the_product_type_is(): void {
		$root = dirname( __DIR__, 3 );
		preg_match( "/PRODUCT_TYPE_KIT \\] = __\\( '([^']+)'/", (string) file_get_contents( $root . '/src/Hooks/KitHooks.php' ), $type );
		preg_match( "/'title'\\s+=> __\\( '([^']+)'/", (string) file_get_contents( $root . '/src/Front/KitTemplate.php' ), $template );
		self::assertSame( 'Builder kit', $type[1] ?? null );
		self::assertSame( $type[1] ?? null, $template[1] ?? null );
	}
}
