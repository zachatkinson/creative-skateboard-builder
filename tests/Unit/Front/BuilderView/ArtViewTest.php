<?php
/**
 * The editor's view of a placed graphic, field by field, as its template binds it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtView;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use CreativeBranding\SkateboardBuilder\Words\ArtWords;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlaceWords;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Spec: The editor (A2). The deck, 8.25 by 32 in, seen nose up in micrometres round its middle, in a frame of its bleed
 * and half an inch each way; a 1 by 4 graphic 8 in wide, turned a quarter, so it crosses both rails of the safe area;
 * two truck holes, neither on the deck's diagonal, so across and along can't be mistaken for each other.
 */
final class ArtViewTest extends TestCase {

	private const TOKEN = 'abcdefabcdefabcdefabcdefabcdef12';

	/**
	 * The frame: the bleed, 215900 by 819150, and 12700 each way.
	 */
	private const FRAME = array( 241300, 844550 );

	public function test_a_placed_graphic_gives_the_editor_every_field_its_template_binds(): void {
		$holes  = array( array( -21000, 160000 ), array( 21000, -150000 ) );
		$placed = $this->placed( new DeckSize( 209550, 812800, $holes ), new Placement( 1000, -2000, 203200, 90 ) );
		$view   = ArtView::of( $placed );
		self::assertSame(
			array(
				'shown'      => true,
				'kit'        => 7,
				'deck'       => 101,
				'token'      => self::TOKEN,
				'src'        => 'https://shop.test/wp-json/cbuild/v1/graphics/' . self::TOKEN . '?size=view&nonce=nonce-cbuild_graphic_read_' . self::TOKEN,
				'at'         => '1000,-2000,203200,90',
				'place'      => array(
					'x'      => 1000,
					'y'      => -2000,
					'width'  => 203200,
					'height' => 812800,
					'turn'   => 90,
				),
				'pixels'     => array(
					'width'  => 2400,
					'height' => 9600,
				),
				'dpi'        => 300,
				'band'       => 'sharp',
				'orderable'  => true,
				'resolution' => ArtWords::resolution( $placed->placed ),
				'edges'      => array( 'left', 'right' ),
				// Past the safe area at both rails, but leaving them bare near the ends: the blank is said, not the cut (the
				// pre-audit walkthrough's defect 9, D-3298).
				'safe'       => '',
				// Turned a quarter, 8 in along the deck: short of the ends and, near them, of the rails (#343, D-3181).
				'bare'       => 'The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.',
				// What the editor says aloud: the sentences not empty, put together by the server, not the script (U-1, D-3545),
				// the placement first (#411, D-4101).
				'spoken'     => PlaceWords::of( $placed->placed->placement, $placed->size, new ArtSize( 2400, 9600 ) ) . ' ' . ArtWords::resolution( $placed->placed ) . ' The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.',
				'box'        => '-120650 -422275 241300 844550',
				'image'      => array(
					'x'         => -101600,
					'y'         => -406400,
					'width'     => 203200,
					'height'    => 812800,
					'transform' => 'translate(1000 -2000) rotate(90)',
				),
				'styles'     => array(
					'frame'   => 'aspect-ratio:241300/844550;inline-size:calc(var(--cbuild-graphic-room,70vh)*241300/844550)',
					// The graphic's box, -100600 across and -408400 along from the middle, from the frame's corner.
					'outside' => LayerPlace::of( 20050, 13875, 203200, 812800, ...self::FRAME ) . ';rotate:90deg',
					'bleed'   => LayerPlace::of( 12700, 12700, 215900, 819150, ...self::FRAME ) . ';border-radius:50%/13.1783%',
					'art'     => LayerPlace::of( 7350, 1175, 203200, 812800, 215900, 819150 ) . ';rotate:90deg',
					'cut'     => LayerPlace::of( 15875, 15875, 209550, 812800, ...self::FRAME ) . ';border-radius:50%/12.8906%',
					'safe'    => LayerPlace::of( 22225, 22225, 196850, 800100, ...self::FRAME ) . ';border-radius:50%/12.3016%',
					'deck'    => LayerPlace::of( 4175, -2000, 203200, 812800, 209550, 812800 ) . ';rotate:90deg',
					'shape'   => 'aspect-ratio:209550/812800;border-radius:50%/12.8906%',
					'holes'   => array(
						array(
							'key'   => 0,
							'style' => LayerPlace::of( 99650, 582275, 0, 0, ...self::FRAME ),
						),
						array(
							'key'   => 1,
							'style' => LayerPlace::of( 141650, 272275, 0, 0, ...self::FRAME ),
						),
					),
				),
				'guides'     => array(
					'cut'   => array(
						'x'      => -104775,
						'y'      => -406400,
						'width'  => 209550,
						'height' => 812800,
						'rx'     => 104775,
					),
					'bleed' => array(
						'x'      => -107950,
						'y'      => -409575,
						'width'  => 215900,
						'height' => 819150,
						'rx'     => 107950,
					),
					'safe'  => array(
						'x'      => -98425,
						'y'      => -400050,
						'width'  => 196850,
						'height' => 800100,
						'rx'     => 98425,
					),
					'holes' => array(
						array(
							'key' => 0,
							'cx'  => -21000,
							'cy'  => 160000,
						),
						array(
							'key' => 1,
							'cx'  => 21000,
							'cy'  => -150000,
						),
					),
				),
			),
			$view
		);
		self::assertSame( 'left', $view['edges'][0], 'the safe area\'s edges as their codes, not the cases' );
		self::assertNotSame( '', $view['resolution'] );
		self::assertNotSame( '', $view['bare'], 'the rails bare near the ends: the blank is said, and the cut held back (D-3298)' );
	}

