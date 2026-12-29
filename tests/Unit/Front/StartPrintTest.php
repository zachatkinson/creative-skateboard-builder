<?php
/**
 * What the start button prints on a product's page.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\StartPrint;
use CreativeBranding\SkateboardBuilder\Support\Inline;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-3647: the three methods `StartButton` registers in place of its closures (NF-6, D-3645), each with the shims'
 * WordPress. Where the page has a button and when is StartButtonTest's, in WordPress.
 */
#[CoversClass( StartPrint::class )]
final class StartPrintTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_style_calls'], $GLOBALS['cbuild_test_script_calls'] );
	}

	public function test_a_product_with_no_variations_prints_the_link_and_the_script_that_matches_it(): void {
		$printed = $this->button( new StartPrint( 'https://shop.example.com/build/?cbuild[a]=1&cbuild[b]=2', 'Build a "complete"', array() ) );

		self::assertSame(
			'<p class="cbuild-start"><a class="button wp-element-button cbuild-start__link" href="https://shop.example.com/build/?cbuild%5Ba%5D=1&#038;cbuild%5Bb%5D=2" rel="nofollow">Build a &quot;complete&quot;</a></p>'
			. '<script>' . Inline::text( Inline::START_MATCH ) . '</script>',
			$printed
		);
	}

	public function test_a_variable_product_carries_each_variations_address_made_safe_for_the_script_that_follows(): void {
		$printed = $this->button( new StartPrint( 'https://shop.example.com/build/?p=1&q=2', 'Build', array( 7 => 'https://shop.example.com/build/?p=7&q=a b', 8 => 'javascript:alert(1)' ) ) );

		self::assertSame(
			'<p class="cbuild-start"><a class="button wp-element-button cbuild-start__link" href="https://shop.example.com/build/?p=1&#038;q=2" rel="nofollow" data-cbuild-start="https://shop.example.com/build/?p=1&#038;q=2" data-cbuild-starts="{&quot;7&quot;:&quot;https:\/\/shop.example.com\/build\/?p=7&amp;q=a%20b&quot;,&quot;8&quot;:&quot;&quot;}">Build</a></p>'
			. '<script>' . Inline::text( Inline::START_MATCH ) . '</script>',
			$printed
		);
	}

	// #419 (D-4122): standing in for Add to cart, it is drawn as WooCommerce draws Add to cart, never with its
	// `single_add_to_cart_button`, and prints no script to match it to an Add to cart the page does not have.
	public function test_standing_in_for_add_to_cart_it_is_the_pages_main_action_with_no_match_script(): void {
		self::assertSame(
			'<p class="cbuild-start"><a class="button alt wp-element-button cbuild-start__link" href="https://shop.example.com/build/" rel="nofollow">Add artwork</a></p>',
			$this->button( new StartPrint( 'https://shop.example.com/build/', 'Add artwork', array(), true ) )
		);
		self::assertSame(
			'<p class="cbuild-start"><a class="button alt wp-element-button cbuild-start__link" href="https://shop.example.com/build/" rel="nofollow" data-cbuild-start="https://shop.example.com/build/" data-cbuild-starts="{&quot;7&quot;:&quot;https:\/\/shop.example.com\/build\/?p=7&quot;}">Add artwork</a></p>',
			$this->button( new StartPrint( 'https://shop.example.com/build/', 'Add artwork', array( 7 => 'https://shop.example.com/build/?p=7' ), true ) )
		);
	}

	public function test_its_rules_go_under_a_handle_with_no_file(): void {
		( new StartPrint( '', '', array() ) )->styles();

		self::assertSame(
			array(
				array( 'register', 'cbuild-start', false, array(), CBUILD_VERSION, 'all' ),
				array( 'inline', 'cbuild-start', Inline::text( Inline::START_STYLES ) ),
				array( 'enqueue', 'cbuild-start' ),
			),
			$GLOBALS['cbuild_test_style_calls']
		);
	}

	public function test_the_script_that_follows_the_variation_goes_after_woocommerces(): void {
		( new StartPrint( '', '', array() ) )->follow();

		self::assertSame( array( array( 'wc-add-to-cart-variation', Inline::text( Inline::START_FOLLOW ), 'after' ) ), $GLOBALS['cbuild_test_script_calls'] );
	}

	/**
	 * What the button prints.
	 *
	 * @param StartPrint $start The start button.
	 */
	private function button( StartPrint $start ): string {
		ob_start();
		$start->button();
		return (string) ob_get_clean();
	}
}
