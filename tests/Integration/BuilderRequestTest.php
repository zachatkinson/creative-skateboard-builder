<?php
/**
 * What a request to WooCommerce > Builder leads to, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuilderRequest;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S3-9 (D-1219): the Builder page's hook sends what a service says the request leads to, and holds
 * no choice of its own.
 *
 * @coversNothing
 */
final class BuilderRequestTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_GET['tab'], $_POST['cbuild_action'], $_REQUEST['cbuild_action'], $_REQUEST['_wpnonce'] );
		parent::tear_down();
	}

	private function request(): BuilderRequest {
		return new BuilderRequest(
			fn (): SpecTablesScreen => $this->service( SpecTablesScreen::class ),
			fn (): ImportScreen => $this->service( ImportScreen::class ),
			fn (): CheckScreen => $this->service( CheckScreen::class )
		);
	}

	private static function send( string $action ): void {
		$_POST['cbuild_action']    = $action;
		$_REQUEST['cbuild_action'] = $action;
		$_REQUEST['_wpnonce']      = wp_create_nonce( ImportScreen::NONCE );
	}

	public function test_the_address_chooses_the_screen_spec_tables_unless_another_tab_is_asked_for(): void {
		self::assertInstanceOf( SpecTablesScreen::class, $this->request()->screen() );
		$_GET['tab'] = 'import';
		self::assertInstanceOf( ImportScreen::class, $this->request()->screen() );
		$_GET['tab'] = 'check';
		self::assertInstanceOf( CheckScreen::class, $this->request()->screen() );
		$_GET['tab'] = 'elsewhere';
		self::assertInstanceOf( SpecTablesScreen::class, $this->request()->screen() );
	}

	public function test_a_request_leads_to_the_file_asked_for_the_address_a_form_leads_to_or_the_page(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$_GET['tab'] = 'import';
		$request     = $this->request();
		self::assertSame( array( 'file' => null, 'next' => null ), $request->answer( $request->screen() ), 'nothing sent: the page draws' );

		self::send( 'export' );
		$answer = $request->answer( $request->screen() );
		self::assertStringStartsWith( "\xEF\xBB\xBFid,sku,name,", (string) $answer['file'] );
		self::assertNull( $answer['next'], 'a file is sent, and the form is not acted on' );

		self::send( 'discard' );
		self::assertSame( array( 'file' => null, 'next' => ImportScreen::url( array( 'notice' => 'discarded' ) ) ), $request->answer( $request->screen() ) );

		unset( $_POST['cbuild_action'], $_REQUEST['cbuild_action'] );
		$_GET['tab'] = 'check';
		self::assertSame( array( 'file' => null, 'next' => null ), $request->answer( $request->screen() ), 'only the import sends a file' );
	}
}
