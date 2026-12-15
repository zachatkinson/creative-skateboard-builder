<?php
/**
 * What the spec tables screen's tests share: the screen, a form sent to it, the page it draws, and the fields and
 * options cleared after each test.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Port\ChartNames;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;

/**
 * For an IntegrationTestCase of the spec tables screen.
 */
trait SpecTablesScreens {

	use AdminPosts;

	/**
	 * The screen's form fields.
	 *
	 * @var list<string>
	 */
	private static array $sentFields = array( 'cbuild_action', 'cbuild_table', 'cbuild_name', 'cbuild_rows', '_wpnonce' );

	public function tear_down(): void {
		foreach ( self::$sentFields as $field ) {
			unset( $_POST[ $field ], $_REQUEST[ $field ] );
		}
		unset( $_GET['table'], $_GET['delete'], $_GET['notice'] );
		delete_option( 'woocommerce_price_decimal_sep' );
		delete_option( Options::REINDEX );
		parent::tear_down();
	}

	/**
	 * The screen, as the plugin builds it.
	 */
	private function screen(): SpecTablesScreen {
		return ( new SpecTablesScreen( $this->service( SpecTables::class ), $this->service( SpecTableEditor::class ) ) )->withNames( $this->service( ChartNames::class ) );
	}

	/**
	 * Send a form, slashed as PHP's superglobals are in WordPress.
	 *
	 * @param array<string, mixed> $fields The form's fields.
	 * @param bool                 $nonce  Whether the form's nonce is sent.
	 * @return array{0: SpecTablesScreen, 1: string|null} The screen, and where it leads.
	 */
	private function send( array $fields, bool $nonce = true ): array {
		self::posted( self::$sentFields, $fields, $nonce ? SpecTablesScreen::NONCE : '' );
		$screen = $this->screen();
		return array( $screen, $screen->handle() );
	}

	/**
	 * What the page draws.
	 *
	 * @param SpecTablesScreen          $screen The screen.
	 * @param array<string, int|string> $query  The address's arguments.
	 */
	private static function drawn( SpecTablesScreen $screen, array $query = array() ): string {
		unset( $_GET['table'], $_GET['delete'], $_GET['notice'] );
		foreach ( $query as $name => $value ) {
			$_GET[ $name ] = (string) $value;
		}
		ob_start();
		$screen->render();
		return (string) ob_get_clean();
	}
}
