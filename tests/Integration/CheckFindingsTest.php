<?php
/**
 * The Catalogue check's findings: each list and the kit's table, and where each Fix goes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingsTable;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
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
 * that no longer fit and slots with nothing in stock; each row links to the field that fixes it. Resilience: a failure
 * shows in the Catalogue check. What is not a thing to fix, kept-out parts, shared cards and the 3D view's notes, is
 * listed apart.
 */
final class CheckFindingsTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\DrawsTheCheckScreen;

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

	/**
	 * A deck slot's two variations, 11 and 12.
	 *
	 * @return array<string, list<\CreativeBranding\SkateboardBuilder\Domain\Kit\Part>>
	 */
	private static function twoDecks(): array {
		return array( 'deck' => array( Builds::deck( '8.0', 11 ), Builds::deck( '8.25', 12 ) ) );
	}

	/**
	 * Looks that give variations 11 and 12 one photo, and so one card (D-3514).
	 */
	private static function oneCard(): InMemoryPartLooks {
		$looks        = new InMemoryPartLooks();
		$looks->facts = array(
			11 => new LookFact( 10, 1, 0, 'Board', array(), array(), false, 0, 0 ),
			12 => new LookFact( 10, 1, 0, 'Board', array(), array(), false, 0, 0 ),
		);
		return $looks;
	}

	// Spec (configurator): "The Catalogue check says which variations share a photo, and so share a card" (D-281).
	public function test_variations_that_share_a_card_are_said_in_a_list_of_their_own_and_not_as_a_fix(): void {
		$kits = new InMemoryKits();
		$kits->add( 5, KitDocuments::kit(), self::twoDecks() );
		$check = $this->checkOf( $kits )->withLooks( self::oneCard() );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screenOver( $check, $kits ) );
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
		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->keptOutScreens()() );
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
		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->keptOutScreens()() );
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
		$check = $this->checkOf( $kits );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screenOver( $check, $kits ) );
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
		// A kit of the deck alone, so the shared card is all the check finds.
		$deck = array(
			'schema_version' => 1,
			'slots'          => array( array_values( KitDocuments::slots()['slots'] )[0] ),
		);
		$kits->add( 5, KitDocuments::kit( $deck ), self::twoDecks() );
		$check = $this->checkOf( $kits )->withLooks( self::oneCard() )->withKeptOut( $this->service( PartsKeptOut::class ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screenOver( $check, $kits ) );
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
		$kits->add( 5, KitDocuments::kit(), Builds::slotsWith( $decks ), 'Complete' );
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

	public function test_every_finding_is_one_table_of_the_kit_that_opens_on_the_things_to_fix(): void {
		$kept = self::keptPart( 'Kept deck' );
		$kept->set_sku( 'KD-1' );
		$kept->save();
		$kits = new InMemoryKits();
		// The first deck gives none of the 3D view's sizes; the second gives them all, and no hole pattern.
		$kits->add( 5, self::deckKit( true ), array( 'deck' => array( Builds::deck( '8.0', 11 ), Parts::of( array( 'deck_width' => '8.25', 'deck_length' => '32', 'set_size' => 1, 'nose_length' => '7', 'tail_length' => '6.5', 'concave_depth' => '0.5', 'kick_angle' => 20 ), 12 ) ) ), 'Complete & co' );
		$check = $this->checkOf( $kits )->withKeptOut( $this->service( PartsKeptOut::class ) );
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
}
