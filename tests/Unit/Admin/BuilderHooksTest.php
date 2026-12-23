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
use CreativeBranding\SkateboardBuilder\Admin\Overview\Links;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\MarkedOrders;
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
	 * The hooks with the lists' filters built by a closure that counts its calls.
	 *
	 * @param int $built How many times the lists were built.
	 */
	private function withLists( int &$built ): BuilderHooks {
		$never = static function (): never {
			throw new \LogicException( 'No screen is drawn here.' );
		};
		$setup = new SetupState( $this->createStub( Kits::class ), $this->createStub( GraphicDecks::class ), $this->createStub( CheckRuns::class ), $this->createStub( ShopStanding::class ) );
		$standing = $this->createStub( ShopStanding::class );
		return new BuilderHooks(
			$never,
			$never,
			$never,
			null,
			static function () use ( &$built, $setup, $standing ): Links {
				++$built;
				return new Links( new MarkedOrders(), $setup, $standing );
			}
		);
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
	 * #391 (D-4066, D-4070): the Orders list's views with HPOS on and off, its HPOS query, the posts lists' query after
	 * WooCommerce's own, and WooCommerce Home's task after its lists are made; none where 1.13.0's container built them.
	 */
	public function test_the_lists_hooks_are_added_where_the_lists_are_given_and_none_where_not(): void {
		$built = 0;
		$this->withLists( $built )->register();
		foreach ( array( 'views_woocommerce_page_wc-orders', 'views_admin_page_wc-orders', 'views_edit-shop_order' ) as $views ) {
			self::assertSame( array( array( 'views', 20, 1 ) ), self::added( $views ), $views );
		}
		self::assertSame( array( array( 'orders', 20, 1 ) ), self::added( 'woocommerce_shop_order_list_table_prepare_items_query_args' ) );
		self::assertSame( array( array( 'request', 20, 1 ) ), self::added( 'request' ) );
		self::assertSame( array( array( 'decks', 20, 1 ) ), self::added( 'views_edit-product' ) );
		self::assertSame( array( array( 'task', 20, 0 ) ), self::added( 'init' ) );
		self::assertSame( 0, $built, 'the lists are built only when a hook runs' );

		unset( $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_added_filters'] );
		$never = static function (): never {
			throw new \LogicException( 'No screen is drawn here.' );
		};
		( new BuilderHooks( $never, $never, $never ) )->register();
		self::assertSame( array(), $GLOBALS['cbuild_test_added_filters'] ?? array() );
		self::assertSame( array(), self::added( 'init' ) );
		self::assertNotSame( array(), self::added( 'admin_menu' ), 'the page itself, as before' );
	}

	/**
	 * D-4111: on a REST request the hooks are built at `rest_api_init`, once `init` has run, so the task is added at
	 * once, before WooCommerce's tasks route reads the lists, not on an `init` that will not come again.
	 */
	public function test_built_after_init_the_task_is_added_at_once(): void {
		$GLOBALS['cbuild_test_did']['init'] = 1;
		try {
			$built = 0;
			$this->withLists( $built )->register();
			self::assertSame( array(), self::added( 'init' ) );
			self::assertSame( 1, $built, 'the lists asked for the task straight away' );
			self::assertSame( array( array( 'decks', 20, 1 ) ), self::added( 'views_edit-product' ), 'the lists\' filters as before' );
		} finally {
			unset( $GLOBALS['cbuild_test_did'], $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_added_filters'] );
		}
	}

	public function test_each_list_hook_hands_its_value_to_the_lists_once_and_passes_it_on_where_there_are_none(): void {
		$built = 0;
		$hooks = $this->withLists( $built );
		// No graphic waits, the query is not one the view asked for, and WooCommerce has no task lists here: each
		// value comes back as it went, but only through the lists.
		self::assertSame( array( 'all' => 'All' ), $hooks->views( array( 'all' => 'All' ) ) );
		self::assertSame( 1, $built );
		self::assertSame( 'args', $hooks->orders( 'args' ) );
		self::assertSame( 2, $built );
		self::assertSame( 'vars', $hooks->request( 'vars' ) );
		self::assertSame( 3, $built );
		$hooks->task();
		self::assertSame( 4, $built );
		self::assertSame( array( 'all' => 'All' ), $hooks->decks( array( 'all' => 'All' ) ), 'no deck takes a graphic' );
		self::assertSame( 5, $built );

		$never = static function (): never {
			throw new \LogicException( 'No screen is drawn here.' );
		};
		$none  = new BuilderHooks( $never, $never, $never );
		self::assertSame( 'views', $none->views( 'views' ) );
		self::assertSame( 'args', $none->orders( 'args' ) );
		self::assertSame( 'vars', $none->request( 'vars' ) );
		$none->task();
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
	 * TEST-1 (D-2140): the screen's three tabs, each an address on the Builder's page, the first with no tab named, and
	 * the one shown marked.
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
