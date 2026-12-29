<?php
/**
 * An import read, shown, confirmed, put away and run.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Install\Deactivator;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\ImportScreenFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec, Admin, Import and export: specs as CSV, a row per part, keyed on the ID or the SKU; an import first shows
 * what it would change and any rows it can't read, and writes nothing until confirmed. Audit, Security: a capability
 * and a nonce on every action. Held here: an import read, shown, confirmed, put away and run.
 */
final class ImportScreenRunTest extends IntegrationTestCase {

	use ImportScreenFixture;

	public function test_a_hostile_post_from_the_kits_form_reads_no_more_than_the_servers_form_sends(): void {
		$part = self::part( 'SK-1' );
		$this->signedInAs( 'shop_manager' );
		// What parts are matched by is a choice of two; anything else is read as the ID, the form's first choice.
		foreach ( array( 'name', 'sku\' OR 1=1', '../id' ) as $key ) {
			[ , $next ] = $this->read( "id,sku,wheelbase\n{$part->get_id()},SK-1,14\n", $key );
			self::assertSame( ImportScreen::url(), $next, $key );
			self::assertSame( 'id', $this->service( SpecImport::class )->state()?->key, $key );
			$this->service( SpecImport::class )->discard();
		}
		self::post( array( 'cbuild_action' => 'read' ) );
		$_POST['cbuild_key'] = array( 'sku' );
		$screen              = $this->screen( "id,wheelbase\n{$part->get_id()},14\n" );
		self::assertSame( ImportScreen::url(), $screen->handle() );
		self::assertSame( 'id', $this->service( SpecImport::class )->state()?->key );

		// The backup from a waiting import is the export, and leaves the import waiting as it was.
		$token = (string) $this->service( SpecImport::class )->state()?->token;
		self::post(
			array(
				'cbuild_action' => 'export',
				'cbuild_token'  => $token,
			)
		);
		self::assertStringContainsString( "SK-1", (string) $this->screen()->download() );
		self::assertSame( ImportState::WAITING, $this->service( SpecImport::class )->state()?->status );
		self::assertSame( $token, $this->service( SpecImport::class )->state()?->token );
		self::assertSame( array(), self::waiting( Options::JOB_IMPORT ) );
	}

