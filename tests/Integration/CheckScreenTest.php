<?php
/**
 * WooCommerce > Builder, Catalogue check, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuilderHooks;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingRows;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingsTable;
use CreativeBranding\SkateboardBuilder\Admin\Check\Offer;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Port\PartCatalogue;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\ThingsToFix;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * Spec, Admin, Catalogue check: parts whose sources disagree, and for each kit the parts that lack a spec, presets
 * that no longer fit and slots with nothing in stock; each row links to the field that fixes it. Resilience: a
 * failure shows in the Catalogue check. Audit, Security: the capability and the nonce.
 */
final class CheckScreenTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_POST['cbuild_action'], $_POST['cbuild_parts'], $_REQUEST['_wpnonce'], $_GET['tab'] );
		delete_option( Options::REINDEX );
		delete_option( Options::IMPORT );
		delete_option( Options::CHECK_RUN );
		delete_option( Options::CHECK_FRESH );
		parent::tear_down();
	}

	/**
	 * The screen, over the shop's own kits or these.
	 *
	 * @param Kits|null $kits Kits made from documents.
	 */
	private function screen( ?Kits $kits = null ): CheckScreen {
		$kits ??= $this->service( Kits::class );
		$check  = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withLayers( $this->service( LayerImages::class ) );
		return ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
	}

	/**
	 * Run the check from its form and draw the page.
	 *
	 * @param CheckScreen $screen The screen.
	 * @param bool        $nonce  Whether the form's nonce is sent.
	 */
	private static function checked( CheckScreen $screen, bool $nonce = true ): string {
		$_POST['cbuild_action'] = 'check';
		unset( $_REQUEST['_wpnonce'] );
		if ( $nonce ) {
			$_REQUEST['_wpnonce'] = wp_create_nonce( CheckScreen::NONCE );
		}
		$screen->handle();
		return self::drawn( $screen );
	}

	/**
	 * The kit's table the last page drawn described for the script, or null (D-633).
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $described = null;

	/**
	 * The page as the server draws it. The kit's table description is set aside in $described, so what is counted on
	 * the page is the server's own lists, as with no script.
	 *
	 * @param CheckScreen $screen The screen.
	 */
	private static function drawn( CheckScreen $screen ): string {
		ob_start();
		$screen->render();
		$page            = (string) ob_get_clean();
		self::$described = null;
		$pattern         = '#<script type="application/json" class="cbuild-table__description">(.*?)</script>#s';
		if ( 1 === preg_match( $pattern, $page, $found ) ) {
			$json            = json_decode( $found[1], true );
			self::$described = is_array( $json ) ? $json : null;
		}
		return (string) preg_replace( $pattern, '', $page );
	}

	public function test_the_check_is_the_pages_third_tab_and_runs_only_when_asked(): void {
		$this->signedInAs( 'shop_manager' );
		$_GET['tab'] = 'check';
		ob_start();
		$this->service( BuilderHooks::class )->render();
		$page = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '#<a\s+class="cbuild-tabs__tab"\s+href="[^"]*tab=check"\s+aria-current="page"\s*>Catalogue check</a>#', $page );
		self::assertSame( 3, substr_count( $page, 'class="cbuild-tabs__tab"' ) );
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

	public function test_a_part_whose_sources_disagree_or_cannot_be_read_is_listed_with_a_link_to_its_part_specs(): void {
		$chart = $this->service( SpecTables::class )->create(
			'Independent',
			SpecTable::read(
				array(
					array(
						'size'  => '149',
						'specs' => array( 'axle_width' => '8.5000' ),
					),
				)
			)
		);
		$truck = new \WC_Product_Simple();
		$truck->set_name( 'Stage 11 <b>149</b>' );
		$truck->set_sku( 'TR-149' );
		$truck->update_meta_data( Options::META_SPECS, array( 'axle_width' => '8.0000' ) );
		$truck->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => $chart,
				'size'  => '149',
			)
		);
		$truck->save();
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Hollows' );
		$parent->save();
		$size = new \WC_Product_Variation();
		$size->set_parent_id( $parent->get_id() );
		$size->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => $chart,
				'size'  => '151',
			)
		);
		$size->save();
		$lost = new \WC_Product_Simple();
		$lost->set_name( 'Lost' );
		$lost->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => 999999,
				'size'  => '1',
			)
		);
		$lost->save();

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screen() );
		self::assertStringContainsString( 'The check found 3 things to fix.', $page );
		self::assertStringContainsString( 'role="region" aria-labelledby="cbuild-found" tabindex="0"', $page );
		// The name's markup is stripped, as the builder's cards strip it, and nothing of it is drawn (#243, D-2008).
		self::assertStringContainsString( 'Stage 11 149 (TR-149)</a>', $page );
		self::assertStringContainsString( 'post=' . $truck->get_id() . '&#038;action=edit#cbuild-spec-axle-width"', $page, 'at the field of the spec the sources disagree on (D-791)' );
		self::assertStringContainsString( 'Axle width: two sources disagree. The maker&#039;s chart says 8.5 in, which is used. The part&#039;s own field says 8 in.', $page );
		// A variation's fields are on its parent's screen, in the variation.
		self::assertStringContainsString( 'post=' . $parent->get_id() . '&#038;action=edit#cbuild_variation_' . $size->get_id() . '"', $page );
		self::assertStringContainsString( 'It names the size &quot;151&quot;, which its maker&#039;s chart does not have.', $page );
		self::assertStringContainsString( 'It names a maker&#039;s chart that is no longer there.', $page );
		self::assertStringNotContainsString( '<b>149', $page );
	}

	/**
	 * The 1.6.0 audit's S3-4: what counts as a thing to fix was decided three ways. A failed reindex counted on the
	 * Catalogue check and not in Site Health, and WP-CLI failed on a part the shop keeps out. One rule now counts.
	 */
	public function test_the_catalogue_check_site_health_and_wp_cli_count_the_same_things_to_fix(): void {
		$this->service( ReindexStore::class )->save( ( new ReindexState( ReindexState::FAILED, 0, 0, 1 ) )->toArray() );
		$kept = new \WC_Product_Simple();
		$kept->set_name( 'Kept deck' );
		$kept->set_regular_price( '50' );
		$kept->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$kept->save();
		$kits  = new InMemoryKits();
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withKeptOut( $this->service( PartsKeptOut::class ) );
		$found = $check->run();
		self::assertEqualsCanonicalizing( array( CatalogueCheck::REINDEX_FAILED, CatalogueCheck::NOT_OFFERED ), array_map( static fn ( $finding ): string => $finding->code, $found ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) ) );
		self::assertStringContainsString( 'The check found 1 thing to fix.', $page, 'the Catalogue check' );
		self::assertSame( 1, Health::catalogue( $found )['findings'], 'Site Health' );
		self::assertSame( array( CatalogueCheck::REINDEX_FAILED ), array_map( static fn ( $finding ): string => $finding->code, ThingsToFix::among( $found ) ), 'WP-CLI, which exits 1 for these alone' );
	}

	public function test_background_work_that_failed_is_listed_with_a_link_to_the_queue(): void {
		$this->service( ReindexStore::class )->save( ( new ReindexState( ReindexState::FAILED, 0, 0, 1 ) )->toArray() );
		$this->service( ImportStore::class )->save( ( new ImportState( ImportState::FAILED, 't', 'id', '.', 1, array(), array(), 1 ) )->toArray() );
		$queue = $this->service( Queue::class );
		self::assertSame( 0, $queue->failed() );
		foreach ( array( Options::QUEUE_GROUP, Options::QUEUE_GROUP, 'another-plugin' ) as $at => $group ) {
			\ActionScheduler::store()->mark_failure( (string) as_enqueue_async_action( Options::JOB_INDEX_PART, array( 'part' => $at + 1 ), $group ) );
		}
		as_enqueue_async_action( Options::JOB_INDEX_PART, array( 'part' => 9 ), Options::QUEUE_GROUP );
		self::assertSame( 2, $queue->failed(), 'the plugin\'s own failed actions, and no other\'s' );

		$this->signedInAs( 'administrator' );
		$page = self::checked( $this->screen() );
		self::assertStringContainsString( 'The check found 3 things to fix.', $page );
		self::assertStringContainsString( 'Reading every part again stopped after five failures.', $page );
		self::assertStringContainsString( 'The last specs import stopped before its end.', $page );
		self::assertStringContainsString( '2 background jobs of the builder have failed.', $page );
		// Each put right where it is started again (D-791): the reindex by this page's own button, the import on its tab,
		// the jobs in the queue.
		self::assertSame( 1, substr_count( $page, 'page=wc-status&#038;tab=action-scheduler&#038;status=failed">Background work</a>' ) );
		self::assertStringContainsString( 'tab=check#cbuild-reindex">Background work</a>', $page );
		self::assertStringContainsString( 'tab=import">Background work</a>', $page );
	}

	public function test_a_kits_findings_are_sentences_with_the_kits_name(): void {
		$kits            = new InMemoryKits();
		$parts           = array(
			'deck'     => array( Parts::of( array( 'deck_length' => '32', 'set_size' => 1 ), 100 ) ),
			'trucks'   => array( Builds::truck( '149' ) ),
			'wheels'   => array( Parts::of( array( 'wheel_diameter' => '54', 'set_size' => 4 ), 300, 1000, '', false ) ),
			'bearings' => array( Builds::bearings() ),
			'hardware' => array( Builds::bolts() ),
			'grip'     => array( Builds::grip( '9', 701 ) ),
		);
		$presets         = array(
			'schema_version' => 1,
			'presets'        => array(
				array(
					'name'  => 'Street <i>',
					'picks' => array(
						'deck'     => 100,
						'trucks'   => 149,
						'wheels'   => 300,
						'bearings' => 500,
						'hardware' => 600,
						'grip'     => 700,
					),
				),
			),
		);
		$kits->add( 5, KitDocuments::kit( presets: $presets ), $parts, 'Complete & co' );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screen( $kits ) );
		self::assertStringNotContainsString( 'The shop has no kit yet.', $page );
		self::assertStringContainsString( '<td>Complete &amp; co</td>', $page );
		self::assertStringContainsString( 'Deck width is missing, so the part is not offered in the slot &quot;Deck&quot;.', $page );
		self::assertStringContainsString( 'Deck hole pattern is not filled in, so the builder assumes the usual one.', $page );
		self::assertStringContainsString( 'The slot &quot;Wheels&quot; has nothing in stock.', $page );
		self::assertStringContainsString( 'The slot &quot;Risers&quot; has no parts.', $page );
		self::assertStringContainsString( 'The preset &quot;Street &lt;i&gt;&quot; names it for the slot &quot;Grip&quot;, and it is not one of that slot&#039;s parts now.', $page );
		self::assertStringContainsString( 'The preset &quot;Street &lt;i&gt;&quot; names it for the slot &quot;Wheels&quot;, and it is sold out.', $page );
		self::assertStringContainsString( 'The preset &quot;Street &lt;i&gt;&quot; names it for the slot &quot;Deck&quot;, and it no longer fits the preset&#039;s other parts.', $page );
		// A part that is not a product of this shop is named by its ID, with no link.
		self::assertMatchesRegularExpression( '#<td>\s*Product 100\s*</td>#', $page );
	}

	/**
	 * A simple product, with this layer image or none.
	 *
	 * @param int $layer An attachment's ID, or 0.
	 */
	private static function part( int $layer ): int {
		$product = new \WC_Product_Simple();
		$product->set_regular_price( '60' );
		if ( $layer > 0 ) {
			$product->update_meta_data( Options::META_LAYER, (string) $layer );
		}
		return $product->save();
	}

	public function test_a_drawn_slots_part_with_no_layer_image_is_listed_with_a_link_to_its_layer_field(): void {
		$drawn   = self::part( LayerFiles::attachment( 420, 1626 ) );
		$bare    = self::part( 0 );
		$gone    = LayerFiles::attachment( 420, 1626 );
		$deleted = self::part( $gone );
		wp_delete_attachment( $gone, true );

		$parent = new \WC_Product_Variable();
		$parent->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 70, 110 ) );
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '30' );
		$variation->save();

		$kits = new InMemoryKits();
		$kits->add(
			5,
			KitDocuments::kit(),
			array(
				'deck'     => array( Parts::of( array( 'deck_width' => '8.25' ), $drawn ), Parts::of( array( 'deck_width' => '8.5' ), $bare ) ),
				'trucks'   => array( Parts::of( array( 'axle_width' => '8.25' ), $deleted ) ),
				'wheels'   => array( Parts::of( array( 'wheel_diameter' => '54', 'set_size' => 4 ), $variation->get_id() ) ),
				'bearings' => array( Builds::bearings() ),
				'hardware' => array( Builds::bolts() ),
			),
			'Complete'
		);

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screen( $kits ) );
		self::assertStringContainsString( 'It has no layer image, so the picture shows its labelled photo in the slot &quot;Deck&quot;. Add one on its Part specs, under Picture.', $page );
		self::assertStringContainsString( 'It has no layer image, so the picture shows its labelled photo in the slot &quot;Trucks&quot;.', $page, 'an image no longer in the Media Library is none' );
		self::assertStringContainsString( esc_url( (string) get_edit_post_link( $bare, 'raw' ) . '#cbuild-spec-layer' ), $page );
		self::assertSame( 2, substr_count( $page, 'It has no layer image' ), 'a part with its own image, and a variation with its parent\'s, are not listed; bearings and hardware are not drawn' );
		self::assertStringNotContainsString( 'slot &quot;wheels&quot;. Add one', $page );
		self::assertGreaterThan( strrpos( $page, 'The slot &quot;Risers&quot; has no parts.' ), strpos( $page, 'It has no layer image' ), 'listed after what keeps a part from being offered' );
		// Cowork's M7 review, F4 (D-211): in a section of their own, counted by part, and not among the things to fix.
		self::assertGreaterThan( strpos( $page, '<h2 id="cbuild-found">' ), strpos( $page, '<h2 id="cbuild-unlaid">Parts with no layer image</h2>' ) );
		self::assertStringContainsString( '2 parts the picture draws have no layer image. Each is still offered', $page );
		self::assertStringContainsString( 'aria-labelledby="cbuild-unlaid"', $page );
		self::assertSame( 0, substr_count( substr( $page, 0, (int) strpos( $page, 'id="cbuild-unlaid"' ) ), 'It has no layer image' ), 'none of them among what it found to fix' );
	}

	// Spec (configurator): "The Catalogue check says which variations share a photo, and so share a card" (D-281).
	public function test_variations_that_share_a_card_are_said_in_a_list_of_their_own_and_not_as_a_fix(): void {
		$kits  = new InMemoryKits();
		$looks = new InMemoryPartLooks();
		$kits->add( 5, KitDocuments::kit(), array( 'deck' => array( Builds::deck( '8.0', 11 ), Builds::deck( '8.25', 12 ) ) ) );
		$looks->facts = array(
			11 => new LookFact( 10, 1, 0, 'Board', array(), array(), false, 0, 0 ),
			12 => new LookFact( 10, 1, 0, 'Board', array(), array(), false, 0, 0 ),
		);
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withLooks( $looks );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) ) );
		self::assertStringContainsString( '<h2 id="cbuild-shared">Variations that share a card</h2>', $page );
		self::assertStringContainsString( 'Its variations 11 and 12 share a photo, so the builder shows them as one card in the slot &quot;Deck&quot; and asks for the rest after the pick.', $page );
		self::assertStringNotContainsString( 'thing to fix', $page, 'not counted among the things to fix' );
		self::assertSame( 0, substr_count( substr( $page, 0, (int) strpos( $page, 'id="cbuild-shared"' ) ), 'share a photo' ) );
	}

	// #116: parts the shop keeps out are listed apart, not as a fix, each with a link to the box that keeps it out.
	public function test_parts_kept_out_are_said_in_a_list_of_their_own_with_a_link_to_their_box(): void {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Kept deck' );
		$product->set_regular_price( '50' );
		$product->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$product->save();
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Kept trucks' );
		$parent->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '30' );
		$variation->save();
		$kits  = new InMemoryKits();
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withKeptOut( $this->service( PartsKeptOut::class ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) ) );
		self::assertStringContainsString( '<h2 id="cbuild-kept">Parts kept out of the builder</h2>', $page );
		self::assertStringContainsString( 'The check found nothing to fix.', $page );
		self::assertDoesNotMatchRegularExpression( '/found \d+ things? to fix/', $page, 'not counted among the things to fix' );
		self::assertStringContainsString( 'post=' . $product->get_id() . '&#038;action=edit#cbuild-spec-not-offered">Kept deck</a>', $page );
		self::assertStringContainsString( 'post=' . $parent->get_id() . '&#038;action=edit#cbuild-spec-not-offered">', $page, 'the variation\'s link is to its product\'s box' );
		self::assertStringContainsString( 'so no kit offers it or the product&#039;s other variations.', $page );
		self::assertSame( 0, substr_count( substr( $page, 0, (int) strpos( $page, 'id="cbuild-kept"' ) ), 'Not offered in the builder is ticked' ) );
		// A part kept out is in no kit, so its list has no Kit column of empty cells.
		self::assertStringNotContainsString( '<th scope="col">Kit</th>', substr( $page, (int) strpos( $page, 'id="cbuild-kept"' ) ), 'no Kit column' );
	}

	// Cowork's 1.7.0 review, F5 (#243): a variation's name, which WooCommerce writes from its product's title, holds
	// the title's curly apostrophe as an entity. The table prints its rows as text, so the name is decoded, as the
	// builder's cards decode it (PlainText::of()).
	public function test_a_parts_name_is_plain_text_in_the_table_and_on_the_page(): void {
		$kept  = self::keptPart( 'Philly&#8217;s deck' );
		$kits  = new InMemoryKits();
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withKeptOut( $this->service( PartsKeptOut::class ) );
		$this->signedInAs( 'shop_manager' );
		$page = self::checked( ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) ) );
		$rows = array_column( is_array( self::table()['rows'] ?? null ) ? self::table()['rows'] : array(), null, 'id' );
		self::assertSame( "Philly\u{2019}s deck", $rows[ (string) $kept->get_id() ]['part'] ?? null, 'the name as the builder\'s card reads it' );
		self::assertStringContainsString( "#cbuild-spec-not-offered\">Philly\u{2019}s deck</a>", $page, 'the page with no script reads it the same' );
	}

	// The M14 walkthrough (D-532): Site Health said 11 things to fix where the check said 43, the difference the sizes
	// only the 3D view assumes. They are listed apart, and the check's count of things to fix is Site Health's.
	public function test_a_size_only_the_3d_view_assumes_is_listed_apart_and_not_counted_as_a_thing_to_fix(): void {
		$kits = new InMemoryKits();
		$deck = array(
			'schema_version' => 1,
			'slots'          => array( array_values( KitDocuments::slots()['slots'] )[0] ),
		);
		$kit  = Kit::fromDocuments( $deck, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'view_3d' => true ) );
		// The first deck gives none of the 3D view's four sizes; the second gives them all, and no hole pattern.
		$kits->add( 5, $kit, array( 'deck' => array( Builds::deck( '8.0', 11 ), Parts::of( array( 'deck_width' => '8.25', 'deck_length' => '32', 'set_size' => 1, 'nose_length' => '7', 'tail_length' => '6.5', 'concave_depth' => '0.5', 'kick_angle' => 20 ), 12 ) ) ) );
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) ) );
		self::assertStringContainsString( 'The check found 1 thing to fix.', $page, 'the hole pattern, and not the 3D view\'s four sizes' );
		self::assertSame( 1, Health::catalogue( $check->run() )['findings'], 'Site Health counts the same' );
		self::assertStringContainsString( '<h2 id="cbuild-scene">Sizes the 3D view assumes</h2>', $page );
		self::assertStringContainsString( 'These parts leave out a size the 3D view draws, so it draws the usual one. Each is still offered, and needs no fix. Fill the size in on its Part specs to draw the part as it is.', $page );
		// Cowork's 1.4.0 review, F52 (#191): the deck's four sizes are one row that names them (D-633).
		self::assertSame( 1, substr_count( $page, 'are not filled in, so the 3D view draws the usual ones. The part is still offered.' ) );
		self::assertSame( 0, substr_count( substr( $page, 0, (int) strpos( $page, 'id="cbuild-scene"' ) ), 'The part is still offered.' ), 'none of them among what it found to fix' );
	}

	// The 3D view's notes alone are nothing to fix, and the notice says so above their list (D-532).
	public function test_the_3d_views_notes_alone_leave_nothing_to_fix(): void {
		$kits = new InMemoryKits();
		$deck = array(
			'schema_version' => 1,
			'slots'          => array( array_values( KitDocuments::slots()['slots'] )[0] ),
		);
		$kits->add( 5, Kit::fromDocuments( $deck, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'view_3d' => true ) ), array( 'deck' => array( Builds::deck( '8.0', 11 ) ) ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screen( $kits ) );
		self::assertStringContainsString( '<h2 id="cbuild-scene">Sizes the 3D view assumes</h2>', $page );
		self::assertDoesNotMatchRegularExpression( '/found (\d+ things?|nothing) to fix/', $page, 'no count, and no "nothing to fix" above a list to look at' );
		self::assertSame( 1, substr_count( $page, 'Nothing the check found keeps a part out of the builder.' ) );
	}

	// The auditor's M12 minor 6: with parts kept out and other lists below, the notice does not say there is nothing to
	// fix above a list of things to look at, and says once what it says.
	public function test_parts_kept_out_beside_another_list_leave_the_notice_that_list_reads_with(): void {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Kept deck' );
		$product->set_regular_price( '50' );
		$product->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$product->save();
		$kits  = new InMemoryKits();
		$looks = new InMemoryPartLooks();
		// A kit of the deck alone, so the shared card is all the check finds.
		$deck = array(
			'schema_version' => 1,
			'slots'          => array( array_values( KitDocuments::slots()['slots'] )[0] ),
		);
		$kits->add( 5, KitDocuments::kit( $deck ), array( 'deck' => array( Builds::deck( '8.0', 11 ), Builds::deck( '8.25', 12 ) ) ) );
		$looks->facts = array(
			11 => new LookFact( 10, 1, 0, 'Board', array(), array(), false, 0, 0 ),
			12 => new LookFact( 10, 1, 0, 'Board', array(), array(), false, 0, 0 ),
		);
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withLooks( $looks )->withKeptOut( $this->service( PartsKeptOut::class ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) ) );
		self::assertStringContainsString( '<h2 id="cbuild-shared">Variations that share a card</h2>', $page );
		self::assertStringContainsString( '<h2 id="cbuild-kept">Parts kept out of the builder</h2>', $page );
		self::assertStringNotContainsString( 'The check found nothing to fix.', $page );
		self::assertSame( 1, substr_count( $page, 'Nothing the check found keeps a part out of the builder.' ), (string) preg_replace( '/\s+/', ' ', substr( $page, (int) strpos( $page, 'notice' ) - 20, 600 ) ) );
	}

	public function test_parts_with_no_layer_image_have_their_own_list_cut_at_its_own_length(): void {
		// Cowork's M7 review, F4: on a large catalogue, the layer lines are reached however many other findings there are.
		$decks = array();
		for ( $id = 900001; $id <= 900000 + CheckScreen::SHOWN + 2; $id++ ) {
			$decks[] = Parts::of( array( 'deck_width' => '8.25' ), $id );
		}
		$kits = new InMemoryKits();
		$kits->add(
			5,
			KitDocuments::kit(),
			array(
				'deck'     => $decks,
				'trucks'   => array( Builds::truck( '149' ) ),
				'wheels'   => array( Builds::wheel( '54' ) ),
				'bearings' => array( Builds::bearings() ),
				'hardware' => array( Builds::bolts() ),
				'grip'     => array( Builds::grip() ),
				'risers'   => array( Builds::riser( '0.125' ) ),
			),
			'Complete'
		);
		$this->signedInAs( 'shop_manager' );
		$page    = self::checked( $this->screen( $kits ) );
		$section = substr( $page, (int) strpos( $page, 'id="cbuild-unlaid"' ) );
		self::assertStringContainsString( number_format_i18n( CheckScreen::SHOWN + 2 + 3 ) . ' parts the picture draws have no layer image.', $section, 'the decks, then the trucks, wheels and grip' );
		self::assertStringContainsString( 'And 5 more.', $section );
		self::assertSame( CheckScreen::SHOWN, substr_count( $section, 'It has no layer image' ) );
	}

	public function test_a_long_list_is_cut_and_says_how_many_more_there_are(): void {
		for ( $at = 0; $at < CheckScreen::SHOWN + 2; $at++ ) {
			$post = self::factory()->post->create( array( 'post_type' => 'product' ) );
			update_post_meta(
				$post,
				Options::META_SPEC_TABLE,
				array(
					'table' => 999999,
					'size'  => '1',
				)
			);
		}
		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screen() );
		self::assertStringContainsString( 'The check found ' . number_format_i18n( CheckScreen::SHOWN + 2 ) . ' things to fix.', $page );
		self::assertSame( CheckScreen::SHOWN + 1, substr_count( $page, '<tr>' ) );
		self::assertStringContainsString( 'And 2 more.', $page );
	}

	public function test_a_manager_starts_the_reindex_again_from_the_page_and_nobody_else_does(): void {
		$sent = static function ( CheckScreen $screen, bool $nonce = true ): string {
			$_POST['cbuild_action'] = 'reindex';
			unset( $_REQUEST['_wpnonce'] );
			if ( $nonce ) {
				$_REQUEST['_wpnonce'] = wp_create_nonce( CheckScreen::NONCE );
			}
			$screen->handle();
			return self::drawn( $screen );
		};
		// A reindex that stopped for good: the check says where to start it again, and the page has the button.
		$this->service( ReindexStore::class )->save( ( new ReindexState( ReindexState::FAILED, 0, 0, 1, null, false, ReindexState::MAX_FAILURES, 'gone' ) )->toArray() );
		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screen() );
		self::assertStringContainsString( 'Start it again with &quot;Read every part again&quot; on this page', $page );
		self::assertStringContainsString( '<input type="hidden" name="cbuild_action" value="reindex" />', $page );
		self::assertStringContainsString( 'id="cbuild-reindex" class="button" value="Read every part again"', $page );
		self::assertStringNotContainsString( 'Every part is being read again in the background', $page );

		$this->signedInAs( 'editor' );
		self::assertSame( '', $sent( $this->screen() ) );
		self::assertSame( ReindexState::FAILED, get_option( Options::REINDEX )['phase'], 'not for who cannot manage the shop' );

		$this->signedInAs( 'shop_manager' );
		try {
			$sent( $this->screen(), false );
			self::fail( 'The reindex was asked for without its nonce.' );
		} catch ( \WPDieException $stopped ) {
			self::assertSame( ReindexState::FAILED, get_option( Options::REINDEX )['phase'] );
		}

		$page = $sent( $this->screen() );
		self::assertStringContainsString( '<div class="notice notice-success inline" role="status"><p>Every part is being read again in the background', $page );
		self::assertStringContainsString( '<p>Last run on ', $page, 'the last run, kept, and not a new one (D-790)' );
		self::assertStringContainsString( 'value="Run the check again"', $page );
		self::assertSame( 2, get_option( Options::REINDEX )['run'] );
		self::assertSame( ReindexState::ROWS, get_option( Options::REINDEX )['phase'] );
		self::assertCount( 1, self::waiting( Options::JOB_REINDEX ) );
		self::work();
		self::assertSame( ReindexState::DONE, get_option( Options::REINDEX )['phase'] );
	}

	public function test_who_cannot_manage_the_shop_runs_nothing_and_sees_nothing_and_the_form_needs_its_nonce(): void {
		$this->signedInAs( 'editor' );
		$screen = $this->screen();
		self::assertSame( '', self::checked( $screen ) );

		$this->signedInAs( 'shop_manager' );
		try {
			self::checked( $this->screen(), false );
			self::fail( 'The check ran without its nonce.' );
		} catch ( \WPDieException $stopped ) {
			self::assertStringContainsString( 'expired', $stopped->getMessage() );
		}
		// Another action sent to the tab runs nothing.
		$_POST['cbuild_action'] = 'export';
		$_REQUEST['_wpnonce']   = wp_create_nonce( CheckScreen::NONCE );
		$screen                 = $this->screen();
		self::assertNull( $screen->handle() );
		self::assertStringNotContainsString( 'role="status"', self::drawn( $screen ) );
		self::assertSame( array(), $this->service( Kits::class )->all() );
		self::assertSame( array(), $this->service( Kits::class )->candidates( 1, 'deck' ) );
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

	/**
	 * The kit's table the page drawn last described, or null (D-633).
	 *
	 * @return array<string, mixed>|null
	 */
	private static function table(): ?array {
		return self::$described;
	}

	/**
	 * A kit of the deck alone, its 3D view on or off.
	 *
	 * @param bool $view Whether the kit offers the 3D view.
	 */
	private static function deckKit( bool $view ): Kit {
		$deck = array(
			'schema_version' => 1,
			'slots'          => array( array_values( KitDocuments::slots()['slots'] )[0] ),
		);
		return Kit::fromDocuments( $deck, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'view_3d' => $view ) );
	}

	/**
	 * A product kept out of the builder by its own box.
	 *
	 * @param string $name Its name.
	 */
	private static function keptPart( string $name ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '50' );
		$product->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$product->save();
		return $product;
	}

	public function test_every_finding_is_one_table_of_the_kit_that_opens_on_the_things_to_fix(): void {
		$kept = self::keptPart( 'Kept deck' );
		$kept->set_sku( 'KD-1' );
		$kept->save();
		$kits = new InMemoryKits();
		// The first deck gives none of the 3D view's sizes; the second gives them all, and no hole pattern.
		$kits->add( 5, self::deckKit( true ), array( 'deck' => array( Builds::deck( '8.0', 11 ), Parts::of( array( 'deck_width' => '8.25', 'deck_length' => '32', 'set_size' => 1, 'nose_length' => '7', 'tail_length' => '6.5', 'concave_depth' => '0.5', 'kick_angle' => 20 ), 12 ) ) ), 'Complete & co' );
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withKeptOut( $this->service( PartsKeptOut::class ) );
		$this->signedInAs( 'shop_manager' );
		$screen = ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock( 1795946520 ) ) )->withRuns( $this->service( CheckRuns::class ) );
		self::drawn( $screen );
		self::assertNull( self::table(), 'nothing to list before a run' );

		$page  = self::checked( $screen );
		$table = self::table() ?? array();
		self::assertSame( 'cbuild-findings', $table['id'] ?? null );
		self::assertSame( 'What it found', $table['label'] ?? null );
		$columns = array_column( is_array( $table['columns'] ?? null ) ? $table['columns'] : array(), null, 'id' );
		self::assertSame( array( 'part', 'sku', 'kit', 'slot', 'kind', 'says' ), array_keys( $columns ) );
		self::assertSame( array( 'out', 'disagree', 'assumed' ), $columns['kind']['shown'] ?? null, 'opens on the things to fix, as the notice counts them' );
		self::assertSame( array_keys( FindingsTable::kinds() ), array_column( $columns['kind']['elements'] ?? array(), 'value' ) );
		self::assertSame( array( 'assumed' ), $columns['kind']['added'] ?? null, '1.8.0\'s kind, which a view kept from 1.7.0 shows too (#258, D-2172)' );
		self::assertSame( array( 'Complete & co' ), array_column( $columns['kit']['elements'] ?? array(), 'value' ) );
		self::assertSame( array( 'Deck' ), array_column( $columns['slot']['elements'] ?? array(), 'value' ), 'the slot by its label' );
		self::assertTrue( $columns['part']['search'] ?? null );
		self::assertTrue( $columns['sku']['search'] ?? null, 'searched by name or SKU' );
		// The part's name as the title at every width, its SKU under it; what to fix held between two widths (D-1000).
		self::assertSame( array( 'title' => 'part', 'description' => 'sku' ), $table['titled'] ?? null );
		self::assertSame( array( 'says' => array( 'minWidth' => '16rem', 'maxWidth' => '24rem' ) ), $table['sized'] ?? null );
		self::assertSame( 'Search by name or SKU', $table['search'] ?? null );
		self::assertSame( array( 'column' => 'part', 'label' => 'Fix', 'named' => 'Fix %s' ), $table['opens'] ?? null );
		self::assertSame( array( 'title' => 'part', 'description' => 'says', 'columns' => array( 'kind' ) ), $table['narrow'] ?? null, 'a phone shows the part, what to fix under it, and the kind (D-792)' );
		// The saved views' scope in full, the server's to name (the 1.10.0 audit's ALL-I-10).
		self::assertSame( 'creative-skateboard-builder/check', $table['kept'] ?? null );
		self::assertSame( 'cbuild-offer', $table['picked']['submit'] ?? null );
		self::assertSame( 'cbuild_parts[]', $table['picked']['name'] ?? null );
		self::assertSame( array( 'kept' ), $table['picked']['values'] ?? null );
		self::assertSame( 'Parts picked: %s', $table['picked']['words']['count'] ?? null );
		$rows = array_column( is_array( $table['rows'] ?? null ) ? $table['rows'] : array(), null, 'kind' );
		// A rule's assumed spec keeps nothing out: the part is offered with a usual value assumed (#242, D-2008, D-2010).
		self::assertSame( array( 'assumed', 'scene', 'kept' ), array_keys( $rows ), 'the hole pattern, the 3D view\'s sizes and the part kept out, each a kind' );
		self::assertSame( 'Offered with a usual value assumed', FindingsTable::kinds()['assumed'] ?? null );
		self::assertSame( (string) $kept->get_id(), $rows['kept']['id'] ?? null, 'a part kept out is posted by its ID' );
		self::assertSame( 'Kept deck', $rows['kept']['part'] ?? null, 'the name alone, its SKU apart (D-1000)' );
		self::assertSame( 'KD-1', $rows['kept']['sku'] ?? null );
		self::assertSame( '', $rows['assumed']['sku'] ?? null, 'a finding about a part the shop has not has no SKU' );
		self::assertStringContainsString( 'Kept deck (KD-1)', $page, 'the page with no script names a part with its SKU in brackets' );
		self::assertStringEndsWith( '#cbuild-spec-not-offered', (string) ( $rows['kept']['link'] ?? '' ) );
		self::assertSame( 'Complete & co', $rows['assumed']['kit'] ?? null );
		self::assertSame( 'Deck', $rows['assumed']['slot'] ?? null );
		// The table and the server's lists sit in one form, with the nonce and the button the action presses.
		self::assertMatchesRegularExpression( '#<form method="post" action="[^"]*">\s*<input type="hidden" name="_wpnonce" value="[0-9a-f]+" />\s*<div class="cbuild-table" data-cbuild-table="cbuild-findings"><div class="cbuild-table__server">#', $page );
		self::assertStringContainsString( '<button type="submit" class="button" id="cbuild-offer" name="cbuild_action" value="offer">Offer in the builder again</button>', $page );
		// When it ran, in the site's time zone and in its own date and time formats (Zach, 29 Nov; D-653).
		update_option( 'timezone_string', 'America/Toronto' );
		update_option( 'date_format', 'F j, Y' );
		update_option( 'time_format', 'g:i a' );
		$page = self::checked( $screen );
		update_option( 'date_format', 'd/m/Y' );
		update_option( 'time_format', 'H\\hi' );
		$other = self::checked( $screen );
		update_option( 'date_format', '' );
		delete_option( 'time_format' );
		$none = self::checked( $screen );
		delete_option( 'timezone_string' );
		delete_option( 'date_format' );
		self::assertStringContainsString( '<p>Last run on November 29, 2026 at 5:02 am</p>', $page, 'in the site\'s time zone and formats' );
		self::assertStringContainsString( '<p>Last run on 29/11/2026 at 05h02</p>', $other, 'another site\'s formats' );
		self::assertStringContainsString( '<p>Last run on 2026-11-29 at 05:02</p>', $none, 'a site with no formats: numbers' );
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

	// The M15 walkthrough's #5 and #6 (D-791): each finding's Fix goes where it is put right, and a slot is named by its
	// label.
	public function test_each_findings_fix_goes_where_it_is_fixed(): void {
		$product = static function ( string $name, bool $stocked = true ): int {
			$part = new \WC_Product_Simple();
			$part->set_name( $name );
			$part->set_regular_price( '10' );
			$part->set_stock_status( $stocked ? 'instock' : 'outofstock' );
			return $part->save();
		};
		$deck  = $product( 'Bare deck' );
		$wheel = $product( 'Sold wheel', false );
		$stray = $product( 'Stray grip' );
		$kit   = $product( 'The kit' );
		$kits  = new InMemoryKits();
		$kits->add(
			$kit,
			KitDocuments::kit(
				presets: array(
					'schema_version' => 1,
					'presets'        => array(
						array(
							'name'  => 'Street',
							'picks' => array(
								'deck'     => $deck,
								'trucks'   => 149,
								'wheels'   => $wheel,
								'bearings' => 500,
								'hardware' => 600,
								'grip'     => $stray,
							),
						),
					),
				)
			),
			array(
				'deck'     => array( Parts::of( array( 'deck_length' => '32', 'set_size' => 1 ), $deck ) ),
				'trucks'   => array( Builds::truck( '149' ) ),
				'wheels'   => array( Parts::of( array( 'wheel_diameter' => '54', 'set_size' => 4 ), $wheel, 1000, '', false ) ),
				'bearings' => array( Builds::bearings() ),
				'hardware' => array( Builds::bolts() ),
				'grip'     => array( Builds::grip( '9', 701 ) ),
			),
			'Complete'
		);
		$this->signedInAs( 'shop_manager' );
		self::checked( ( new CheckScreen( $this->checkOf( $kits ), $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) ) );
		$rows  = is_array( self::table()['rows'] ?? null ) ? self::table()['rows'] : array();
		$where = array();
		foreach ( $rows as $row ) {
			$where[ $row['says'] ] = array( $row['part'], $row['link'] );
		}
		$edit = static fn( int $id ): string => (string) get_edit_post_link( $id, 'raw' );
		self::assertSame( array( 'Bare deck', $edit( $deck ) . '#cbuild-spec-deck-width' ), $where['Deck width is missing, so the part is not offered in the slot "Deck". Fill it in on its Part specs.'] ?? null, 'a missing spec, at its field' );
		self::assertSame( array( 'Sold wheel', $edit( $wheel ) . '#cbuild_stock' ), $where['The preset "Street" names it for the slot "Wheels", and it is sold out. Restock it, or choose another on the kit\'s Build tab under Presets.'] ?? null, 'a part sold out, at its stock' );
		self::assertSame( array( 'Stray grip', $edit( $kit ) . '#cbuild-kit-presets' ), $where['The preset "Street" names it for the slot "Grip", and it is not one of that slot\'s parts now. Choose another on the kit\'s Build tab under Presets.'] ?? null, 'a preset, on the kit\'s Presets card' );
		self::assertSame( array( 'The kit\'s slots', $edit( $kit ) . '#cbuild-kit-slots' ), $where['The slot "Risers" has no parts. Give it a category with parts in it, on the kit\'s Build tab under Slots.'] ?? null, 'a slot with no parts, on the kit\'s Slots card' );
		self::assertSame( array( 'The kit\'s slots', $edit( $kit ) . '#cbuild-kit-slots' ), $where['The slot "Wheels" has nothing in stock. Restock one of its parts, or give the slot more on the kit\'s Build tab under Slots.'] ?? null );
		self::assertSame( array( 'column' => 'part', 'label' => 'Fix', 'named' => 'Fix %s' ), self::table()['opens'] ?? null, 'each Fix named with its row for a screen reader' );
	}

	/**
	 * The check over these kits.
	 *
	 * @param Kits $kits The kits.
	 */
	private function checkOf( Kits $kits ): CatalogueCheck {
		return new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() );
	}

	// Cowork's 1.4.0 review, F52 (#191): a part's sizes the 3D view assumes are one row, naming them all.
	public function test_a_parts_sizes_the_3d_view_assumes_are_one_row_that_names_them_all(): void {
		$kits = new InMemoryKits();
		$kits->add( 5, self::deckKit( true ), array( 'deck' => array( Builds::deck( '8.0', 11 ), Builds::deck( '8.25', 12 ) ) ) );
		$this->signedInAs( 'shop_manager' );
		$page    = self::checked( $this->screen( $kits ) );
		$section = substr( $page, (int) strpos( $page, 'id="cbuild-scene"' ) );
		self::assertSame( 2, substr_count( $section, 'are not filled in, so the 3D view draws the usual ones. The part is still offered.' ), 'a row a deck' );
		self::assertSame( 0, substr_count( $page, 'is not filled in, so the 3D view draws the usual one.' ) );
		foreach ( array( 'Nose length', 'Tail length', 'Concave depth', 'Kick angle' ) as $size ) {
			self::assertSame( 2, substr_count( $section, $size ), $size );
		}
		$rows = array_values( array_filter( self::table()['rows'] ?? array(), static fn( array $row ): bool => 'scene' === $row['kind'] ) );
		self::assertCount( 2, $rows, 'the kit\'s table has a row a deck too' );
	}

	// Cowork's 1.4.0 review, F54 (#193; D-592): the check says when the 3D view's images are on another host.
	public function test_the_check_says_when_the_3d_views_images_are_on_another_host(): void {
		$said = 'The 3D view&#039;s images are on another host, cdn.example.com.';
		$kits = new InMemoryKits();
		$kits->add( 5, self::deckKit( true ), array( 'deck' => array() ) );
		$this->signedInAs( 'shop_manager' );
		self::assertStringNotContainsString( 'another host', self::drawn( $this->screen( $kits ) ), 'the shop\'s own host' );
		$cdn = static function ( array $uploads ): array {
			$uploads['baseurl'] = 'https://cdn.example.com/wp-content/uploads';
			return $uploads;
		};
		add_filter( 'upload_dir', $cdn );
		try {
			$drawn = self::drawn( $this->screen( $kits ) );
			self::assertStringContainsString( $said, $drawn );
			self::assertStringContainsString( 'on the page and at real size', $drawn, 'D-905: See it at real size shows the deck plain too' );
			$off = new InMemoryKits();
			$off->add( 5, self::deckKit( false ), array( 'deck' => array() ) );
			self::assertStringNotContainsString( 'another host', self::drawn( $this->screen( $off ) ), 'no kit offers the 3D view' );
		} finally {
			remove_filter( 'upload_dir', $cdn );
		}
	}

	// "Offer in the builder again" (Zach, 26 November): a box each with no script, the kit's action with one.
	public function test_parts_kept_out_are_offered_again_by_their_boxes_and_only_they_are_saved(): void {
		$own    = self::keptPart( 'Kept deck' );
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Kept trucks' );
		$parent->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$parent->save();
		$size = new \WC_Product_Variation();
		$size->set_parent_id( $parent->get_id() );
		$size->set_regular_price( '30' );
		$size->save();
		$other = self::keptPart( 'Left kept' );
		$free  = new \WC_Product_Simple();
		$free->set_name( 'Offered' );
		$free->save();
		$kits  = new InMemoryKits();
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withKeptOut( $this->service( PartsKeptOut::class ) );
		$screen = fn(): CheckScreen => ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $screen() );
		self::assertMatchesRegularExpression( '#<input type="checkbox" name="cbuild_parts\[\]" value="' . $own->get_id() . '" id="cbuild-pick-' . $own->get_id() . '" />\s*<label for="cbuild-pick-' . $own->get_id() . '" class="screen-reader-text">Kept deck</label>#', $page );
		self::assertStringContainsString( '<th scope="col">Pick</th>', $page );
		self::assertSame( 1, substr_count( $page, '<th scope="col">Pick</th>' ), 'only the parts kept out are picked' );

		// What the offer saves, it says it changed, so the builder's caches of those parts are emptied.
		$told = array();
		$tell = static function ( array $parts ) use ( &$told ): void {
			$told = array_merge( $told, $parts );
		};
		add_action( 'cbuild_parts_changed', $tell );
		$page   = self::offered( $screen(), array( (string) $own->get_id(), (string) $size->get_id(), (string) $free->get_id(), (string) $own->get_id() ) );
		self::assertStringContainsString( '<div class="notice notice-success inline" role="status"><p>2 parts are offered in the builder again.</p></div>', $page );
		self::assertStringContainsString( '<h2 id="cbuild-kept">Parts kept out of the builder</h2>', $page, 'the check ran again' );
		self::assertStringContainsString( 'Left kept', $page );
		self::assertStringNotContainsString( '>Kept deck</a>', $page );
		self::assertSame( '', (string) get_post_meta( $own->get_id(), Options::META_NOT_OFFERED, true ) );
		self::assertSame( '', (string) get_post_meta( $parent->get_id(), Options::META_NOT_OFFERED, true ), 'the variation\'s product\'s box' );
		self::assertSame( 'yes', get_post_meta( $other->get_id(), Options::META_NOT_OFFERED, true ), 'a part not picked keeps its box' );
		remove_action( 'cbuild_parts_changed', $tell );
		self::assertSame( array( $own->get_id(), $parent->get_id() ), $told, 'the part and the variation\'s product, and nothing that was not kept out' );

		// Pressed again, nothing picked is kept out.
		$page = self::offered( $screen(), array( (string) $own->get_id() ) );
		self::assertStringContainsString( 'None of the parts picked was kept out, so nothing changed.', $page );
	}

	// M15's audit: one press offers 100 parts at most, so a request never saves the kit's 5,000; the page says how many
	// picked were left for the next press, and the parts left are still listed, by name, to pick again (D-803).
	public function test_one_press_offers_a_hundred_parts_and_says_how_many_were_left(): void {
		$parts = array();
		for ( $n = 1; $n <= Offer::LIMIT + 2; $n++ ) {
			$parts[] = self::keptPart( sprintf( 'Kept part %03d', $n ) );
		}
		$kits   = new InMemoryKits();
		$check  = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withKeptOut( $this->service( PartsKeptOut::class ) );
		$screen = fn(): CheckScreen => ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
		$this->signedInAs( 'shop_manager' );

		self::assertSame( 100, Offer::LIMIT );
		$page  = self::offered( $screen(), array_map( static fn( \WC_Product $part ): string => (string) $part->get_id(), $parts ) );
		$still = array_values( array_filter( $parts, static fn( \WC_Product $part ): bool => 'yes' === get_post_meta( $part->get_id(), Options::META_NOT_OFFERED, true ) ) );
		self::assertCount( 2, $still, 'the first hundred picked saved, the rest left as they were' );
		self::assertSame( array( $parts[100]->get_id(), $parts[101]->get_id() ), array_map( static fn( \WC_Product $part ): int => $part->get_id(), $still ) );
		self::assertStringContainsString( '<div class="notice notice-success inline" role="status"><p>100 parts are offered in the builder again. 2 more parts picked were left for the next press: one press offers 100 at most.</p></div>', $page );
		self::assertStringContainsString( '>Kept part 101</a>', $page, 'a part left is named, to pick again' );
		self::assertStringContainsString( '>Kept part 102</a>', $page );

		$page = self::offered( $screen(), array( (string) $parts[100]->get_id() ) );
		self::assertStringContainsString( '<p>1 part is offered in the builder again.</p>', $page, 'nothing left, nothing said of it' );
	}

	/**
	 * Offer these parts again from the check's form, and draw the page.
	 *
	 * @param CheckScreen $screen The screen.
	 * @param mixed       $parts  What the form sends as the parts.
	 * @param bool        $nonce  Whether the form's nonce is sent.
	 */
	private static function offered( CheckScreen $screen, mixed $parts, bool $nonce = true ): string {
		$_POST['cbuild_action'] = 'offer';
		$_POST['cbuild_parts']  = $parts;
		unset( $_REQUEST['_wpnonce'] );
		if ( $nonce ) {
			$_REQUEST['_wpnonce'] = wp_create_nonce( CheckScreen::NONCE );
		}
		$screen->handle();
		return self::drawn( $screen );
	}

	// Audit, Security: what the form sends is not trusted. The nonce, the capability, the shape and each part are checked.
	public function test_a_hostile_offer_changes_nothing_it_may_not(): void {
		$kept   = self::keptPart( 'Kept deck' );
		$theirs = self::keptPart( 'Not theirs' );
		$kits   = new InMemoryKits();
		$check  = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->withKeptOut( $this->service( PartsKeptOut::class ) );
		$screen = fn(): CheckScreen => ( new CheckScreen( $check, $kits, $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
		$still  = static fn( \WC_Product $part ): string => (string) get_post_meta( $part->get_id(), Options::META_NOT_OFFERED, true );

		$this->signedInAs( 'customer' );
		self::assertSame( '', self::offered( $screen(), array( (string) $kept->get_id() ) ) );
		self::assertSame( 'yes', $still( $kept ), 'not for who cannot manage the shop' );

		$this->signedInAs( 'shop_manager' );
		try {
			self::offered( $screen(), array( (string) $kept->get_id() ), false );
			self::fail( 'The parts were offered without the nonce.' );
		} catch ( \WPDieException $stopped ) {
			self::assertSame( 'yes', $still( $kept ) );
		}
		$post = self::factory()->post->create();
		update_post_meta( $post, Options::META_NOT_OFFERED, 'yes' );
		foreach ( array( (string) $kept->get_id(), array( array( (string) $kept->get_id() ) ), array( '-' . $kept->get_id(), $kept->get_id() . 'x', '0x' . dechex( $kept->get_id() ), ' ' . $kept->get_id(), '' ), array( (string) $post, '999999999' ) ) as $sent ) {
			$page = self::offered( $screen(), $sent );
			self::assertStringContainsString( 'None of the parts picked was kept out, so nothing changed.', $page, (string) wp_json_encode( $sent ) );
			self::assertSame( 'yes', $still( $kept ), (string) wp_json_encode( $sent ) );
		}
		self::assertSame( 'yes', get_post_meta( $post, Options::META_NOT_OFFERED, true ), 'a post that is not a product is left alone' );

		// A manager who may not edit this product leaves it as it is.
		$deny = static function ( array $caps, string $cap, int $user, array $args ) use ( $theirs ): array {
			return in_array( $cap, array( 'edit_post', 'edit_product' ), true ) && ( $args[0] ?? 0 ) === $theirs->get_id() ? array( 'do_not_allow' ) : $caps;
		};
		add_filter( 'map_meta_cap', $deny, 10, 4 );
		try {
			$page = self::offered( $screen(), array( (string) $theirs->get_id(), (string) $kept->get_id() ) );
		} finally {
			remove_filter( 'map_meta_cap', $deny );
		}
		self::assertStringContainsString( '1 part is offered in the builder again.', $page );
		self::assertSame( 'yes', $still( $theirs ) );
		self::assertSame( '', $still( $kept ) );
	}
}
