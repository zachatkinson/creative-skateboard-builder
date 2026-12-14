<?php
/**
 * The builder's picture of the board, and the deck cards drawn with it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardPicture;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\DeckThumbnail;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\LayerFile;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\SceneView;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;

/**
 * Spec, The picture: each layer placed by its share of the board, the top, the side each step opens on, the deck
 * cards' pictures and the 3D view's scene (from BuilderTest, split by job, D-3466).
 */
final class BuilderPictureTest extends BuilderTestCase {

	// #139 (D-470): the view carries the 3D view's scene where the kit's 3D view is on and a deck is picked, and has no
	// `scene` otherwise; the builder it was given on keeps none (D-208).
	public function test_the_view_carries_the_scene_only_where_the_kits_3d_view_is_on(): void {
		$scene = new SceneView( new LayerArtwork( $this->layers, $this->renditions ), new FakeComposedLayers() );
		$link  = BuildLink::read( array( 'deck' => '102' ) );
		self::assertArrayNotHasKey( 'scene', ( $this->builder()->withScene( $scene )->show( self::KIT, $link, self::BASE ) ?? array() )['view'] ?? array(), 'a kit saved before 1.4.0' );

		$this->kits->add( self::KIT, Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'view_3d' => true ) ), Shop::parts() );
		$view = ( $this->builder()->withScene( $scene )->show( self::KIT, $link, self::BASE ) ?? array() )['view'] ?? array();
		self::assertSame( 102, $view['scene']['deck']['part'] ?? null );
		self::assertArrayNotHasKey( 'scene', $this->show( $link )['view'], 'a builder given no scene' );
	}

	// Spec (configurator): Settings (D-255), the stage's side and the board's size on a desktop.
	public function test_the_kits_layout_puts_the_stage_on_its_side_at_its_size(): void {
		self::assertSame( array( 'stageRight' => false, 'balanced' => false, 'subtle' => false ), $this->show( new BuildLink() )['view']['layout'], 'left, large and playful unless the kit says' );
		$kit = Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, array( 'schema_version' => 1, 'stage_side' => 'right', 'board_size' => 'balanced', 'motion' => 'subtle' ) );
		$this->kits->add( self::KIT, $kit, Shop::parts() );
		self::assertSame( array( 'stageRight' => true, 'balanced' => true, 'subtle' => true ), $this->show( new BuildLink() )['view']['layout'] );
	}

	public function test_the_picture_says_nothing_under_it_at_a_blank_start_where_the_summary_says_it(): void {
		// Cowork's review, minor 15: "Nothing is chosen yet." showed twice, under the picture and in the summary.
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$blank = $this->show( new BuildLink() )['view'];
		self::assertFalse( $blank['picture']['captioned'] );
		self::assertTrue( $blank['summary']['empty'] );

		$begun = $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['view'];
		self::assertTrue( $begun['picture']['captioned'] );
		self::assertStringStartsWith( 'The build so far: Deck: ', $begun['picture']['description'] );
	}

	// Spec, The picture: "Each part that has a layer image is drawn to scale"; the bar's small picture becomes the
	// board (plan, milestone 7; D-195).
	public function test_the_board_places_each_layer_as_a_share_of_it_and_the_bar_shows_the_same_board(): void {
		$this->layers->attachments = array(
			101 => 11,
			149 => 49,
		);
		$this->layers->images      = array(
			11 => new ImageFacts( 'image/png', 420, 1626, true ),
			49 => new ImageFacts( 'image/png', 432, 160, true ),
		);
		$this->renditions->make( 11, Renditions::drawn( SlotKey::DECK, Shop::parts()[ SlotKey::DECK ][0]->specs, 420, 1626 ) );
		$view  = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 149, SlotKey::WHEELS => 302 ), null, SlotKey::BEARINGS ) )['view'];
		$board = $view['picture']['board'];
		self::assertTrue( $board['shown'] );
		self::assertSame( array( 'deck-1', 'trucks-1', 'trucks-2' ), array_column( $board['layers'], 'key' ) );
		self::assertMatchesRegularExpression( '#^--cbuild-board-ratio:\d+ / 8128000$#', $board['style'] );
		self::assertSame( '--cbuild-layer-x:2.9412%;--cbuild-layer-y:0%;--cbuild-layer-width:94.1176%;--cbuild-layer-height:100%', $board['layers'][0]['style'], 'an 8 in deck centred on a board as wide as the 8.5 in axle, end to end' );
		self::assertSame( 'cbuild-board__layer cbuild-board__layer--deck', $board['layers'][0]['classes'] );
		self::assertSame( array( 'high', 'auto', 'auto' ), array_column( $board['layers'], 'priority' ), 'the deck is fetched first' );
		self::assertStringContainsString( ', (min-height: 960px) ', $board['layers'][0]['sizes'] );
		self::assertStringStartsWith( '(max-width: 560px) calc(', $board['layers'][0]['sizes'], 'the stacked board first (ALL-D-2, D-2977)' );
		self::assertSame( array( 'image/webp' ), array_column( $board['layers'][0]['sources'], 'type' ) );
		self::assertSame( $board['layers'][0]['sizes'], $board['layers'][0]['sources'][0]['sizes'] );
		self::assertSame( array(), $board['layers'][1]['sources'], 'the trucks\' renditions are not made yet' );
		self::assertSame( 'https://example.com/layer-49.png', $board['layers'][1]['src'] );

		$items = array_column( $view['picture']['items'], 'drawn', 'key' );
		self::assertTrue( $items[ SlotKey::DECK ] && $items[ SlotKey::TRUCKS ] );
		self::assertFalse( $items[ SlotKey::WHEELS ], 'a part with no layer image keeps its labelled photo' );
		// Both reviews of milestone 7: a hidden photo that is eager is still fetched, at high priority, against the
		// deck's layer. A drawn deck's photo waits, and the layer alone is fetched first.
		self::assertSame( array( 'lazy', 'auto' ), array( $view['picture']['items'][0]['loading'], $view['picture']['items'][0]['priority'] ), 'the drawn deck\'s hidden photo' );

		self::assertArrayNotHasKey( 'board', $view['bar'], 'the bar draws no board: the stage stays in view (S6-3)' );
	}

	// The arithmetic of each layer's place and the sizes it is fetched at, where a share is not a whole number of
	// pixels: the board rounds each width up, so a rendition is never fetched smaller than it is drawn.
	public function test_each_layer_is_placed_and_sized_by_its_share_of_the_board_rounded_up(): void {
		$this->layers->attachments = array(
			102 => 11,
			139 => 49,
			301 => 31,
		);
		$this->layers->images      = array(
			11 => new ImageFacts( 'image/png', 420, 1626, true ),
			49 => new ImageFacts( 'image/png', 432, 160, true ),
			31 => new ImageFacts( 'image/png', 200, 200, true ),
		);
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 102, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301 ), null, SlotKey::WHEELS ) )['view'];
		$board = $view['picture']['board'];
		self::assertSame( '--cbuild-board-ratio:2095500 / 8128000', $board['style'], 'an 8.25 in deck, wider than the axle' );
		self::assertSame(
			array(
				'(max-width: 560px) calc(25.7812vw - 12.375px), (max-width: 1023px) 132px, (min-height: 960px) 149px, 15.4688vh',
				'(max-width: 560px) calc(25vw - 12px), (max-width: 1023px) 128px, (min-height: 960px) 144px, 15vh',
				'(max-width: 560px) calc(25vw - 12px), (max-width: 1023px) 128px, (min-height: 960px) 144px, 15vh',
				'(max-width: 560px) calc(3.8386vw - 1.8425px), (max-width: 1023px) 20px, (min-height: 960px) 23px, 2.3031vh',
				'(max-width: 560px) calc(3.8386vw - 1.8425px), (max-width: 1023px) 20px, (min-height: 960px) 23px, 2.3031vh',
				'(max-width: 560px) calc(3.8386vw - 1.8425px), (max-width: 1023px) 20px, (min-height: 960px) 23px, 2.3031vh',
				'(max-width: 560px) calc(3.8386vw - 1.8425px), (max-width: 1023px) 20px, (min-height: 960px) 23px, 2.3031vh',
			),
			array_column( $board['layers'], 'sizes' ),
			'576 pixels at most, and 60 % of the screen\'s height, times each layer\'s width over the board\'s length: 148.5 and 22.1 are 149 and 23; and stacked, 512 pixels at most and the window\'s width less 48 (ALL-D-2, D-2977): 19.7 is 20'
		);
		self::assertSame(
			array(
				'--cbuild-layer-x:0%;--cbuild-layer-y:0%;--cbuild-layer-width:100%;--cbuild-layer-height:100%',
				'--cbuild-layer-x:1.5152%;--cbuild-layer-y:19.7422%;--cbuild-layer-width:96.9697%;--cbuild-layer-height:9.375%',
				'--cbuild-layer-x:1.5152%;--cbuild-layer-y:70.8828%;--cbuild-layer-width:96.9697%;--cbuild-layer-height:9.375%',
				'--cbuild-layer-x:1.5152%;--cbuild-layer-y:21.2309%;--cbuild-layer-width:14.889%;--cbuild-layer-height:6.3976%',
				'--cbuild-layer-x:83.5958%;--cbuild-layer-y:21.2309%;--cbuild-layer-width:14.889%;--cbuild-layer-height:6.3976%',
				'--cbuild-layer-x:1.5152%;--cbuild-layer-y:72.3715%;--cbuild-layer-width:14.889%;--cbuild-layer-height:6.3976%',
				'--cbuild-layer-x:83.5958%;--cbuild-layer-y:72.3715%;--cbuild-layer-width:14.889%;--cbuild-layer-height:6.3976%',
			),
			array_column( $board['layers'], 'style' ),
			'each place a share of the board\'s width across and its length along'
		);
	}

	// Issue #46, settled on 17 November 2026: the deck's top "from its own layer image's shape: the cut-out's
	// transparency is the outline, used as a CSS mask"; "the grip's layer image becomes a swatch filled into the deck's
	// shape, nose to tail"; "bolt heads are drawn at the deck's holes"; "the grip step turns the board to the top".
	public function test_the_top_is_the_decks_outline_filled_with_the_grip_and_bolt_heads_and_the_grip_step_shows_it(): void {
		$this->topArt();
		$picks = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301, SlotKey::BEARINGS => 501, SlotKey::HARDWARE => 601, SlotKey::GRIP => 701 );
		$view  = $this->show( new BuildLink( $picks, null, SlotKey::GRIP ) )['view'];

		$picture = $view['picture'];
		self::assertTrue( $picture['turnable'] );
		self::assertTrue( $picture['turned'], 'the grip step shows the top' );
		self::assertSame( array( 'under' => 'Underside', 'top' => 'Top' ), $picture['sides'], 'a button a side (F28, #128)' );
		self::assertSame( array( 'under' => 'Seen from underneath.', 'top' => 'Seen from the top.' ), $picture['seen'] );

		$top = $picture['top'];
		self::assertTrue( $top['shown'] );
		self::assertSame( $picture['board']['style'], $top['style'], 'the same board, the other way up' );
		self::assertSame( array( 'deck-1', 'grip-1', 'hardware-1', 'hardware-2', 'hardware-3', 'hardware-4', 'hardware-5', 'hardware-6', 'hardware-7', 'hardware-8' ), array_column( $top['layers'], 'key' ), 'the wheels and trucks have no layer image' );
		self::assertSame( 'cbuild-board__layer cbuild-board__layer--grip', $top['layers'][1]['classes'] );

		// The deck's largest WebP rendition is the outline of the deck and of the grip over it.
		$mask = $picture['board']['layers'][0]['sources'][0]['srcset'];
		self::assertMatchesRegularExpression( '#(?:^|, )(https://example\.com/11-\d+x\d+\.webp) \d+w$#', $mask );
		preg_match( '#(https://example\.com/11-\d+x\d+\.webp) \d+w$#', $mask, $largest );
		self::assertSame( '--cbuild-layer-x:0%;--cbuild-layer-y:0%;--cbuild-layer-width:100%;--cbuild-layer-height:100%;--cbuild-mask:url("' . $largest[1] . '")', $top['layers'][0]['style'], 'the deck alone is maple in its own shape' );
		self::assertSame( '--cbuild-layer-x:0%;--cbuild-layer-y:0%;--cbuild-layer-width:100%;--cbuild-layer-height:100%;--cbuild-mask:url("' . $largest[1] . '");--cbuild-image:url("https://example.com/layer-71.png")', $top['layers'][1]['style'], 'the grip\'s own file, its renditions not made' );
		self::assertStringEndsWith( ';--cbuild-image:url("https://example.com/layer-61.png")', $top['layers'][2]['style'] );
		self::assertStringStartsWith( '--cbuild-layer-x:', $top['layers'][2]['style'] );
		self::assertStringNotContainsString( '--cbuild-mask', $top['layers'][2]['style'], 'a bolt head is its own image' );

		$items = array_column( $picture['items'], 'drawn', 'key' );
		self::assertTrue( $items[ SlotKey::GRIP ] && $items[ SlotKey::HARDWARE ], 'drawn on the top, so no labelled photo' );

		$after = $this->show( new BuildLink( $picks, null, BuildLink::REVIEW ) )['view']['picture'];
		self::assertFalse( $after['turned'], 'and back after it' );
		self::assertTrue( $after['turnable'] );
		$before = $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['view']['picture'];
		self::assertSame( array( true, false ), array( $before['turnable'], $before['turned'] ), 'a step before the grip shows the underside' );
		self::assertSame( array( 'deck-1' ), array_column( $before['top']['layers'], 'key' ), 'the plain top, maple in the deck\'s shape' );
	}

	// Cowork's review of 1.1.0, F27 (#127): "Each step opens on its part's side: deck, trucks and wheels underneath;
	// hardware and grip on top; review underneath." The hardware step showed the underside, where no bolt head is drawn.
	public function test_each_step_of_the_kit_opens_on_the_side_its_part_is_seen_on(): void {
		$this->topArt();
		$picks = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301, SlotKey::BEARINGS => 501, SlotKey::HARDWARE => 601, SlotKey::GRIP => 701 );
		$sides = array();
		foreach ( array_merge( array_column( KitDocuments::slots()['slots'], 'key' ), array( BuildLink::REVIEW ) ) as $step ) {
			$picture        = $this->show( new BuildLink( $picks, null, $step ) )['view']['picture'];
			$sides[ $step ] = $picture['turnable'] ? ( $picture['turned'] ? 'top' : 'underside' ) : 'no top';
		}
		self::assertSame(
			array(
				SlotKey::DECK     => 'underside',
				SlotKey::TRUCKS   => 'underside',
				SlotKey::WHEELS   => 'underside',
				SlotKey::RISERS   => 'underside',
				SlotKey::BEARINGS => 'underside',
				SlotKey::HARDWARE => 'top',
				SlotKey::GRIP     => 'top',
				BuildLink::REVIEW => 'underside',
			),
			$sides
		);
	}

	/**
	 * #82 (Cowork's 1.0.0 F3): a deck with no layer image drew no board, and its photo was a thumbnail in the corner of
	 * the stage. Its photo takes the board's place, at the board's size, with every other part's labelled photo below
	 * it, as the review shows them: a truck drawn with no deck under it says nothing. A drawn deck is the board, as
	 * before, and a deck with no photo either leaves the picture as it was.
	 */
	public function test_a_deck_with_no_layer_image_stands_in_for_the_board_by_its_photo_and_the_rest_show_their_photos(): void {
		$this->layers->attachments = array( 149 => 49 );
		$this->layers->images      = array( 49 => new ImageFacts( 'image/png', 432, 160, true ) );
		$view                      = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::TRUCKS => 149 ), null, SlotKey::WHEELS ) )['view'];
		$picture                   = $view['picture'];
		self::assertTrue( $picture['hero'] );
		self::assertFalse( $picture['board']['shown'], 'the trucks are not drawn on no deck' );
		self::assertSame( array(), $picture['board']['layers'] );
		self::assertFalse( $picture['sided'] );
		self::assertSame( array( SlotKey::DECK => false, SlotKey::TRUCKS => false ), array_column( $picture['items'], 'drawn', 'key' ), 'each part by its labelled photo' );
		self::assertSame( array( 'eager', 'high' ), array( $picture['items'][0]['loading'], $picture['items'][0]['priority'] ), 'the deck\'s photo is the largest paint' );
		self::assertSame(
			array( 'https://shop.test/101-large.jpg', 600, 1200, 'https://shop.test/101-large.jpg 600w' ),
			array( $picture['items'][0]['src'], $picture['items'][0]['width'], $picture['items'][0]['height'], $picture['items'][0]['srcset'] ),
			'at the board\'s size, uncropped: the card\'s thumbnail may be a square crop'
		);
		self::assertSame( 'https://shop.test/149.jpg', $picture['items'][1]['src'], 'the rest as the review shows them' );

		$this->layers->attachments = array( 101 => 11 );
		$this->layers->images      = array( 11 => new ImageFacts( 'image/png', 420, 1626, true ) );
		$drawn                     = $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['view']['picture'];
		self::assertFalse( $drawn['hero'], 'a deck with a layer image is the board' );
		self::assertTrue( $drawn['board']['shown'] );

		$this->layers->attachments = array();
		self::assertFalse( $this->show( new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::TRUCKS ) )['view']['picture']['hero'], 'Part 102 has no photo' );
		self::assertFalse( $this->show( new BuildLink() )['view']['picture']['hero'], 'nothing picked' );
	}

	/**
	 * Cowork's 1.0.0 review, F18 (#103): "a grip's layer image should be the whole sheet, drawn like a deck's artwork:
	 * once, at the sheet's real size, centred on the deck nose to tail, clipped to the deck's outline, under the bolt
	 * heads"; "keep drawing an image as narrow as a 1-inch strip the old way so a swatch saved under 1.0.x still works".
	 * The grip keeps the deck's box and its outline as the mask, so it is cut where the deck is; a sheet is drawn once,
	 * centred, at its size against the deck's. The test above is the old swatch, 51 by 1,626, repeated as before.
	 */
	public function test_a_grip_sheet_is_drawn_once_at_its_size_centred_on_the_deck_and_a_swatch_is_repeated_as_before(): void {
		$this->topArt();
		$this->layers->images[71] = new ImageFacts( 'image/webp', 460, 1687, false );
		$picks                    = array( SlotKey::DECK => 101, SlotKey::GRIP => 701, SlotKey::HARDWARE => 601 );
		$top                      = $this->show( new BuildLink( $picks, null, SlotKey::GRIP ) )['view']['picture']['top'];

		self::assertSame( array( 'deck-1', 'grip-1' ), array_slice( array_column( $top['layers'], 'key' ), 0, 2 ), 'under the bolt heads' );
		$deck = $top['layers'][0]['style'];
		$grip = $top['layers'][1]['style'];
		self::assertStringStartsWith( '--cbuild-layer-x:0%;--cbuild-layer-y:0%;--cbuild-layer-width:100%;--cbuild-layer-height:100%;--cbuild-mask:', $grip, 'the deck\'s box and outline' );
		self::assertStringContainsString( substr( $deck, strpos( $deck, '--cbuild-mask:' ) ), $grip );
		// The usual 9 by 33 in sheet on Part 101's 8 by 32 in deck.
		self::assertStringEndsWith( ';--cbuild-image:url("https://example.com/layer-71.png");--cbuild-grip-size:112.5% 103.125%', $grip );

		$this->layers->images[71] = new ImageFacts( 'image/png', 51, 1626, true );
		$top                      = $this->show( new BuildLink( $picks, null, SlotKey::GRIP ) )['view']['picture']['top'];
		self::assertStringNotContainsString( '--cbuild-grip-size', $top['layers'][1]['style'], 'a 1-inch swatch from 1.0.x is repeated nose to tail' );
	}

	// The slow deck swap (M11, D-308): a deck's card carries the files and sizes its board's image will be drawn with,
	// the same the picture uses once it is picked, so the store fetches the very file the stage will ask for.
	public function test_a_deck_card_carries_the_files_and_sizes_the_picture_will_draw_its_board_with(): void {
		$this->topArt();
		$cards   = array_column( $this->show( new BuildLink( array(), null, SlotKey::DECK ) )['view']['step']['options'], 'preload', 'id' );
		$picture = $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['view']['picture']['board']['layers'][0];
		$sets    = array_column( $picture['sources'], 'srcset', 'type' );
		self::assertSame(
			array(
				'shown' => true,
				'src'   => $picture['src'],
				'avif'  => $sets['image/avif'] ?? '',
				'webp'  => $sets['image/webp'],
				'sizes' => $picture['sizes'],
			),
			$cards[101]
		);
		self::assertSame( array( 'shown' => false, 'src' => '', 'avif' => '', 'webp' => '', 'sizes' => '' ), $cards[102], 'a deck with no layer image' );
	}

	// Cowork's 1.0.0 review, F14 (#99): "a compact card on the deck step. Use the deck's layer image as the small
	// picture where it has one, since it's cut out and sits on the card's own colour, and the product photo otherwise."
	// The card draws the deck upright, 112 CSS pixels (7rem) tall, so its `sizes` is that height times the image's
	// shape, 420 by 1,626: 29px. The WebP renditions made for the picture are the files it chooses from.
	public function test_a_deck_card_is_compact_and_draws_the_decks_layer_image_small_or_its_photo_where_it_has_none(): void {
		$this->topArt();
		$step    = $this->show( new BuildLink( array(), null, SlotKey::DECK ) )['view']['step'];
		$cards   = array_column( $step['options'], null, 'id' );
		$picture = $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['view']['picture']['board']['layers'][0];
		$sets    = array_column( $picture['sources'], 'srcset', 'type' );

		self::assertTrue( $step['compact'], 'the deck step lists compact cards' );
		self::assertSame(
			array( true, true, $picture['src'], $sets['image/webp'], '29px', $picture['width'], $picture['height'] ),
			array( $cards[101]['hasImage'], $cards[101]['drawn'], $cards[101]['src'], $cards[101]['srcset'], $cards[101]['sizes'], $cards[101]['width'], $cards[101]['height'] ),
			'the layer image, upright and small, from the renditions the picture has'
		);
		self::assertSame(
			array( true, false, 'https://shop.test/103.jpg', 300, 300 ),
			array( $cards[103]['hasImage'], $cards[103]['drawn'], $cards[103]['src'], $cards[103]['width'], $cards[103]['height'] ),
			'a deck with no layer image shows its photo'
		);

		$trucks = $this->show( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['view']['step'];
		self::assertFalse( $trucks['compact'], 'other steps keep their cards' );
		self::assertSame( array( false ), array_values( array_unique( array_column( $trucks['options'], 'drawn' ) ) ) );
	}

	// A layer image with no WebP rendition is the full file the shop uploaded, too large for a card's small picture: the
	// card keeps the photo, and the picture draws the board as before.
	public function test_a_deck_card_keeps_its_photo_where_its_layer_image_has_no_small_rendition(): void {
		$this->topArt();
		$this->renditions->forget( 11 );
		$card = array_column( $this->show( new BuildLink( array(), null, SlotKey::DECK ) )['view']['step']['options'], null, 'id' )[101];
		self::assertSame( array( false, 'https://shop.test/101.jpg' ), array( $card['drawn'], $card['src'] ) );

		// An image with no pixels across or along has no shape to draw at, rather than dividing by nothing.
		$drawn = new \ReflectionMethod( DeckThumbnail::class, 'drawn' );
		$board = static fn( int $width, int $height ): array => array(
			'layers' => array(
				array(
					'image' => array(
						'src'     => 'https://shop.test/deck.png',
						'width'   => $width,
						'height'  => $height,
						'sources' => array( array( 'type' => 'image/webp', 'srcset' => 'https://shop.test/deck.webp 105w' ) ),
					),
				),
			),
		);
		self::assertNull( $drawn->invoke( null, $board( 420, 0 ) ) );
		self::assertNull( $drawn->invoke( null, $board( 0, 1626 ) ) );
		$sized = $drawn->invoke( null, $board( 420, 1626 ) );
		self::assertIsArray( $sized );
		self::assertSame( '29px', $sized['sizes'] );
		// Rounded up, never down: 112 × 410 / 1626 is 28.24, and a card 28 pixels wide would be drawn short of its box.
		$up = $drawn->invoke( null, $board( 410, 1626 ) );
		self::assertIsArray( $up );
		self::assertSame( '29px', $up['sizes'] );
	}

	/**
	 * A deck's board as the answer carries it, for its card's preload and small picture: one layer, its image's sources
	 * as given.
	 *
	 * @param int          $height  The board's height.
	 * @param string       $src     The image's own file.
	 * @param list<mixed>  $sources The image's sources.
	 * @return array<string, mixed>
	 */
	private static function deckBoard( int $height, string $src, array $sources ): array {
		return array(
			'width'  => 2159000,
			'height' => $height,
			'layers' => array(
				array(
					'width' => 2159000,
					'image' => array(
						'src'     => $src,
						'width'   => 420,
						'height'  => 1626,
						'sources' => $sources,
					),
				),
			),
		);
	}

	// D-308 and F14: what a deck's card preloads and draws small is read from the answer as it is. A board with no
	// height, or an image with no file, preloads nothing, rather than dividing by nothing or asking for no address;
	// and a source that is not a map is not read.
	public function test_a_deck_cards_preload_and_small_picture_need_a_height_a_file_and_sources_that_are_maps(): void {
		$preload = new \ReflectionMethod( DeckThumbnail::class, 'preload' );
		$drawn   = new \ReflectionMethod( DeckThumbnail::class, 'drawn' );
		$webp    = array(
			'type'   => 'image/webp',
			'srcset' => 'https://shop.test/deck.webp 105w',
		);
		$none    = array(
			'shown' => false,
			'src'   => '',
			'avif'  => '',
			'webp'  => '',
			'sizes' => '',
		);
		self::assertSame( $none, $preload->invoke( null, self::deckBoard( 0, 'https://shop.test/deck.png', array( $webp ) ) ), 'no height' );
		self::assertSame( $none, $preload->invoke( null, self::deckBoard( 8128000, '', array( $webp ) ) ), 'no file' );
		$shown = $preload->invoke( null, self::deckBoard( 8128000, 'https://shop.test/deck.png', array( $webp ) ) );
		self::assertTrue( $shown['shown'] );
		self::assertSame( 'https://shop.test/deck.webp 105w', $shown['webp'] );

		$object = (object) $webp;
		self::assertSame( '', $preload->invoke( null, self::deckBoard( 8128000, 'https://shop.test/deck.png', array( $object ) ) )['webp'], 'an object is not a source' );
		self::assertNull( $drawn->invoke( null, self::deckBoard( 8128000, 'https://shop.test/deck.png', array( $object ) ) ), 'nor one to draw small' );
	}

	// F18, #103: a grip's sheet is sized against the deck it covers, and a deck with no size across or along gives it no
	// size, rather than dividing by nothing. A swatch, at most an eighth as wide as it is long, has none: it repeats.
	public function test_a_grips_sheet_is_sized_against_a_deck_with_a_size_and_a_swatch_has_none(): void {
		$sheet = new \ReflectionMethod( BoardPicture::class, 'sheet' );
		$grip  = static fn( int $across, int $along ): array => array(
			'width'  => 2286000,
			'height' => 8382000,
			'image'  => array(
				'width'  => $across,
				'height' => $along,
			),
		);
		$deck  = static fn( int $across, int $along ): array => array(
			'width'  => $across,
			'height' => $along,
		);
		self::assertSame( '', $sheet->invoke( null, $grip( 900, 3300 ), $deck( 0, 8128000 ) ), 'no width across' );
		self::assertSame( '', $sheet->invoke( null, $grip( 900, 3300 ), $deck( 2159000, 0 ) ), 'no length along' );
		self::assertSame( '', $sheet->invoke( null, $grip( 100, 800 ), $deck( 2159000, 8128000 ) ), 'an eighth as wide as it is long: a swatch' );
		self::assertNotSame( '', $sheet->invoke( null, $grip( 101, 800 ), $deck( 2159000, 8128000 ) ), 'a little wider: a sheet' );
	}

	public function test_a_deck_with_no_layer_image_has_no_top_to_turn_to_even_on_the_grip_step(): void {
		$this->topArt();
		$this->layers->attachments = array( 701 => 71 );
		$picture                   = $this->show( new BuildLink( array( SlotKey::DECK => 101, SlotKey::GRIP => 701 ), null, SlotKey::GRIP ) )['view']['picture'];

		self::assertSame( array( false, false, false ), array( $picture['turnable'], $picture['turned'], $picture['top']['shown'] ) );
		self::assertSame( array(), $picture['top']['layers'] );
	}

	/**
	 * The top from an answer as it is: a board with no width or no length draws no top, rather than dividing by
	 * nothing; the first deck layer's image is the outline; and a source that is not a map is not read.
	 */
	public function test_the_top_needs_a_size_takes_the_first_decks_outline_and_reads_only_sources_that_are_maps(): void {
		$top    = new \ReflectionMethod( BoardPicture::class, 'top' );
		$layer  = static fn( string $slot, string $src, array $sources = array() ): array => array(
			'slot'   => $slot,
			'part'   => 9,
			'x'      => 0,
			'y'      => 0,
			'width'  => 216,
			'height' => 813,
			'image'  => array(
				'src'     => $src,
				'sources' => $sources,
			),
		);
		$layers = array( $layer( SlotKey::DECK, 'https://shop.test/first.png' ), $layer( SlotKey::DECK, 'https://shop.test/second.png' ) );
		foreach ( array( array( 216, 0 ), array( 0, 813 ) ) as list( $width, $height ) ) {
			$drawn = $top->invoke( null, array( 'width' => $width, 'height' => $height, 'top' => $layers ), 77 );
			self::assertSame( array( false, '', array() ), array( $drawn['shown'], $drawn['style'], $drawn['layers'] ), "a board {$width} by {$height}" );
		}

		$drawn = $top->invoke( null, array( 'width' => 216, 'height' => 813, 'top' => $layers ), 77 );
		self::assertStringEndsWith( '--cbuild-mask:url("https://shop.test/first.png")', $drawn['layers'][1]['style'], 'the first deck\'s outline, for every layer' );

		$object = (object) array( 'type' => 'image/webp', 'srcset' => 'https://shop.test/object.webp 216w' );
		$drawn  = $top->invoke( null, array( 'width' => 216, 'height' => 813, 'top' => array( $layer( SlotKey::DECK, 'https://shop.test/own.png', array( $object ) ) ) ), 77 );
		self::assertStringEndsWith( '--cbuild-mask:url("https://shop.test/own.png")', $drawn['layers'][0]['style'], 'the image\'s own file' );
	}

	public function test_an_address_is_written_into_a_style_as_a_quoted_url_that_nothing_in_it_can_close(): void {
		$url = new \ReflectionMethod( LayerFile::class, 'url' );
		self::assertSame( 'url("https://shop.test/a%20b%22c%5C)%0A.png?x=1&y=(2)")', $url->invoke( null, "https://shop.test/a b\"c\\)\n.png?x=1&y=(2)" ) );
	}

	public function test_a_picture_with_no_width_or_no_length_draws_no_board(): void {
		foreach ( array( array( 0, 8128000 ), array( 2095500, 0 ), array( 0, 0 ) ) as [ $width, $length ] ) {
			$picture = array(
				'width'  => $width,
				'height' => $length,
				'layers' => array(
					array(
						'slot'   => SlotKey::DECK,
						'part'   => 101,
						'x'      => 0,
						'y'      => 0,
						'width'  => 2032000,
						'height' => 8128000,
					),
				),
			);
			$board   = ( new \ReflectionMethod( BoardPicture::class, 'board' ) )->invoke( null, $picture, self::KIT );
			self::assertSame( array( 'shown' => false, 'style' => '', 'layers' => array() ), $board, $width . ' by ' . $length );
		}
	}
}
