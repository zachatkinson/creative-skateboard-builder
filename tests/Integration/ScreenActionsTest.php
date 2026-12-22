<?php
/**
 * What each Builder tab's form comes to, apart from its page.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Check\CheckActions;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\Import\ImportActions;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartActions;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Port\Uploads;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\AdminPosts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The cohesion review's C-48 (D-1228): each tab's form is acted on by a class of its own, which answers with what
 * the page draws, so the screen only draws.
 *
 * @coversNothing
 */
final class ScreenActionsTest extends IntegrationTestCase {

	use AdminPosts;

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_action'], $_POST['cbuild_name'], $_POST['cbuild_key'], $_REQUEST['_wpnonce'] );
		parent::tear_down();
	}

	/**
	 * Send a tab's form with its action and nonce, the fields an earlier send set cleared first.
	 *
	 * @param string               $action The form's action.
	 * @param string               $nonce  The nonce's action.
	 * @param array<string, mixed> $fields The form's other fields.
	 */
	private static function send( string $action, string $nonce, array $fields = array() ): void {
		self::posted( array( 'cbuild_action', 'cbuild_name', 'cbuild_key' ), array( 'cbuild_action' => $action ) + $fields, $nonce );
	}

	public function test_the_check_runs_when_asked_and_otherwise_answers_nothing(): void {
		$clock   = new FakeClock();
		$actions = new CheckActions( $this->service( CatalogueCheck::class ), $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), $clock, null );
		self::assertNull( $actions->handle(), 'nothing sent' );
		self::assertNull( $actions->recalled()->found, 'no run kept' );
		self::assertTrue( $actions->recalled( true )->asked );

		self::send( 'check', CheckScreen::NONCE );
		$answer = $actions->handle();
		self::assertNotNull( $answer );
		self::assertIsArray( $answer->found, 'the check ran' );
		self::assertEquals( $this->service( CatalogueCheck::class )->run(), $answer->found, 'and the page draws what it found' );
		self::assertEquals( $clock->now(), $answer->ran, 'when it ran' );
		self::assertFalse( $answer->stale );
	}

	public function test_a_chart_refused_is_answered_with_the_refusal_and_a_chart_added_with_where_to_go(): void {
		$actions = new ChartActions( $this->service( SpecTableEditor::class ) );
		self::assertNull( $actions->handle()->next, 'nothing sent' );

		self::send( 'add', SpecTablesScreen::NONCE, array( 'cbuild_name' => '' ) );
		$refused = $actions->handle();
		self::assertNull( $refused->next );
		self::assertNotNull( $refused->refused, 'a chart with no name is refused, to draw as typed' );
		self::assertSame( '', $refused->refused->name );
		self::assertSame( array( SpecTableEditor::NAME_MISSING ), array_column( $refused->refused->draft->problems, 'code' ), 'for its missing name alone' );

		self::send( 'add', SpecTablesScreen::NONCE, array( 'cbuild_name' => 'Thunder' ) );
		$added = $actions->handle();
		self::assertStringContainsString( 'notice=added', (string) $added->next );
		self::assertNull( $added->refused );
	}

	public function test_a_file_refused_is_answered_with_why_and_the_key_it_was_sent_with(): void {
		$uploads = new class() implements Uploads {
			public function csv( string $field, int $most ): string {
				throw new UploadRefused( 'cbuild_file_missing' );
			}
		};
		$actions = new ImportActions( $this->service( SpecImport::class ), $uploads );
		self::assertSame( '', ImportActions::asked(), 'nothing sent' );

		self::send( 'read', ImportScreen::NONCE, array( 'cbuild_key' => 'sku' ) );
		$answer = $actions->handle();
		self::assertNull( $answer->next );
		self::assertSame( array( 'cbuild_file_missing' ), $answer->refused );
		self::assertSame( SpecSheet::SKU, $answer->key, 'kept when the file is refused (#202)' );

		self::send( 'discard', ImportScreen::NONCE );
		self::assertSame( ImportScreen::url( array( 'notice' => 'discarded' ) ), $actions->handle()->next );
	}
}
