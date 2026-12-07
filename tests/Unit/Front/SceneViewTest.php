<?php
/**
 * The 3D view's scene, for the builder's view.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Front\SceneView;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeBushingColours;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePartColours;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeWheelFaces;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeWheelPacks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * #139: the scene the view carries for the 3D view, only where the kit's 3D view is on: the domain's sizes, each drawn
 * part's texture after `cbuild_composed_layer` with the use `3d`, and `cbuild_scene` last (D-470, D-475).
 */
final class SceneViewTest extends TestCase {

	private const int KIT = 77;

	private const array PICKS = array(
		SlotKey::DECK     => 102,
		SlotKey::TRUCKS   => 144,
		SlotKey::WHEELS   => 302,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private InMemoryKits $kits;

	private InMemoryLayerImages $images;

	private InMemoryLayerRenditions $renditions;

	private FakeComposedLayers $layers;

	protected function setUp(): void {
		$this->kits       = new InMemoryKits();
		$this->images     = new InMemoryLayerImages();
		$this->renditions = new InMemoryLayerRenditions();
		$this->layers     = new FakeComposedLayers();
		$this->images->attachments = array( 102 => 10, 302 => 30, 701 => 70 );
		$this->images->images      = array(
			10 => new ImageFacts( 'image/png', 420, 1626, true ),
			30 => new ImageFacts( 'image/png', 200, 330, true ),
			70 => new ImageFacts( 'image/png', 230, 840, true ),
		);
		// The deck's renditions are made; the wheel's and the grip's are not yet.
		$deck = Shop::parts()[ SlotKey::DECK ][1];
		$this->renditions->make( 10, Renditions::drawn( SlotKey::DECK, $deck->specs, 420, 1626 ) );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'] );
	}

	/**
	 * The build's state on a kit with these settings.
	 *
	 * @param array<string, mixed>|null $settings The kit's settings document.
	 * @param array<string, int>        $picks    The picks.
	 */
	private function state( ?array $settings, array $picks = self::PICKS ): State {
		$this->kits->add( self::KIT, Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, $settings ), Shop::parts() );
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, $picks, null, State::REVIEW );
		self::assertNotNull( $state );
		return $state;
	}

	/**
	 * The scene, which there is.
	 *
	 * @param State $state The build's state.
	 * @return array<string, mixed>
	 */
	private function scene( State $state ): array {
		$scene = ( new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers ) )->of( $state );
		self::assertIsArray( $scene );
		return $scene;
	}

	public function test_there_is_no_scene_where_the_kits_3d_view_is_off_or_no_deck_is_picked(): void {
		$view = new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers );
		self::assertNull( $view->of( $this->state( null ) ), 'a kit saved before 1.4.0' );
		self::assertNull( $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => false ) ) ) );
		self::assertSame( array(), $this->layers->asked, 'nothing asked of another plugin' );
		self::assertNull( $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ), array() ) ), 'no deck' );
	}

	public function test_the_scene_is_the_domains_with_each_drawn_parts_texture_but_the_wheels(): void {
		$scene = $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );

		self::assertSame( 102, $scene['deck']['part'] );
		self::assertSame( 209550, $scene['deck']['width'], '8.25 in' );
		$made = $this->renditions->sources( 10, Renditions::drawn( SlotKey::DECK, Shop::parts()[ SlotKey::DECK ][1]->specs, 420, 1626 ) )['image/webp'];
		self::assertSame(
			array(
				'top'    => 'https://example.com/layer-70.png',
				'bottom' => $made[ count( $made ) - 1 ]['url'],
			),
			$scene['deck']['texture'],
			'the grip\'s own file, its renditions not made; the deck\'s largest rendition'
		);
		self::assertStringEndsWith( '.webp', $made[ count( $made ) - 1 ]['url'] );
		// #266 (D-2196): the wheels' picture is a side view, so it is no texture for a wheel; one with no face is plain.
		self::assertNull( $scene['wheels']['texture'], 'the wheels: their picture is a side view' );
		self::assertArrayHasKey( 'texture', $scene['wheels'], 'kept, for a plugin\'s own (D-806)' );
		self::assertSame( 'https://example.com/layer-70.png', $scene['grip']['texture'] );
		self::assertSame( array( 601, 25400 ), array( $scene['bolts']['part'], $scene['bolts']['length'] ) );
		self::assertNull( $scene['risers'] );
		self::assertSame(
			array(
				array( 102, SlotKey::DECK, self::KIT, '3d' ),
				array( 701, SlotKey::GRIP, self::KIT, '3d' ),
			),
			$this->sorted( $this->layers->asked ),
			'each drawn part with a layer image asked, for the 3D view; the wheels only where their photo is read'
		);
	}

	public function test_a_part_answered_other_than_as_it_is_has_no_texture(): void {
		$this->layers->answers = array(
			102 => array( '3d' => 'blurred' ),
			302 => array( '3d' => 'left_out' ),
			701 => array( 'cart' => 'left_out' ),
		);
		$scene = $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );

		self::assertNull( $scene['deck']['texture']['bottom'], 'blurred: no sharp texture shows what the answer hid' );
		self::assertNull( $scene['wheels']['texture'], 'left out' );
		self::assertSame( 'https://example.com/layer-70.png', $scene['grip']['texture'], 'another use\'s answer is not the 3D view\'s' );
		self::assertSame( 'https://example.com/layer-70.png', $scene['deck']['texture']['top'] );
	}

	public function test_a_part_with_no_layer_image_and_a_slot_with_no_part_have_no_texture(): void {
		$this->images->attachments = array();
		$scene                     = $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ), array( SlotKey::DECK => 102 ) ) );

		self::assertSame(
			array(
				'top'    => null,
				'bottom' => null,
			),
			$scene['deck']['texture']
		);
		self::assertSame( array( null, null, null ), array( $scene['trucks'], $scene['wheels'], $scene['grip'] ) );
		self::assertSame( array(), $this->layers->asked );
	}

	public function test_a_plugin_answers_last_and_an_answer_that_is_no_scene_is_passed_over(): void {
		$asked = array();
		$GLOBALS['cbuild_test_filters']['cbuild_scene'] = static function ( array $scene, int $kit, array $parts ) use ( &$asked ): array {
			$asked                    = array( $kit, $parts );
			$scene['trucks']['color'] = '#b8bcc2';
			return $scene;
		};
		$scene = $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertSame( '#b8bcc2', $scene['trucks']['color'] );
		self::assertSame( array( self::KIT, self::PICKS ), $asked, 'the kit, and the parts it was measured from' );

		foreach ( array( 'not a scene', array( 'deck' => 'none' ), array() ) as $answer ) {
			$GLOBALS['cbuild_test_filters']['cbuild_scene'] = static fn(): mixed => $answer;
			$scene = $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
			self::assertSame( 102, $scene['deck']['part'], 'the domain\'s scene kept' );
		}
	}

	/**
	 * What was asked, by part.
	 *
	 * @param list<array{int, string, int, string}> $asked What was asked.
	 * @return list<array{int, string, int, string}>
	 */
	private function sorted( array $asked ): array {
		usort( $asked, static fn( array $a, array $b ): int => $a[0] <=> $b[0] );
		return $asked;
	}

	public function test_the_wheels_face_is_their_photos_and_their_sides_take_the_treads_colour(): void {
		$faces        = new FakeWheelFaces();
		$faces->faces = array(
			302 => array(
				'url'   => 'https://example.com/wheel-768x768.jpg',
				'x'     => 625,
				'y'     => 625,
				'size'  => 8750,
				'tread' => '#c81e28',
			),
		);
		$view  = ( new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers ) )->withFaces( $faces );
		$scene = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );

		self::assertIsArray( $scene );
		self::assertSame(
			array(
				'url'  => 'https://example.com/wheel-768x768.jpg',
				'x'    => 625,
				'y'    => 625,
				'size' => 8750,
			),
			$scene['wheels']['face']
		);
		self::assertSame( '#c81e28', $scene['wheels']['color'], 'the tread\'s colour, for the sides and the inner face' );
		self::assertSame( array( 302 ), $faces->asked );
	}

	public function test_the_wheels_have_no_face_where_their_photo_gives_none_or_their_picture_is_held_back(): void {
		$faces        = new FakeWheelFaces();
		$view         = ( new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers ) )->withFaces( $faces );
		$scene        = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertIsArray( $scene );
		self::assertNull( $scene['wheels']['face'], 'no face read' );
		self::assertNull( $scene['wheels']['color'] );

		// The 1.6.0 audit's S1-11 (D-1124): a refused photo says why, for the Catalogue check; the view draws no face.
		$faces->faces = array( 302 => array( 'refused' => 'not_face_on' ) );
		$refused      = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertIsArray( $refused );
		self::assertNull( $refused['wheels']['face'], 'a refused photo gives no face' );
		self::assertNull( $refused['wheels']['color'] );

		$faces->faces          = array( 302 => array( 'url' => 'https://example.com/wheel.jpg', 'x' => 0, 'y' => 0, 'size' => 10000, 'tread' => '#000000' ) );
		$this->layers->answers = array( 302 => array( '3d' => 'blurred' ) );
		$held                  = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertIsArray( $held );
		self::assertNull( $held['wheels']['face'], 'the photo is held back with the layer, as cbuild_composed_layer answered' );
		self::assertNull( $held['wheels']['color'] );
	}

	// M15's audit: where cbuild_scene gives the wheels a texture of its own, the photo's face no longer stands over it.
	// A face the plugin sets itself, or a texture it leaves as it was, keeps the face (D-806).
	public function test_a_wheel_texture_a_plugin_gives_is_drawn_over_the_photos_face(): void {
		$faces        = new FakeWheelFaces();
		$faces->faces = array( 302 => array( 'url' => 'https://example.com/wheel.jpg', 'x' => 0, 'y' => 0, 'size' => 10000, 'tread' => '#c81e28' ) );
		$view         = ( new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers ) )->withFaces( $faces );
		$state        = $this->state( array( 'schema_version' => 1, 'view_3d' => true ) );

		$GLOBALS['cbuild_test_filters']['cbuild_scene'] = static function ( array $scene ): array {
			$scene['wheels']['texture'] = 'https://example.com/urethane.webp';
			return $scene;
		};
		$theirs = $view->of( $state );
		self::assertIsArray( $theirs );
		self::assertSame( 'https://example.com/urethane.webp', $theirs['wheels']['texture'] );
		self::assertNull( $theirs['wheels']['face'], "the plugin's texture is drawn, not the photo" );

		$GLOBALS['cbuild_test_filters']['cbuild_scene'] = static function ( array $scene ): array {
			$scene['wheels']['texture'] = 'https://example.com/urethane.webp';
			$scene['wheels']['face']    = array( 'url' => 'https://example.com/their-face.jpg', 'x' => 1, 'y' => 1, 'size' => 9000 );
			return $scene;
		};
		$both = $view->of( $state );
		self::assertIsArray( $both );
		self::assertSame( 'https://example.com/their-face.jpg', $both['wheels']['face']['url'] ?? null, 'a face the plugin gives itself is kept' );

		$GLOBALS['cbuild_test_filters']['cbuild_scene'] = static function ( array $scene ): array {
			$scene['trucks']['color'] = '#b8bcc2';
			return $scene;
		};
		$same = $view->of( $state );
		self::assertIsArray( $same );
		self::assertSame( 'https://example.com/wheel.jpg', $same['wheels']['face']['url'] ?? null, 'the texture left as it was, the face kept' );
	}

	// L3-3 and L3-4 (D-1953): the hanger, the bearings and the bolts take the colour their photos show, as the domain
	// names it; the baseplate is raw metal; a part whose photo gives none, or with no reader, has none, and the view
	// draws its usual colour.
	public function test_the_hanger_bearings_and_bolts_take_their_photos_colours_and_the_baseplate_is_raw(): void {
		$colours          = new FakePartColours();
		$colours->colours = array(
			144 => array( 'finish' => 'gold', 'color' => PartColour::GOLD ),
			501 => array( 'finish' => 'colour', 'color' => '#c81e28' ),
			601 => array( 'finish' => 'black', 'color' => PartColour::BLACK ),
		);
		$view  = ( new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers ) )->withColours( $colours );
		$scene = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ), self::PICKS + array( SlotKey::BEARINGS => 501 ) ) );
		self::assertIsArray( $scene );
		self::assertSame( array( 'gold', PartColour::GOLD ), array( $scene['trucks']['finish'], $scene['trucks']['color'] ), 'the hanger' );
		self::assertSame( PartColour::RAW, $scene['trucks']['baseplate']['color'], 'the baseplate, raw' );
		self::assertSame( array( 'part' => 501, 'color' => '#c81e28', 'finish' => 'colour' ), $scene['bearings'] );
		self::assertSame( array( 'black', PartColour::BLACK ), array( $scene['bolts']['finish'], $scene['bolts']['color'] ), 'the bolts\' heads' );
		self::assertSame( array( 144, 601, 501 ), $colours->asked, 'each coloured part asked once' );

		$colours->colours = array();
		$plain            = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertIsArray( $plain );
		self::assertSame( array( null, null ), array( $plain['trucks']['finish'], $plain['trucks']['color'] ), 'a photo that gives none' );
		self::assertSame( PartColour::RAW, $plain['trucks']['baseplate']['color'] );
		self::assertNull( $plain['bearings'], 'no bearings picked' );
		self::assertSame( array( null, null ), array( $plain['bolts']['finish'], $plain['bolts']['color'] ) );

		$none = $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ), self::PICKS + array( SlotKey::BEARINGS => 501 ) ) );
		self::assertSame( array( null, null ), array( $none['trucks']['finish'], $none['trucks']['color'] ), 'no reader' );
		self::assertSame( array( 'part' => 501, 'color' => null, 'finish' => null ), $none['bearings'] );
		self::assertSame( PartColour::RAW, $none['trucks']['baseplate']['color'] );
	}

	// D-2011 (m18-notes, 3D realism 2): the bushings in the colour the trucks' `bushing_colour` spec names, and null,
	// the view's usual urethane, where they name none or there is no reader, as a view a 1.7.0 container built has.
	public function test_the_bushings_take_the_colour_the_trucks_spec_names(): void {
		$bushings         = new FakeBushingColours();
		$bushings->fields = array( 144 => array( 'bushing_colour' => 'red' ) );
		$view             = ( new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers ) )->withBushings( $bushings );
		$scene            = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertIsArray( $scene );
		self::assertSame( array( 'color' => '#c8312f' ), $scene['trucks']['bushings'], 'red urethane' );
		self::assertSame( array( 144 ), $bushings->asked, 'the trucks alone asked' );

		$bushings->fields = array();
		$plain            = $view->of( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertIsArray( $plain );
		self::assertSame( array( 'color' => null ), $plain['trucks']['bushings'], 'none named' );

		$none = $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) );
		self::assertSame( array( 'color' => null ), $none['trucks']['bushings'], 'no reader' );
	}

	// L3-5 (m18-notes, 3D realism 4; D-1954): a pack of four wheels gives each wheel its own face, in the scene's
	// places' order; a wheel that is no pack gives none and keeps its one face. The faces are held back with the photo
	// where `cbuild_composed_layer` holds the picture back, and a texture a plugin gives clears them as it clears the face.
	public function test_a_wheel_packs_four_faces_go_on_the_scene_and_are_held_back_with_its_picture(): void {
		$four         = array(
			array( 'url' => 'https://example.com/orange.jpg', 'x' => 625, 'y' => 625, 'w' => 8750, 'h' => 8750, 'tread' => '#f08a24' ),
			array( 'url' => 'https://example.com/purple.jpg', 'x' => 600, 'y' => 610, 'w' => 8800, 'h' => 8800, 'tread' => '#7a3cc8' ),
			array( 'url' => 'https://example.com/blue.jpg', 'x' => 625, 'y' => 625, 'w' => 8750, 'h' => 8750, 'tread' => '#1e50c8' ),
			array( 'url' => 'https://example.com/grey.jpg', 'x' => 625, 'y' => 625, 'w' => 8750, 'h' => 8750, 'tread' => '#8a8a8a' ),
		);
		$packs        = new FakeWheelPacks();
		$packs->faces = array( 302 => $four );
		$view         = ( new SceneView( new LayerArtwork( $this->images, $this->renditions ), $this->layers ) )->withPacks( $packs );
		$state        = $this->state( array( 'schema_version' => 1, 'view_3d' => true ) );
		$scene        = $view->of( $state );
		self::assertIsArray( $scene );
		self::assertSame( $four, $scene['wheels']['faces'] );
		self::assertNull( $scene['wheels']['face'], 'no single face without a reader' );
		self::assertSame( array( 302 ), $packs->asked );
		self::assertSame( array( self::KIT ), $packs->kits, 'the kit named, so a listed wheel it no longer takes gives none (D-2193)' );

		$packs->faces = array();
		self::assertSame( array(), $view->of( $state )['wheels']['faces'] ?? null, 'no pack: none' );

		$packs->faces          = array( 302 => $four );
		$this->layers->answers = array( 302 => array( '3d' => 'blurred' ) );
		self::assertSame( array(), $view->of( $state )['wheels']['faces'] ?? null, 'held back with the layer' );
		self::assertSame( array( 302, 302 ), $packs->asked, 'and not read' );

		$this->layers->answers                          = array();
		$GLOBALS['cbuild_test_filters']['cbuild_scene'] = static function ( array $scene ): array {
			$scene['wheels']['texture'] = 'https://example.com/urethane.webp';
			return $scene;
		};
		self::assertSame( array(), $view->of( $state )['wheels']['faces'] ?? null, "the plugin's texture is drawn, not the pack's photos" );

		$GLOBALS['cbuild_test_filters']['cbuild_scene'] = static function ( array $scene ): array {
			$scene['wheels']['texture'] = 'https://example.com/urethane.webp';
			$scene['wheels']['faces']   = array( array( 'url' => 'https://example.com/theirs.jpg', 'x' => 0, 'y' => 0, 'w' => 10000, 'h' => 10000, 'tread' => '#000000' ) );
			return $scene;
		};
		self::assertSame( 'https://example.com/theirs.jpg', $view->of( $state )['wheels']['faces'][0]['url'] ?? null, 'faces the plugin gives itself are kept' );
		unset( $GLOBALS['cbuild_test_filters']['cbuild_scene'] );
		self::assertSame( array(), $this->scene( $state )['wheels']['faces'], 'no packs reader: none' );
	}

	public function test_a_scene_with_no_faces_given_has_none(): void {
		self::assertNull( $this->scene( $this->state( array( 'schema_version' => 1, 'view_3d' => true ) ) )['wheels']['face'] );
	}
}
