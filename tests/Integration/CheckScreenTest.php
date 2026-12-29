<?php
/**
 * The Catalogue check screen: its tab, its run and its last run, and the queries its table asks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuilderHooks;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingRows;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec, Admin, Catalogue check: the check is the Builder page's third tab and runs only when asked; the last run's
 * findings stay until the next and say when the catalogue changed; and the findings' table reads its parts together,
 * each row built once.
 */
final class CheckScreenTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\DrawsTheCheckScreen;

	public function test_the_check_is_the_pages_last_tab_and_runs_only_when_asked(): void {
		$this->signedInAs( 'shop_manager' );
		$_GET['tab'] = 'check';
		ob_start();
		$this->service( BuilderHooks::class )->render();
		$page = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '#<a\s+class="cbuild-tabs__tab"\s+href="[^"]*tab=check"\s+aria-current="page"\s*>Catalogue check</a>#', $page );
		// From 1.14.0 four: the Overview first (#391, D-4073); the check is still the last.
		self::assertSame( 4, substr_count( $page, 'class="cbuild-tabs__tab"' ) );
		// The header's own button runs the check (D-1020): a form of its own, the page's first, with the nonce.
		self::assertStringNotContainsString( '<h2>Catalogue check</h2>', $page );
		self::assertSame( 1, substr_count( $page, '<h1' ) );
		self::assertMatchesRegularExpression( '#<div class="cbuild-header__actions">\s*<form method="post" action="[^"]*tab=check" class="cbuild-header__form">\s*<input type="hidden" id="_wpnonce" name="_wpnonce" value="[0-9a-f]+" />.*?<input type="hidden" name="cbuild_action" value="check" />\s*<input type="submit" name="submit" id="submit" class="button button-primary cbuild-header__action" value="Run the check"  />\s*</form>#s', $page );
		self::assertLessThan( strpos( $page, 'cbuild-tabs' ), strpos( $page, 'value="Run the check"' ) );
		self::assertStringContainsString( 'The shop has no kit yet.', $page );
		self::assertStringNotContainsString( 'role="status"', $page );
		self::assertSame( add_query_arg( array( 'page' => 'cbuild', 'tab' => 'check' ), admin_url( 'admin.php' ) ), CheckScreen::url() );

		$page = self::checked( $this->screen() );
		self::assertMatchesRegularExpression( '#<div class="notice notice-success inline" role="status"><p>The check found nothing to fix\.</p>(<p>Last run on [^<]+</p>)?</div>#', $page );
		self::assertStringContainsString( 'value="Run the check again"', $page );
		self::assertStringNotContainsString( '<table', $page );
	}

	// The M15 walkthrough's #4 (D-790): the last run's findings are kept until the next run, and said to be out of date
	// once the catalogue changes.
	public function test_the_last_runs_findings_stay_until_the_next_run_and_say_when_the_catalogue_changed(): void {
		$kits = new InMemoryKits();
		$kits->add( 5, KitDocuments::kit(), array( 'deck' => array( Builds::deck( '8.0', 11 ) ) ), 'Complete & co' );
		$this->signedInAs( 'shop_manager' );
		$screen = fn(): CheckScreen => ( new CheckScreen( $this->checkOf( $kits ), $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock( 1795946520 ) ) )->withRuns( $this->service( CheckRuns::class ) );
		$first  = self::drawn( $screen() );
		self::assertStringContainsString( 'value="Run the check"', $first );
		self::assertNull( self::table(), 'nothing kept before the first run' );

		self::checked( $screen() );
		$kept = get_option( Options::CHECK_RUN );
		self::assertIsArray( $kept );
		self::assertSame( 1795946520, $kept['ran'] ?? null );
		self::assertContains( array( 'code' => CatalogueCheck::SLOT_EMPTY, 'part' => 0, 'kit' => 5, 'slot' => 'risers', 'spec' => '', 'values' => array() ), $kept['findings'] ?? array(), 'codes and IDs, never words' );
		$autoloaded = wp_load_alloptions( true );
		self::assertArrayNotHasKey( Options::CHECK_RUN, $autoloaded, 'the findings are read by this screen alone' );
		self::assertSame( '1', $autoloaded[ Options::CHECK_FRESH ] ?? null, 'the mark every product change reads is autoloaded' );

		// A later visit, after Fix and Back or another day: a new request, nothing posted.
		unset( $_POST['cbuild_action'], $_REQUEST['_wpnonce'] );
		$later = self::drawn( $screen() );
		self::assertStringContainsString( 'value="Run the check again"', $later );
		self::assertMatchesRegularExpression( '#<div class="notice notice-warning inline" role="status">\s*<p>The check found [^<]+</p>\s*<p>Last run on November 29, 2026 at 10:02 am</p>\s*</div>#', $later, 'when it ran, in the result\'s notice' );
		self::assertStringContainsString( 'The slot &quot;Risers&quot; has no parts.', $later );
		self::assertSame( 'cbuild-findings', self::table()['id'] ?? null );
		self::assertStringNotContainsString( 'The catalogue has changed since this run', $later );

		// A product saved: what the run found may have moved.
		( new \WC_Product_Simple() )->save();
		self::assertSame( '0', get_option( Options::CHECK_FRESH ) );
		$stale = self::drawn( $screen() );
		// The admin styling research's Should 1 (M16's review, S12): one notice, the result with when it ran and the
		// stale run's sentence in it, not a notice each.
		self::assertMatchesRegularExpression( '#<div class="notice notice-warning inline" role="status">\s*<p>The check found [^<]+</p>\s*<p>Last run on November 29, 2026 at 10:02 am</p>\s*<p>The catalogue has changed since this run, so some of what it found may be fixed, or new\. Run the check again to see it as it is now\.</p>\s*</div>#', $stale );
		self::assertSame( 1, substr_count( $stale, 'class="notice ' ), 'one notice' );
		self::assertStringContainsString( 'The slot &quot;Risers&quot; has no parts.', $stale, 'still shown, said to be out of date' );

		self::checked( $screen() );
		unset( $_POST['cbuild_action'], $_REQUEST['_wpnonce'] );
		self::assertStringNotContainsString( 'The catalogue has changed since this run', self::drawn( $screen() ), 'the next run is the one shown' );
	}

	// D-880: in the request that replaces 1.4.0's files with these, 1.4.0's container builds the screen from what it
	// binds, which has no CheckRuns, and only this release's container gives it one (D-208). Such a copy is built,
	// recalls no last run and keeps none: it draws as before the walkthrough's #4, the findings of a run in its own
	// request alone.
	public function test_a_copy_built_with_the_constructor_of_1_4_0_keeps_and_shows_no_last_run(): void {
		$kits = new InMemoryKits();
		$kits->add( 5, KitDocuments::kit(), array( 'deck' => array( Builds::deck( '8.0', 11 ) ) ), 'Complete & co' );
		$this->signedInAs( 'shop_manager' );
		$runs = $this->service( CheckRuns::class );
		$runs->keep( 1795946520, array( array( 'code' => CatalogueCheck::SLOT_EMPTY, 'part' => 0, 'kit' => 5, 'slot' => 'risers', 'spec' => '', 'values' => array() ) ) );
		$before = new CheckScreen( $this->checkOf( $kits ), $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock( 1795950000 ) );

		$page = self::drawn( $before );
		self::assertStringContainsString( 'value="Run the check"', $page );
		self::assertStringNotContainsString( 'Last run on', $page );
		self::assertStringNotContainsString( 'has no parts', $page, 'no kept findings' );
		self::assertNull( self::table() );

		self::assertStringContainsString( 'The slot &quot;Risers&quot; has no parts.', self::checked( $before ), 'a run in its own request is shown' );
		self::assertSame( 1795946520, $runs->last()['ran'] ?? null, 'and not kept' );

		unset( $_POST['cbuild_action'], $_REQUEST['_wpnonce'] );
		self::assertNotSame( $before, $before->withRuns( $runs ), 'a copy, the one built before untouched' );
		$later = new CheckScreen( $this->checkOf( $kits ), $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock( 1795950000 ) );
		self::assertStringNotContainsString( 'Last run on', self::drawn( $later ), 'a later request with no last run given' );
		self::assertStringContainsString( '<p>Last run on November 29, 2026 at 10:02 am</p>', self::drawn( $later->withRuns( $runs ) ), 'the one kept before, given' );
		self::assertNotNull( ( new \ReflectionProperty( CheckScreen::class, 'runs' ) )->getValue( $this->service( CheckScreen::class ) ), "this release's container gives it the last run" );
	}

	// The M9 audit's minor 11: the findings' parts and their parents are read together, so the table asks as many
	// queries for twelve rows as for two.
	public function test_the_findings_table_reads_its_parts_together(): void {
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Katie' );
		$parent->save();
		$parts = array();
		for ( $n = 0; $n < 12; $n++ ) {
			$part = 0 === $n % 2 ? new \WC_Product_Simple() : new \WC_Product_Variation();
			if ( $part instanceof \WC_Product_Variation ) {
				$part->set_parent_id( $parent->get_id() );
			} else {
				$part->set_name( 'Deck ' . $n );
			}
			$part->set_sku( 'CHK-' . $n );
			$parts[] = $part->save();
		}
		$rows    = new FindingRows( array(), CheckScreen::url() );
		$queries = static function ( array $ids ) use ( $rows ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$found  = $rows->of( array_map( static fn( int $id ): \CreativeBranding\SkateboardBuilder\Service\CheckFinding => new \CreativeBranding\SkateboardBuilder\Service\CheckFinding( CatalogueCheck::SPEC_MISSING, $id, 0, 'deck', 'deck_width' ), $ids ) );
			self::assertCount( count( $ids ), $found );
			return $wpdb->num_queries - $before;
		};
		self::assertSame( $queries( array_slice( $parts, 0, 2 ) ), $queries( $parts ) );
	}

	// The release audit's ALL-A-6 (D-3025): the page asks for a finding's row for its list and again for the kit's table,
	// and each asking read the part and its links anew.
	public function test_a_findings_row_is_built_once_however_often_it_is_asked_for(): void {
		$this->signedInAs( 'administrator' );
		$part = new \WC_Product_Simple();
		$part->set_name( 'Deck once' );
		$part->save();
		$kit   = self::factory()->post->create( array( 'post_type' => 'product' ) );
		$links = 0;
		$count = static function ( mixed $link ) use ( &$links ): mixed {
			++$links;
			return $link;
		};
		add_filter( 'get_edit_post_link', $count );
		$finding = new \CreativeBranding\SkateboardBuilder\Service\CheckFinding( CatalogueCheck::SPEC_MISSING, $part->get_id(), $kit, 'deck', 'deck_width' );
		$rows    = new FindingRows( array(), CheckScreen::url() );
		$first   = $rows->of( array( $finding ) );
		$asked   = $links;
		self::assertGreaterThan( 0, $asked, 'the row holds links' );
		self::assertSame( $first, $rows->of( array( $finding ) ), 'the same row' );
		self::assertSame( $asked, $links, 'and nothing read again for it' );
		$again = new \CreativeBranding\SkateboardBuilder\Service\CheckFinding( CatalogueCheck::SPEC_MISSING, $part->get_id(), $kit, 'deck', 'deck_width' );
		self::assertSame( $first, $rows->of( array( $again ) ), 'another finding is its own row' );
		self::assertSame( 2 * $asked, $links );
		remove_filter( 'get_edit_post_link', $count );
	}
}
