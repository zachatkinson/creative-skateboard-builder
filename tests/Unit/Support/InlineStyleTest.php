<?php
/**
 * Rules printed inline on a handle with no file, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\InlineStyle;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's FRT-202: the three calls were written out in seven places, beside the admin's helper. It
 * covers the calls and where they are written; which page asks for which rules is each caller's own test.
 */
#[CoversClass( InlineStyle::class )]
final class InlineStyleTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_style_calls'] );
		parent::tearDown();
	}

	public function test_the_handle_is_registered_with_no_file_given_the_rules_and_enqueued(): void {
		InlineStyle::add( 'cbuild-test', '.a{color:red}' );
		InlineStyle::add( 'cbuild-after', '.b{}', array( 'cbuild-test' ) );
		self::assertSame(
			array(
				array( 'register', 'cbuild-test', false, array(), CBUILD_VERSION, 'all' ),
				array( 'inline', 'cbuild-test', '.a{color:red}' ),
				array( 'enqueue', 'cbuild-test' ),
				array( 'register', 'cbuild-after', false, array( 'cbuild-test' ), CBUILD_VERSION, 'all' ),
				array( 'inline', 'cbuild-after', '.b{}' ),
				array( 'enqueue', 'cbuild-after' ),
			),
			$GLOBALS['cbuild_test_style_calls'] ?? null
		);
	}

	/**
	 * The ticket page's template prints its styles, so it registers without enqueueing; the carts' lines register once
	 * for both carts and enqueue each time.
	 */
	public function test_a_handle_with_no_file_is_registered_here_alone_but_where_the_calls_differ(): void {
		self::assertSame( array( 'Cart/CartAssets.php', 'Order/TicketPage.php', 'Support/InlineStyle.php' ), SourceCode::matching( '/wp_register_style\(\s*[^,]+,\s*false\s*,/' ) );
	}
}
