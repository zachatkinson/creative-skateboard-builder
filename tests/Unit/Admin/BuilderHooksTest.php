<?php
/**
 * WooCommerce > Builder's header styles.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuilderHooks;
use CreativeBranding\SkateboardBuilder\Admin\InlineStyles;
use PHPUnit\Framework\TestCase;

/**
 * D-1020: the header's rules load under the plugin's own handle with no file, after core's design tokens where
 * WordPress registers `wp-theme` (7.1 on), and alone where it does not (7.0), each token with core's value beside it.
 */
final class BuilderHooksTest extends TestCase {

	// Cleared before as well as after, so a record a test reads exactly holds its own calls alone (ALL-K-5).
	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_styles'], $GLOBALS['cbuild_test_style_calls'], $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_added_filters'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_styles'], $GLOBALS['cbuild_test_style_calls'], $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_added_filters'] );
	}

	/**
	 * Each callback added to a hook, with its priority and its arguments, by the hooks' method it calls.
	 *
	 * @param string $hook The hook.
	 * @return list<array{string, int, int}>
	 */
	private static function added( string $hook ): array {
		$all = array_merge( $GLOBALS['cbuild_test_added_filters'][ $hook ] ?? array(), $GLOBALS['cbuild_test_actions'][ $hook ] ?? array() );
		return array_map( static fn( array $one ): array => array( is_array( $one[0] ) ? (string) $one[0][1] : '', $one[1], $one[2] ), $all );
	}

	/**
	 * #391: from the 1.14.0 audit's A-6 (D-4142) the lists' filters and Home's task are hookables of their own, so the
	 * page's hooks add none of them.
	 */
	public function test_the_pages_hooks_add_no_list_filter_and_no_task(): void {
		$never = static function (): never {
			throw new \LogicException( 'No screen is drawn here.' );
		};
		( new BuilderHooks( $never, $never, $never ) )->register();
		self::assertSame( array(), $GLOBALS['cbuild_test_added_filters'] ?? array() );
		self::assertSame( array(), self::added( 'init' ) );
		self::assertNotSame( array(), self::added( 'admin_menu' ), 'the page itself, as before' );
	}

	/**
	 * The calls styles() made.
	 *
	 * @return list<array<int, mixed>>
	 */
	private static function styled(): array {
		$GLOBALS['cbuild_test_style_calls'] = array();
		BuilderHooks::styles();
		return $GLOBALS['cbuild_test_style_calls'];
	}

	public function test_the_header_loads_after_cores_tokens_where_wordpress_registers_them(): void {
		$GLOBALS['cbuild_test_styles'] = array( 'wp-theme' );
		$calls                         = self::styled();
		self::assertSame( array( 'register', 'cbuild-builder', false, array( 'wp-theme' ), CBUILD_VERSION, 'all' ), $calls[0] );
		self::assertSame( array( 'inline', 'cbuild-builder' ), array_slice( $calls[1], 0, 2 ) );
		self::assertSame( array( 'enqueue', 'cbuild-builder' ), $calls[2] );
		self::assertCount( 3, $calls );
	}

	public function test_the_header_loads_alone_where_wordpress_has_no_tokens_as_on_7_0(): void {
		$GLOBALS['cbuild_test_styles'] = array( 'wp-components' );
		self::assertSame( array(), self::styled()[0][3] );
	}

	public function test_the_rules_draw_the_band_the_tabs_on_one_line_and_each_token_with_cores_value(): void {
		self::assertSame( 'cbuild-builder', BuilderHooks::STYLE );
		self::assertSame( array( 'inline', 'cbuild-builder', '' ), self::styled()[1], 'the built sheet, which a unit run has not built' );
		// The source, as the build writes it to one line: no comments, and no space beside a brace, a colon, a semicolon or a comma.
		$source = (string) file_get_contents( __DIR__ . '/../../../assets/src/inline/' . InlineStyles::HEADER );
		$rules  = (string) preg_replace( array( '#/\*.*?\*/#s', '/\s*([{};:,])\s*/', '/;}/', '/\s+/' ), array( '', '$1', '}', ' ' ), $source );
		foreach ( array(
			'.cbuild-header{margin-block:-10px 16px;margin-inline:-22px -20px;background:var(--wpds-color-background-surface-neutral-strong,#fff);border-block-end:1px solid var(--wpds-color-stroke-surface-neutral,#dcdcde)}',
			'.cbuild-header__bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 24px;padding:16px 24px}',
			'.wrap .cbuild-header__title{padding:0;font-size:var(--wpds-typography-font-size-lg,15px);font-weight:600;line-height:20px}',
			'.cbuild-header__subtitle{margin:4px 0 0;color:var(--wpds-color-foreground-content-neutral-weak,#707070)}',
			'.cbuild-tabs{display:flex;gap:16px;overflow-x:auto;white-space:nowrap;padding:0 24px}',
			'.cbuild-tabs [aria-current]{border-color:var(--wp-admin-theme-color,#3858e9)}',
			'@media (max-width:782px){.cbuild-header{margin-inline:-10px -12px}.cbuild-header__bar,.cbuild-tabs{padding-inline:16px}}',
		) as $rule ) {
			self::assertStringContainsString( $rule, $rules );
		}
		self::assertLessThan( 1200, strlen( $rules ), 'small, inline on three pages' );
		self::assertDoesNotMatchRegularExpression( '/(?<![-\w])(left|right)\s*:|margin-(left|right)|padding-(left|right)/', $rules, 'logical properties, so a right-to-left page is mirrored' );
	}

	/**
	 * TEST-1 (D-2140): the screen's four tabs, each an address on the Builder's page, Overview first with no tab named,
	 * and the one shown marked.
	 */
	public function test_the_tabs_lead_to_the_builders_page_and_mark_the_one_shown(): void {
		self::assertSame(
			array(
				array(
					'label'   => 'Overview',
					'url'     => 'https://shop.test/wp-admin/admin.php?page=cbuild',
					'current' => false,
				),
				array(
					'label'   => 'Spec tables',
					'url'     => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=tables',
					'current' => false,
				),
				array(
					'label'   => 'Import and export',
					'url'     => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=import',
					'current' => true,
				),
				array(
					'label'   => 'Catalogue check',
					'url'     => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=check',
					'current' => false,
				),
			),
			BuilderHooks::tabs( BuilderHooks::TAB_IMPORT )
		);
		// From 1.14.0 the Overview first, at the page's own address (#391, D-4073).
		self::assertSame( array( true, false, false, false ), array_column( BuilderHooks::tabs( '' ), 'current' ) );
		self::assertSame( array( false, true, false, false ), array_column( BuilderHooks::tabs( 'tables' ), 'current' ) );
		self::assertSame( array( false, false, false, true ), array_column( BuilderHooks::tabs( 'check' ), 'current' ) );
	}
}
