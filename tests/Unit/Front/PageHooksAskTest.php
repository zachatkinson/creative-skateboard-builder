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
 * logic. `ModuleOrder` and `StepTitle` hold that work, and the hooks call them.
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
		);
	}

	#[DataProvider( 'rules' )]
	public function test_the_hooks_call_the_class_that_holds_it( string $rule, string $home ): void {
		self::assertStringNotContainsString( $rule, SourceCode::code( 'src/Front/PageHooks.php' ) );
		self::assertStringContainsString( $rule, SourceCode::code( $home ) );
	}
}
