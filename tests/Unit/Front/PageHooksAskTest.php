<?php
/**
 * The page's hooks ask the classes that order the modules and title the page, and hold no rule of their own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-15 (D-3547): `PageHooks::storeFirst()` reordered the page's module queue and `title()`
 * worked out the page's title, inside the class that registers the hooks. CLAUDE.md: hooks call services and hold no
 * logic. `ModuleOrder` and `StepTitle` hold that work, and the hooks call them. The after-fixes review's AP-1 (D-3626):
 * `kitLayout()` still took WooCommerce's actions off the page and registered two closures, and `template()` and
 * `hierarchy()` held the kit template's registration and order. `KitPageLayout` and `KitTemplate` hold them, and the
 * hooks register named methods alone.
 */
final class PageHooksAskTest extends TestCase {

	/**
	 * What only the two classes may hold, and which.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function rules(): array {
		return array(
			'the module queue read'    => array( 'wp_script_modules()', 'src/Front/ModuleOrder.php' ),
			'a module put again'       => array( 'wp_enqueue_script_module(', 'src/Front/ModuleOrder.php' ),
			'the page\'s post'         => array( 'get_queried_object()', 'src/Front/StepTitle.php' ),
			'the title\'s own pattern' => array( 'PageTitle::around(', 'src/Front/StepTitle.php' ),
			'WooCommerce\'s parts taken off' => array( 'remove_action(', 'src/Front/KitPageLayout.php' ),
			'the kit page\'s body class'   => array( "'body_class'", 'src/Front/KitPageLayout.php' ),
			'the kit\'s price filtered'    => array( "'woocommerce_get_price_html'", 'src/Front/KitPageLayout.php' ),
			'the kit page\'s own rules'    => array( 'wp_add_inline_style(', 'src/Front/KitPageLayout.php' ),
			'the kit template registered'  => array( 'register_block_template(', 'src/Front/KitTemplate.php' ),
			'the kit template\'s markup'   => array( 'templates/block/kit.php', 'src/Front/KitTemplate.php' ),
		);
	}

	#[DataProvider( 'rules' )]
	public function test_the_hooks_call_the_class_that_holds_it( string $rule, string $home ): void {
		self::assertStringNotContainsString( $rule, SourceCode::code( 'src/Front/PageHooks.php' ) );
		self::assertStringContainsString( $rule, SourceCode::code( $home ) );
	}

	public function test_the_hooks_register_named_methods_and_no_closure(): void {
		self::assertSame( 0, preg_match( '/\bfunction\s*\(|\bfn\s*\(/', SourceCode::code( 'src/Front/PageHooks.php' ) ) );
	}
}