	public function test_a_file_is_shown_before_anything_is_written_and_written_once_confirmed(): void {
		$deck  = self::part( 'DK-7750', array( 'deck_width' => '7.7500' ) );
		$other = self::part( 'DK-8000', array(), 'Indy & "Co" <b>' );
		$this->signedInAs( 'shop_manager' );
		update_option( 'woocommerce_price_decimal_sep', ',' );

		[ $screen, $next ] = $this->read( "id;deck_width;wheelbase\n{$deck->get_id()};8,25;14 1/4\n{$other->get_id()};wide;\n999999;8;\n" );
		self::assertSame( ImportScreen::url(), $next );
		self::assertStringContainsString( 'tab=import', (string) $next );
		self::assertSame( array( 'deck_width' => '7.7500' ), self::stored( $deck->get_id() ) );
		self::assertSame( array(), self::waiting( Options::JOB_IMPORT ) );

		$page = self::drawn( $this->screen() );
		self::assertStringContainsString( '<h2>Check the import</h2>', $page );
		self::assertStringContainsString( 'Nothing has been changed yet.', $page );
		self::assertStringContainsString( '1 part would change.', $page );
		self::assertStringContainsString( '0 parts would stay as they are.', $page );
		self::assertStringContainsString( '2 rows cannot be read, and would be left out.', $page );
		self::assertMatchesRegularExpression( '#<td>2</td>\s*<td>Katie 7\.75</td>\s*<td>Deck width</td>\s*<td>7\.75 in</td>\s*<td>8\.25 in</td>#', $page );
		self::assertMatchesRegularExpression( '#<td>2</td>\s*<td>Katie 7\.75</td>\s*<td>Wheelbase</td>\s*<td>Nothing</td>\s*<td>14\.25 in</td>#', $page );
		self::assertMatchesRegularExpression( '#<td>3</td>\s*<td>Indy &amp; &quot;Co&quot; &lt;b&gt;</td>\s*<td>Deck width</td>\s*<td>&quot;wide&quot; is not a measurement\. Use a number, or a fraction such as 8 1/4\.</td>#', $page );
		self::assertMatchesRegularExpression( '#<td>4</td>\s*<td></td>\s*<td>ID</td>\s*<td>No product is &quot;999999&quot;\. Check the id or sku in the row\.</td>#', $page );
		self::assertStringContainsString( 'role="region" aria-labelledby="cbuild-wrong" tabindex="0"', $page );
		self::assertStringContainsString( 'role="region" aria-labelledby="cbuild-changes" tabindex="0"', $page );
		// The check alone, with no second file form under it (the M15 walkthrough's #16, D-795): its own form and the export's.
		self::assertSame( 2, substr_count( $page, 'name="_wpnonce"' ) );
		self::assertStringNotContainsString( 'Check the file', $page );
		self::assertStringNotContainsString( 'name="cbuild_file"', $page );
		self::assertStringContainsString( 'value="discard">Discard the file</button>', $page );
		$state = $this->service( SpecImport::class )->state();
		self::assertNotNull( $state );
		self::assertStringContainsString( 'name="cbuild_token" value="' . $state->token . '"', $page );

		// Confirmed by a token that is not this import's: nothing starts.
		self::post(
			array(
				'cbuild_action' => 'confirm',
				'cbuild_token'  => str_repeat( 'a', 64 ),
			)
		);
		self::assertSame( ImportScreen::url( array( 'notice' => 'stale' ) ), $this->screen()->handle() );
		self::assertSame( array(), self::waiting( Options::JOB_IMPORT ) );
		self::assertStringContainsString( 'That import is no longer waiting. Choose the file again.', self::drawn( $this->screen(), 'stale' ) );

		self::post(
			array(
				'cbuild_action' => 'confirm',
				'cbuild_token'  => $state->token,
			)
		);
		self::assertSame( ImportScreen::url( array( 'notice' => 'started' ) ), $this->screen()->handle() );
		self::assertCount( 1, self::waiting( Options::JOB_IMPORT ) );
		self::assertSame( array( 'deck_width' => '7.7500' ), self::stored( $deck->get_id() ) );
		$page = self::drawn( $this->screen(), 'started' );
		self::assertStringContainsString( 'The import has started.', $page );
		self::assertStringContainsString( '0 of 3 rows done.', $page );
		self::assertStringNotContainsString( 'type="file"', $page );
		self::assertStringContainsString( '<h2>Export</h2>', $page );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The plugin's own job.
		do_action( Options::JOB_IMPORT );
		self::assertSame(
			array(
				'deck_width' => '8.2500',
				'wheelbase'  => '14.2500',
			),
			self::stored( $deck->get_id() )
		);
		self::assertSame( '', self::stored( $other->get_id() ) );
		// The part that was written is indexed again, as any saved product is.
		self::assertContains( array( 'part' => $deck->get_id() ), self::waiting( IndexJobs::JOB_PART ) );

		$page = self::drawn( $this->screen() );
		self::assertStringContainsString( '<h2>The last import</h2>', $page );
		self::assertStringContainsString( '1 part was changed.', $page );
		self::assertStringContainsString( '2 rows could not be read, and were left out.', $page );
		self::assertStringContainsString( 'No product is &quot;999999&quot;.', $page );
		self::assertStringContainsString( 'type="file"', $page );
		self::assertSame( array(), ImportState::fromArray( $this->service( ImportStore::class )->load() )?->rows );
	}

	public function test_rows_are_matched_by_sku_and_a_chart_is_named_by_its_name(): void {
		$chart = $this->chart();
		$part  = self::part( 'TR-149' );
		$this->signedInAs( 'shop_manager' );
		[ $screen ] = $this->read( "sku,spec_table,spec_size\nTR-149,Independent,149\nTR-000,Independent,149\n", 'sku' );
		$page       = self::drawn( $screen );
		self::assertMatchesRegularExpression( '#<td>Maker&\#039;s chart</td>\s*<td>Nothing</td>\s*<td>Independent</td>#', $page );
		self::assertMatchesRegularExpression( '#<td>Size in the chart</td>\s*<td>Nothing</td>\s*<td>149</td>#', $page );
		self::assertMatchesRegularExpression( '#<td>3</td>\s*<td></td>\s*<td>SKU</td>\s*<td>No product is &quot;TR-000&quot;\. Check the id or sku in the row\.</td>#', $page );

		$import = $this->service( SpecImport::class );
		self::assertTrue( $import->confirm( (string) $import->state()?->token, get_current_user_id() ) );
		$import->run();
		self::assertSame(
			array(
				'table' => $chart,
				'size'  => '149',
			),
			wc_get_product( $part->get_id() )->get_meta( Options::META_SPEC_TABLE, true )
		);
	}

