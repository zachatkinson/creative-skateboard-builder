<?php
/**
 * What the import page draws.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuilderHooks;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Hooks\ImportHooks;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Scope;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\ImportScreenFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec, Admin, Import and export: specs as CSV, a row per part, keyed on the ID or the SKU; an import first shows
 * what it would change and any rows it can't read, and writes nothing until confirmed. Audit, Security: a capability
 * and a nonce on every action. Held here: what the import page draws.
 */
final class ImportScreenPageTest extends IntegrationTestCase {

	use ImportScreenFixture;

	public function test_the_page_has_a_tab_for_the_charts_and_one_for_the_import_and_the_job_runs_anywhere(): void {
		$built = static fn( array $scopes ): array => array_map( 'get_class', ( new \CreativeBranding\SkateboardBuilder\Container() )->hookablesFor( ...$scopes ) );
		self::assertContains( ImportHooks::class, $built( Scope::atBoot( false, false, false ) ) );
		self::assertSame( 10, has_action( Options::JOB_IMPORT, array( $this->service( ImportHooks::class ), 'run' ) ) );

		$this->signedInAs( 'shop_manager' );
		$hooks = $this->service( BuilderHooks::class );
		// From 1.14.0 the page's own address is the Overview's, and Spec tables has its tab (#391, D-4073).
		$_GET['tab'] = 'tables';
		ob_start();
		$hooks->render();
		$charts = (string) ob_get_clean();
		self::assertStringContainsString( '<nav class="cbuild-tabs" aria-label="Builder">', $charts );
		self::assertMatchesRegularExpression( '#<a\s+class="cbuild-tabs__tab"\s+href="[^"]*admin\.php\?page=cbuild&\#038;tab=tables"\s+aria-current="page"\s*>Spec tables</a>#', $charts );
		self::assertMatchesRegularExpression( '#<a\s+class="cbuild-tabs__tab"\s+href="[^"]*admin\.php\?page=cbuild&\#038;tab=import"\s*>Import and export</a>#', $charts );
		self::assertStringContainsString( 'Add a chart', $charts );

		$_GET['tab'] = 'import';
		ob_start();
		$hooks->render();
		$import = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '#<a\s+class="cbuild-tabs__tab"\s+href="[^"]*tab=import"\s+aria-current="page"\s*>Import and export</a>#', $import );
		// The tab's sentence, and no main action (D-1020).
		self::assertStringContainsString( '<p class="cbuild-header__subtitle">Set the specs of many parts at once from a CSV file, or download every part&#039;s specs to fill in.</p>', $import );
		self::assertStringNotContainsString( 'cbuild-header__actions', $import );
		self::assertStringNotContainsString( 'Add a chart', $import );
		self::assertStringContainsString( '<h2>Export</h2>', $import );
		self::assertSame( 1, substr_count( $import, 'aria-current="page"' ) );
	}

	public function test_the_import_is_three_named_steps_with_the_export_a_card_beside_them(): void {
		$part = self::part( 'A' );
		$this->signedInAs( 'shop_manager' );
		$page = self::drawn( $this->screen() );
		self::assertMatchesRegularExpression( '#<ol class="cbuild-steps" aria-label="Steps of an import">\s*<li aria-current="step">Choose the file</li>\s*<li>Check what changes</li>\s*<li>Import</li>\s*</ol>#', $page );
		self::assertSame( 1, substr_count( $page, 'aria-current="step"' ) );
		self::assertMatchesRegularExpression( '#<div class="cbuild-import__export card">\s*<h2>Export</h2>#', $page );

		$this->read( "id,wheelbase\n{$part->get_id()},14\n" );
		$page = self::drawn( $this->screen() );
		self::assertSame( 'Check what changes', self::step( $page ) );
		// An import has no undo, so the shop's specs as they are now are a press away, by the same form and nonce.
		self::assertMatchesRegularExpression( '#value="confirm">Import these changes</button>\s*<button type="submit" class="button" name="cbuild_action" value="export">Download the specs as they are now</button>#', $page );

		$import = $this->service( SpecImport::class );
		self::assertTrue( $import->confirm( (string) $import->state()?->token, get_current_user_id() ) );
		$page = self::drawn( $this->screen() );
		self::assertSame( 'Import', self::step( $page ) );
		self::assertStringContainsString( '<progress id="cbuild-progress" max="1" value="0" aria-labelledby="cbuild-progress-said"></progress>', $page );
		self::assertMatchesRegularExpression( '#<p id="cbuild-progress-said" role="status">\s*0 of 1 row done\.#', $page );

		self::work();
		$page = self::drawn( $this->screen() );
		self::assertSame( 'Choose the file', self::step( $page ), 'once done, the next file is the next step' );
		self::assertStringNotContainsString( '<progress', $page );
	}

	public function test_the_file_form_is_drawn_in_a_card_of_the_kit_with_the_file_as_the_server_drew_it(): void {
		$this->signedInAs( 'shop_manager' );
		$page = self::drawn( $this->screen() );
		$form = self::described( $page )['cbuild-import'] ?? array();
		self::assertSame( $this->screen()::form()->toArray(), $form );
		self::assertSame(
			array(
				array(
					'id'     => 'choose',
					'label'  => 'Choose the file',
					'fields' => array( 'file', 'key' ),
					'open'   => true,
					'collapsible' => false,
					'description' => 'A row for each part and a column for each spec. Start from the export, which has a row for every part.',
				),
			),
			$form['cards'] ?? null
		);
		$fields = array_column( is_array( $form['fields'] ?? null ) ? $form['fields'] : array(), null, 'id' );
		self::assertSame( 'cbuild-file-field', $fields['file']['drawn'] ?? null );
		self::assertSame( 'radio', $fields['key']['control'] ?? null );
		self::assertSame( 'cbuild_key', $fields['key']['name'] ?? null );
		self::assertSame( 'id', $fields['key']['value'] ?? null );
		self::assertSame( array( 'id', 'sku' ), array_column( is_array( $fields['key']['elements'] ?? null ) ? $fields['key']['elements'] : array(), 'value' ) );
		foreach ( array( $form['cards'][0]['description'] ?? '' ) as $help ) {
			self::assertLessThanOrEqual( 140, mb_strlen( (string) $help ) );
		}
		// The server's controls, inside the mount: the file in its own part the kit moves into the card, and the select
		// the kit writes into. The action and the nonce sit outside it, and the button after it, so they stay shown.
		self::assertMatchesRegularExpression( '#<input type="hidden" name="cbuild_action" value="read" />\s*<div class="cbuild-form" data-cbuild-form="cbuild-import">.*?<div class="cbuild-form__server">\s*<div id="cbuild-file-field">\s*<p>\s*<label for="cbuild-file">#s', $page );
		self::assertMatchesRegularExpression( '#<select id="cbuild-key" name="cbuild_key">.*?</select>\s*</p>\s*</div></div>\s*<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="Check the file"#s', $page );

		// A refusal is said beside the file, inside its part, so it moves with it.
		self::post( array( 'cbuild_action' => 'read' ) );
		$screen = $this->screen( '', UploadRefused::MISSING );
		$screen->handle();
		self::assertMatchesRegularExpression( '#<div id="cbuild-file-field">.*?aria-describedby="cbuild-file-problem".*?<div class="notice notice-error inline" id="cbuild-file-problem">\s*<p>Choose a CSV file first\.</p>\s*</div>\s*</div>#s', self::drawn( $screen ) );
	}

	public function test_a_waiting_import_gives_the_kits_tables_every_change_and_every_row_it_cannot_read(): void {
		$deck = self::part( 'DK-7750', array( 'deck_width' => '7.7500' ) );
		$this->signedInAs( 'shop_manager' );
		$this->read( "id,deck_width,wheelbase\n{$deck->get_id()},8.25,14 1/4\n999999,8,\n" . str_repeat( "x,1,1\n", ImportScreen::SHOWN + 5 ) );
		$tables = self::described( self::drawn( $this->screen() ) );

		$changes = $tables['cbuild-changes'] ?? array();
		self::assertSame( 'What would change', $changes['label'] ?? null );
		self::assertSame( array( 'row', 'part', 'spec', 'from', 'to' ), array_column( is_array( $changes['columns'] ?? null ) ? $changes['columns'] : array(), 'id' ) );
		self::assertSame( 'Search by part', $changes['search'] ?? null );
		self::assertSame(
			array(
				array(
					'id'   => '0',
					'row'  => '2',
					'part' => 'Katie 7.75',
					'spec' => 'Deck width',
					'from' => '7.75 in',
					'to'   => '8.25 in',
				),
				array(
					'id'   => '1',
					'row'  => '2',
					'part' => 'Katie 7.75',
					'spec' => 'Wheelbase',
					'from' => 'Nothing',
					'to'   => '14.25 in',
				),
			),
			$changes['rows'] ?? null
		);
		$columns = array_column( is_array( $changes['columns'] ?? null ) ? $changes['columns'] : array(), null, 'id' );
		self::assertSame( 'integer', $columns['row']['type'] ?? null, 'rows sorted as numbers' );
		self::assertTrue( $columns['part']['search'] ?? null );
		self::assertSame(
			array(
				array(
					'value' => 'Deck width',
					'label' => 'Deck width',
				),
				array(
					'value' => 'Wheelbase',
					'label' => 'Wheelbase',
				),
			),
			$columns['spec']['elements'] ?? null,
			'filtered by spec'
		);

		// Every row it cannot read, past the server's cut of 200: the kit pages them.
		$wrong = $tables['cbuild-wrong'] ?? array();
		self::assertSame( 'Rows that cannot be read', $wrong['label'] ?? null );
		self::assertCount( ImportScreen::SHOWN + 6, is_array( $wrong['rows'] ?? null ) ? $wrong['rows'] : array() );
		self::assertSame(
			array(
				'id'      => '0',
				'row'     => '3',
				'part'    => '',
				'column'  => 'ID',
				'problem' => 'No product is "999999". Check the id or sku in the row.',
			),
			$wrong['rows'][0] ?? null
		);
		self::assertArrayNotHasKey( 'footnote', $wrong );
		// What a phone shows of each (D-792).
		self::assertSame( array( 'title' => 'part', 'description' => 'problem', 'columns' => array( 'column' ) ), $wrong['narrow'] ?? null );
		self::assertSame( array( 'title' => 'part', 'description' => 'spec', 'columns' => array( 'from', 'to' ) ), $changes['narrow'] ?? null );
		// The part as the title at every width; what is wrong held between two widths (D-1000).
		self::assertSame( array( 'title' => 'part' ), $changes['titled'] ?? null );
		self::assertSame( array( 'title' => 'part' ), $wrong['titled'] ?? null );
		self::assertArrayNotHasKey( 'sized', $changes );
		self::assertSame( array( 'problem' => array( 'minWidth' => '16rem', 'maxWidth' => '24rem' ) ), $wrong['sized'] ?? null );
	}

	/**
	 * The 1.10.0 audit's ALL-I-6: each ID on the page once, its forms' nonces among them, while it asks for a file and
	 * while a file waits.
	 */
	public function test_each_id_on_the_page_is_printed_once(): void {
		$part = self::part( 'A' );
		$this->signedInAs( 'shop_manager' );
		$twice = static function ( string $page ): array {
			preg_match_all( '/\sid="([^"]+)"/', $page, $ids );
			return array_keys( array_filter( array_count_values( $ids[1] ), static fn( int $count ): bool => $count > 1 ) );
		};
		self::assertSame( array(), $twice( self::drawn( $this->screen() ) ), 'asking for a file' );
		$this->read( "id,wheelbase\n{$part->get_id()},14\n" );
		self::assertSame( array(), $twice( self::drawn( $this->screen() ) ), 'a file waiting' );
	}

	public function test_what_a_file_says_is_escaped_where_it_is_shown(): void {
		$this->chart();
		$part = self::part( 'A', array(), 'Indy & <b>Co</b>' );
		$this->signedInAs( 'administrator' );
		[ $screen ] = $this->read( "id,spec_table,wheelbase\n{$part->get_id()},\"<script>alert(1)</script>\",14\n\"<img src=x>\",,1\n" );
		$page       = self::drawn( $screen );
		self::assertStringNotContainsString( '<script>alert', $page );
		self::assertStringNotContainsString( '<img', $page );
		self::assertStringContainsString( 'There is no chart named &quot;&lt;script&gt;alert(1)&lt;/script&gt;&quot;.', $page );

		[ $screen ] = $this->read( "id,wheelbase\n{$part->get_id()},14\n" );
		self::assertStringContainsString( '<td>Indy &amp; &lt;b&gt;Co&lt;/b&gt;</td>', self::drawn( $screen ) );
	}

	public function test_a_file_that_is_refused_says_why_beside_the_field_and_nothing_waits(): void {
		$this->signedInAs( 'shop_manager' );
		[ $screen, $next ] = $this->read( "sku,name\nA,B\n" );
		self::assertNull( $next );
		self::assertNull( $this->service( ImportStore::class )->load() );
		$page = self::drawn( $screen );
		self::assertStringContainsString( '<div class="notice notice-error" role="status"><p>The file was not read. Nothing was changed.</p></div>', $page );
		self::assertStringContainsString( 'id="cbuild-file-problem"', $page );
		self::assertStringContainsString( 'The file has no column for what parts are matched by.', $page );
		self::assertStringContainsString( 'The file has no spec columns, so there is nothing to import. Add a column for each spec, and choose the file again.', $page );
		self::assertMatchesRegularExpression( '#<input\s+type="file"\s+class="cbuild-import__file"\s+id="cbuild-file"\s+name="cbuild_file"\s+accept="\.csv,text/csv"\s+aria-describedby="cbuild-file-problem"\s+aria-invalid="true"#', $page );
		self::assertStringContainsString( '<label for="cbuild-file">', $page );
		self::assertStringContainsString( '<label for="cbuild-key">', $page );
		self::assertStringContainsString( 'enctype="multipart/form-data"', $page );

		$sentences = array(
			UploadRefused::MISSING => 'Choose a CSV file first.',
			UploadRefused::FAILED  => 'The file did not arrive whole.',
			UploadRefused::NOT_CSV => 'That is not a .csv file.',
			UploadRefused::BIG     => 'The file is over 2 MB.',
		);
		foreach ( $sentences as $code => $sentence ) {
			self::post( array( 'cbuild_action' => 'read' ) );
			$screen = $this->screen( '', $code );
			self::assertNull( $screen->handle() );
			self::assertStringContainsString( $sentence, self::drawn( $screen ), $code );
		}
		foreach ( array( "id,deck_width\n" => 'The file has no rows under its headings.', "id,deck_width\n1,\xC3\x28\n" => 'The file is not saved as UTF-8.', "id,deck_width,deck_width\n1,2,3\n" => 'A column is in the file twice.', "id,deck_width\n" . str_repeat( "1,8\n", SpecImport::MAX_ROWS + 1 ) => 'The file has more than 5,000 rows.' ) as $text => $sentence ) {
			[ $screen ] = $this->read( $text );
			self::assertStringContainsString( $sentence, self::drawn( $screen ) );
		}
		self::assertNull( $this->service( ImportStore::class )->load() );

		// A clean page has no problem on the field.
		$page = self::drawn( $this->screen() );
		self::assertStringNotContainsString( 'aria-invalid', $page );
		self::assertStringNotContainsString( 'notice-error', $page );
	}

	public function test_a_refused_file_is_named_in_the_kits_summary_and_keeps_what_parts_are_matched_by(): void {
		$this->signedInAs( 'shop_manager' );
		self::post(
			array(
				'cbuild_action' => 'read',
				'cbuild_key'    => 'sku',
			)
		);
		$screen = $this->screen( '', UploadRefused::MISSING );
		self::assertNull( $screen->handle() );
		$page = self::drawn( $screen );

		// The kit's summary, first in the mount, which takes focus as the page loads (#202).
		self::assertMatchesRegularExpression( '#<div class="cbuild-form" data-cbuild-form="cbuild-import"><div [^>]*cbuild-form__summary[^>]*>.*?<a href="\#cbuild-file" data-cbuild-field="file">CSV file, 2 MB and 5,000 rows at most: Choose a CSV file first\.</a>#s', $page );
		$summary = self::summary( $page );
		self::assertSame( '-1', $summary->get_attribute( 'tabindex' ) );
		self::assertNull( $summary->get_attribute( 'hidden' ), 'shown: no notice of WordPress names the refusal' );
		$form   = self::described( $page )['cbuild-import'] ?? array();
		$fields = array_column( is_array( $form['fields'] ?? null ) ? $form['fields'] : array(), null, 'id' );
		self::assertSame( array( 'file' => 'Choose a CSV file first.' ), $form['errors'] ?? null );
		self::assertSame( 'sku', $fields['key']['value'] ?? null, 'the kit draws the choice that was sent' );
		self::assertMatchesRegularExpression( '#<option value="sku"\s+selected=\'selected\'>#', $page, 'and the server\'s control, with no script, has it too' );

		// A refused file whose text was read keeps the choice too, and a clean page matches by ID.
		[ $screen ] = $this->read( "sku,deck_width\n", 'sku' );
		$fields     = array_column( self::described( self::drawn( $screen ) )['cbuild-import']['fields'] ?? array(), null, 'id' );
		self::assertSame( 'sku', $fields['key']['value'] ?? null );
		$page = self::drawn( $this->screen() );
		self::assertStringNotContainsString( 'cbuild-form__summary', $page );
		self::assertStringNotContainsString( "selected='selected'", $page );
	}

	// D-1189: a row is counted once however many of its cells cannot be read, as each is listed apart.
	public function test_a_row_with_two_cells_that_cannot_be_read_is_one_row_left_out(): void {
		$deck = self::part( 'DK-7750', array( 'deck_width' => '7.7500' ) );
		$this->signedInAs( 'shop_manager' );
		$this->read( "id,deck_width,wheelbase\n{$deck->get_id()},wide,long\n" );
		$page = self::drawn( $this->screen() );
		self::assertStringContainsString( '1 row cannot be read, and would be left out.', $page );
		self::assertStringContainsString( '<td>&quot;wide&quot; is not a measurement.', $page, 'each cell listed' );
		self::assertStringContainsString( '<td>&quot;long&quot; is not a measurement.', $page );
	}

	public function test_an_import_that_stopped_says_so(): void {
		$this->signedInAs( 'shop_manager' );
		$state = new ImportState( ImportState::FAILED, 't', 'id', '.', 1, array( 'id' => 0 ), array(), 300, 100, 90, 10 );
		$this->service( ImportStore::class )->save( $state->toArray() );
		$page = self::drawn( $this->screen() );
		self::assertStringContainsString( '<div class="notice notice-error" role="status"><p>The import stopped: a batch failed 4 times.', $page );
		self::assertStringContainsString( '90 parts were changed.', $page );
		self::assertStringContainsString( '10 parts were already as the file has them.', $page );
		self::assertStringContainsString( 'type="file"', $page );
	}

	public function test_long_lists_are_cut_and_say_how_many_more_there_are(): void {
		$this->signedInAs( 'shop_manager' );
		$part = self::part( 'A' );
		$this->read( "id,wheelbase,deck_width,deck_length\n{$part->get_id()},14,8,32\n" . str_repeat( "x,1,1,1\n", ImportScreen::SHOWN + 5 ) );
		$page = self::drawn( $this->screen() );
		self::assertSame( ImportScreen::SHOWN + 3, substr_count( $page, '<tr>' ) - 2 );
		self::assertStringContainsString( 'And 5 more.', $page );
		self::assertSame( 1, substr_count( $page, 'more.' ) );
		self::assertStringContainsString( number_format_i18n( ImportScreen::SHOWN + 5 ) . ' rows cannot be read', $page );
	}
}
