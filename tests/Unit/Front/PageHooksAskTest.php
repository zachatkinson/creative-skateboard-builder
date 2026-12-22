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
			'the page\'s post'         => array( 'get_queried_object()', 'src/Front/QueriedKit.php' ),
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

	/**
	 * The 1.11.0 audit's NF-6 (D-3645): PageHooks' rule, for every class of src/. Site Health's registration still
	 * decided in five closures whether the graphics' tests run, and GraphicHooks and StartButton registered closures
	 * of their own. A hook's callback is a named method of the class that owns its job (`array( $this, 'name' )`,
	 * `array( Class::class, 'name' )` or a first-class callable), so each can be found, read and taken off by name.
	 * A filter added and taken off again around one call, by the variable that holds it, is that call's own setting,
	 * not a hook the class registers, and is left out, as is code written into a string for another file.
	 */
	public function test_no_class_of_src_registers_a_closure_on_a_hook(): void {
		$closures = array();
		foreach ( SourceCode::files() as $file ) {
			$code = self::withoutStrings( SourceCode::code( $file ) );
			preg_match_all( '/\badd_(?:action|filter)\s*(\((?:[^()]++|(?1))*\))/', $code, $calls );
			foreach ( $calls[1] as $arguments ) {
				if ( 1 === preg_match( '/\b(?:function|fn)\s*\(/', $arguments ) ) {
					$closures[] = $file . ': ' . self::line( $arguments );
					continue;
				}
				if ( 1 !== preg_match( '/^\(\s*([^,]+),\s*(\$\w+)\s*[,)]/', $arguments, $by ) ) {
					continue;
				}
				$held  = preg_quote( $by[2], '/' );
				$taken = 1 === preg_match( '/\bremove_(?:action|filter)\(\s*' . preg_quote( trim( $by[1] ), '/' ) . '\s*,\s*' . $held . '\b/', $code );
				if ( ! $taken && 1 === preg_match( '/' . $held . '\s*=\s*(?:static\s+)?(?:function|fn)\s*\(/', $code ) ) {
					$closures[] = $file . ': ' . self::line( $arguments );
				}
			}
		}
		self::assertSame( array(), $closures, 'A hook\'s callback is a named method of the class that owns its job, not a closure (CLAUDE.md: hooks call services and hold no logic; D-3626, D-3645).' );
	}

	/**
	 * Code with each string literal emptied, so code written into a string for another file is not read as this one's.
	 *
	 * @param string $code The code.
	 */
	private static function withoutStrings( string $code ): string {
		$kept = '';
		foreach ( token_get_all( $code ) as $token ) {
			if ( is_array( $token ) && in_array( $token[0], array( T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE ), true ) ) {
				$kept .= "''";
				continue;
			}
			$kept .= is_array( $token ) ? $token[1] : $token;
		}
		return $kept;
	}

	/**
	 * A call's arguments on one line, cut short.
	 *
	 * @param string $arguments The arguments.
	 */
	private static function line( string $arguments ): string {
		return substr( (string) preg_replace( '/\s+/', ' ', $arguments ), 0, 90 );
	}
}