	// M14's audit, S9: no test imported the 3D view's specs. A sheet with `nose_length`, `kick_angle` and `wheel_width`
	// columns is imported, and each part's row in the specs index holds them, from the part's own fields.
	public function test_the_3d_views_specs_are_imported_and_read_back_from_the_index(): void {
		$deck  = self::part( 'DK-8250', array( 'deck_width' => '8.2500' ) );
		$wheel = self::part( 'WH-54', array( 'wheel_diameter' => '54.0000' ), 'Spitfire 54' );
		$this->signedInAs( 'shop_manager' );
		[ $screen ] = $this->read( "id,nose_length,kick_angle,wheel_width\n{$deck->get_id()},7 1/4,21,\n{$wheel->get_id()},,,32\n" );
		self::assertStringContainsString( '2 parts would change.', self::drawn( $screen ) );
		$import = $this->service( SpecImport::class );
		self::assertTrue( $import->confirm( (string) $import->state()?->token, get_current_user_id() ) );
		$import->run();
		self::assertSame(
			array(
				'deck_width'  => '8.2500',
				'nose_length' => '7.2500',
				'kick_angle'  => '21',
			),
			self::stored( $deck->get_id() )
		);

		$indexer = $this->service( \CreativeBranding\SkateboardBuilder\Service\SpecIndexer::class );
		$indexer->index( $deck->get_id() );
		$indexer->index( $wheel->get_id() );
		$index = $this->service( \CreativeBranding\SkateboardBuilder\Port\SpecIndex::class );
		// What the index was written from, with where each value came from: the index keeps no source (D-1344).
		$rows = static function ( int $part ) use ( $indexer ): array {
			$kept = $indexer->resolve( $part )[ $part ]->resolution->rows();
			return array_combine(
				array_map( static fn( $row ): string => $row->key->value, $kept ),
				array_map( static fn( $row ): array => array( $row->text, $row->origin->value ), $kept )
			);
		};
		$deckRows = $rows( $deck->get_id() );
		self::assertSame( array( '7.2500', 'field' ), $deckRows['nose_length'] );
		self::assertSame( array( '21', 'field' ), $deckRows['kick_angle'] );
		self::assertArrayNotHasKey( 'wheel_width', $deckRows, 'an empty cell writes nothing' );
		self::assertSame( array( '32.0000', 'field' ), $rows( $wheel->get_id() )['wheel_width'] );
		// And the index reads them as the specs the 3D view is drawn from.
		$specs = $index->specsOf( $deck->get_id(), $wheel->get_id() );
		self::assertTrue( $specs[ $deck->get_id() ]->has( \CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey::NoseLength ) );
		self::assertSame( 21, $specs[ $deck->get_id() ]->count( \CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey::KickAngle ) );
		self::assertTrue( $specs[ $wheel->get_id() ]->has( \CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey::WheelWidth ) );
	}

	public function test_a_waiting_import_is_put_away_and_one_that_runs_refuses_another_file(): void {
		$part = self::part( 'A' );
		$this->signedInAs( 'shop_manager' );
		$this->read( "id,wheelbase\n{$part->get_id()},14\n" );
		self::post( array( 'cbuild_action' => 'discard' ) );
		self::assertSame( ImportScreen::url( array( 'notice' => 'discarded' ) ), $this->screen()->handle() );
		self::assertNull( $this->service( ImportStore::class )->load() );
		self::assertStringContainsString( 'The file was discarded. Nothing was changed.', self::drawn( $this->screen(), 'discarded' ) );
		self::assertSame( '', self::stored( $part->get_id() ) );

		$this->read( "id,wheelbase\n{$part->get_id()},14\n" );
		$import = $this->service( SpecImport::class );
		self::assertTrue( $import->confirm( (string) $import->state()?->token, get_current_user_id() ) );
		[ $screen, $next ] = $this->read( "id,wheelbase\n{$part->get_id()},15\n" );
		self::assertNull( $next );
		self::assertStringContainsString( 'An import is running. Wait for it to finish.', self::drawn( $screen ) );

		// An unknown action and an unknown notice do nothing.
		self::post( array( 'cbuild_action' => 'erase' ) );
		self::assertNull( $this->screen()->handle() );
		self::assertNull( $this->screen()->download() );
		self::assertStringNotContainsString( 'class="notice', self::drawn( $this->screen(), 'erase' ) );
	}