	// A frame or an outline with no size is drawn against one of a micrometre, and its ends' share of nought, so a deck
	// whose size the scene doesn't know yet draws its graphic and guides rather than dividing by nought.
	// The pre-audit walkthrough's defects 9 and 10 (D-3297, D-3298): a 1,000 by 4,000 px graphic as uploaded, at Fit to
	// deck on an 8.0 by 32 in deck, is 126 DPI. Fit to deck makes it no sharper, so the advice names Smaller alone; and
	// it leaves every edge bare, so the editor says that, not that the same edges may be cut off. Larger than Fit, the
	// advice names both; filled, it covers the deck and says where it may be cut off.
	public function test_the_editor_names_only_what_would_help_and_says_one_thing_of_each_edge(): void {
		$deck   = new DeckSize( 203200, 812800, array() );
		$art    = new ArtSize( 1000, 4000 );
		$view   = static fn( Placement $at ): array => ArtView::of( new PlacedGraphic( 7, 101, new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 1000, 4000, 5, new DateTimeImmutable( '@1800000000' ), 0 ), $deck, PlacedArt::check( $deck, $art, $at ) ) );
		$fitted = $view( \CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing::fit( $deck, $art, 0 ) );
		self::assertSame( 'It may print a little soft: 125 DPI at print size. Smaller makes it sharper, or you can order it as it is.', $fitted['resolution'] );
		self::assertSame( '', $fitted['safe'] );
		self::assertSame( 'The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.', $fitted['bare'] );
		self::assertSame( array( 'nose', 'tail', 'left', 'right' ), $fitted['edges'], 'the edges past the safe area, as before' );
		$larger = $view( new Placement( 0, 0, 220000, 0 ) );
		self::assertStringContainsString( 'Smaller or Fit to deck makes it sharper', $larger['resolution'] );
		$filled = $view( \CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing::fill( $deck, $art, 0 ) );
		self::assertSame( '', $filled['bare'] );
		self::assertSame( 'Part of your graphic is outside the safe area at the nose, the tail, the left rail and the right rail. It may be cut off there.', $filled['safe'] );
		self::assertStringContainsString( 'Fit to deck', $filled['resolution'], 'filled, Fit to deck makes it smaller' );
		// Said aloud as one, by ListWords' pattern, each empty sentence left out (U-1, D-3545).
		self::assertSame( ListWords::sentencesOf( array( PlaceWords::of( \CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing::fit( $deck, $art, 0 ), $deck, $art ), $fitted['resolution'], $fitted['bare'] ) ), $fitted['spoken'] );
		self::assertSame( ListWords::sentencesOf( array( PlaceWords::of( \CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing::fill( $deck, $art, 0 ), $deck, $art ), $filled['resolution'], $filled['safe'] ) ), $filled['spoken'] );
		// #411 (D-4101): a move changes what is said, so each placement is said once.
		self::assertStringStartsWith( 'Your graphic is', $fitted['spoken'] );
		self::assertNotSame( $view( new Placement( 3175, 0, 101600, 0 ) )['spoken'], $view( new Placement( 6350, 0, 101600, 0 ) )['spoken'] );
	}

	public function test_a_deck_with_no_size_draws_without_dividing_by_nought(): void {
		$styles = ArtView::of( $this->placed( new DeckSize( 0, 0, array() ), new Placement( 0, 0, 6350, 0 ) ) )['styles'];
		// The graphic, 6350 by 25400, on the deck's own box of nought by nought, measured against one by one.
		self::assertSame( LayerPlace::of( -3175, -12700, 6350, 25400, 1, 1 ) . ';rotate:0deg', $styles['deck'] );
		self::assertSame( 'aspect-ratio:0/0;border-radius:50%/0%', $styles['shape'] );
		self::assertSame( LayerPlace::of( 15875, 15875, 0, 0, 31750, 31750 ) . ';border-radius:50%/0%', $styles['cut'] );
		// The safe area of a deck with no size is the margins' inside out, 12700 short each way: its ends' share is of one.
		self::assertSame( LayerPlace::of( 22225, 22225, -12700, -12700, 31750, 31750 ) . ';border-radius:50%/-635000%', $styles['safe'] );
	}

	// The 1.11.0 audit's ALL-D-6 (D-3408): the empty view has every field the placed one has, at every depth, so the
	// template binds the same paths; each is empty, and the box is a frame of nothing.
	public function test_with_nothing_placed_the_editor_binds_the_same_fields_empty(): void {
		$placed = ArtView::of( $this->placed( new DeckSize( 209550, 812800, array( array( 0, 160000 ) ) ), new Placement( 0, 0, 203200, 0 ) ) );
		$none   = ArtView::none();
		self::assertSame( self::shape( $placed ), self::shape( $none ) );
		self::assertSame( '0 0 0 0', $none['box'] );
		unset( $none['box'] );
		array_walk_recursive(
			$none,
			static function ( mixed $leaf, string|int $key ): void {
				self::assertContains( $leaf, array( 0, '', false ), (string) $key );
			}
		);
	}

	/**
	 * A view's fields, by key at every depth, a list counted as one: what a template binds.
	 *
	 * @param array<mixed> $view The view.
	 * @return array<mixed>
	 */
	private static function shape( array $view ): array {
		if ( array_is_list( $view ) ) {
			return array();
		}
		return array_map( static fn( mixed $value ): mixed => is_array( $value ) ? self::shape( $value ) : 'leaf', $view );
	}

	/**
	 * The 1.10.0 cohesion review's COH-T-4 (D-3106): the editor's script draws a move at once as the server will answer
	 * it (`assets/src/builder/graphic/place.ts`), restating these styles and their rounding. Each case here, the
	 * server's styles for a placement, is written to `tests/Fixtures/art-styles.json`, and `tests/js/graphic-place.test.ts`
	 * holds the script's to them, so the two can't part. `CBUILD_WRITE_ART_STYLES=1` writes the file again, on purpose
	 * only.
	 */
	public function test_the_styles_the_editors_script_draws_a_move_with_are_the_servers(): void {
		$narrow = new DeckSize( 209550, 812800, array( array( -21000, 160000 ) ) );
		$wide   = new DeckSize( 222250, 838200, array() );
		$cases  = array(
			'in the middle, square'               => array( $narrow, new Placement( 0, 0, 203200, 0 ) ),
			'off the middle, turned a quarter'    => array( $narrow, new Placement( 1000, -2000, 203200, 90 ) ),
			'an odd width, turned 1 degree'       => array( $wide, new Placement( -12345, 67891, 198437, 1 ) ),
			'small, toward the tail, turned back' => array( $wide, new Placement( 30001, 300003, 50801, 359 ) ),
			'past the bleed, larger than the deck' => array( $narrow, new Placement( -7, 5, 254001, 180 ) ),
		);
		$written = array();
		foreach ( $cases as $name => [ $deck, $sent ] ) {
			$view   = ArtView::of( $this->placed( $deck, $sent ) );
			$bleed  = $view['guides']['bleed'];
			$styles = $view['styles'];
			self::assertIsArray( $bleed );
			self::assertIsArray( $styles );
			$written[ $name ] = array(
				'box'     => $view['box'],
				'bleed'   => array(
					'width'  => $bleed['width'],
					'height' => $bleed['height'],
				),
				'place'   => $view['place'],
				'outside' => $styles['outside'],
				'art'     => $styles['art'],
			);
		}
		$file = __DIR__ . '/../../../Fixtures/art-styles.json';
		$json = json_encode( $written, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) . "\n";
		if ( '1' === getenv( 'CBUILD_WRITE_ART_STYLES' ) ) {
			file_put_contents( $file, $json );
		}
		self::assertFileExists( $file, 'CBUILD_WRITE_ART_STYLES=1 writes it' );
		self::assertSame( file_get_contents( $file ), $json, 'The server\'s styles changed: CBUILD_WRITE_ART_STYLES=1 writes the file again, and tests/js/graphic-place.test.ts holds the editor\'s script to it' );
	}

	/**
	 * A 1 by 4 graphic placed on a deck, as the server checks it.
	 *
	 * @param DeckSize  $deck The deck.
	 * @param Placement $sent Where the shopper put it.
	 */
	private function placed( DeckSize $deck, Placement $sent ): PlacedGraphic {
		$graphic = new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2400, 9600, 5, new DateTimeImmutable( '@1800000000' ), 0 );
		return new PlacedGraphic( 7, 101, $graphic, $deck, PlacedArt::check( $deck, new ArtSize( 2400, 9600 ), $sent ) );
	}
}