	public function test_an_import_whose_job_was_lost_goes_on_when_the_page_is_opened_and_ends_as_one_never_stopped(): void {
		$first  = self::part( 'A' );
		$second = self::part( 'B' );
		$this->signedInAs( 'shop_manager' );
		$this->read( "id,wheelbase\n{$first->get_id()},14\n{$second->get_id()},14.25\n" );
		$import = $this->service( SpecImport::class );
		self::assertTrue( $import->confirm( (string) $import->state()?->token, get_current_user_id() ) );

		// The plugin is switched off while the import runs: its job is cancelled, and the state still says running.
		Deactivator::deactivate();
		self::assertSame( array(), self::waiting( Options::JOB_IMPORT ) );
		self::assertSame( ImportState::RUNNING, $import->state()?->status );
		self::assertSame( '', self::stored( $first->get_id() ) );

		$page = self::drawn( $this->screen() );
		self::assertStringContainsString( 'The import had stopped part way and has been started again from where it was.', $page );
		// The 1.14.0 rotation read's ROT-A-602: the running sentence, which the page's script rewrites as the import
		// goes on, is a status, so a screen reader hears it change, as the admin's other notices are.
		self::assertStringContainsString( '<p id="cbuild-progress-said" role="status">', $page );
		self::assertCount( 1, self::waiting( Options::JOB_IMPORT ) );
		self::assertStringNotContainsString( 'has been started again', self::drawn( $this->screen() ), 'once: its job waits now' );
		self::assertCount( 1, self::waiting( Options::JOB_IMPORT ) );

		self::work();
		self::assertSame( ImportState::DONE, $import->state()?->status );
		self::assertSame( array( 'wheelbase' => '14.0000' ), self::stored( $first->get_id() ) );
		self::assertSame( array( 'wheelbase' => '14.2500' ), self::stored( $second->get_id() ) );
	}

	public function test_what_each_product_holds_is_read_and_written_through_woocommerce(): void {
		$parts = $this->service( PartSpecs::class );
		$deck  = self::part( 'DK-1', array( 'deck_width' => '8.0000' ) );
		$draft = self::part( 'DK-2' );
		wp_update_post(
			array(
				'ID'          => $draft->get_id(),
				'post_status' => 'draft',
			)
		);
		$variable = new \WC_Product_Variable();
		$variable->save();

		self::assertSame( array( $deck->get_id(), $draft->get_id(), $variable->get_id() ), $parts->page( 1, 10 ) );
		self::assertSame( array( $draft->get_id() ), $parts->page( 2, 1 ) );
		self::assertSame( array(), $parts->page( 2, 10 ) );
		self::assertSame(
			array(
				'DK-1' => $deck->get_id(),
				'DK-2' => $draft->get_id(),
			),
			$parts->bySku( 'DK-1', 'NOPE', 'DK-2' )
		);
		self::assertSame(
			array(
				$deck->get_id() => array(
					'sku'    => 'DK-1',
					'name'   => 'Katie 7.75',
					'fields' => array( 'deck_width' => '8.0000' ),
					'table'  => 0,
					'size'   => '',
				),
			),
			$parts->read( $deck->get_id(), 999999 )
		);

		$parts->write( $deck->get_id(), array( 'wheelbase' => '14.0000' ), 5, '149' );
		$stored = wc_get_product( $deck->get_id() );
		self::assertSame( array( 'wheelbase' => '14.0000' ), $stored->get_meta( Options::META_SPECS, true ) );
		self::assertSame(
			array(
				'table' => 5,
				'size'  => '149',
			),
			$stored->get_meta( Options::META_SPEC_TABLE, true )
		);
		$parts->write( $deck->get_id(), array(), 0, '149' );
		self::assertFalse( metadata_exists( 'post', $deck->get_id(), Options::META_SPECS ) );
		self::assertSame( '149', wc_get_product( $deck->get_id() )->get_meta( Options::META_SPEC_TABLE, true )['size'] );
		$parts->write( $deck->get_id(), array(), 0, '' );
		self::assertFalse( metadata_exists( 'post', $deck->get_id(), Options::META_SPEC_TABLE ) );
		$parts->write( 999999, array( 'wheelbase' => '1' ), 0, '' );
		self::assertFalse( get_post( 999999 ) instanceof \WP_Post );
	}
}
