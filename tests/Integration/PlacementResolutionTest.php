<?php
/**
 * What the placement route works out: the resolution, the frames and the guides.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\SendsPlacements;

/**
 * Spec: The editor (A2), The server decides. The placement the browser sends, its offset, scale and turn as numbers,
 * is checked again by the server, which works out the resolution against the shop's floor and the safe area itself;
 * Fit to deck, Fill to edges and Reset are the server's; the guides draw the deck's own sizes and the shop's bleed
 * (D-2076, D-3171).
 */
final class PlacementResolutionTest extends CartTestCase {

	use SendsPlacements;

	// From 1.11.0 the bands are 200 and the shop's floor, 100 unless it sets another (#323, D-3171, D-3182).
	public function test_the_server_works_out_the_resolution_of_the_placement_sent(): void {
		// The deck is 8.5 in wide: 2,550 pixels across 8.5 in is 300 DPI, and across 12.75 in, 200.
		$view = $this->placed( array( 'at' => '0,0,215900,0' ) );
		self::assertSame( '0,0,215900,0', $view['at'] );
		self::assertSame( 300, $view['dpi'] );
		self::assertSame( 'sharp', $view['band'] );
		self::assertTrue( $view['orderable'] );
		self::assertSame( 'It will print sharp: 300 DPI at print size.', $view['resolution'] );
		self::assertSame( 'sharp', $this->placed( array( 'at' => '0,0,323850,0' ) )['band'], '200 DPI' );
		$soft = $this->placed( array( 'at' => '0,0,323851,0' ) );
		self::assertSame( 199, $soft['dpi'] );
		self::assertSame( 'soft', $soft['band'] );
		self::assertTrue( $soft['orderable'], 'once the shopper confirms it' );
		self::assertSame( 'It may print a little soft: 199 DPI at print size. Smaller or Fit to deck makes it sharper, or you can order it as it is.', $soft['resolution'] );
		self::assertSame( 'soft', $this->placed( array( 'at' => '0,0,647700,0' ) )['band'], '100 DPI' );
		$low = $this->placed( array( 'at' => '0,0,647701,0' ) );
		self::assertSame( 99, $low['dpi'] );
		self::assertSame( 'low', $low['band'] );
		self::assertFalse( $low['orderable'], 'under 100 can\'t be ordered' );
		self::assertSame( 'It is too low in resolution to print: 99 DPI at print size. Smaller or Fit to deck makes it sharper.', $low['resolution'] );
	}

	public function test_the_shops_floor_moves_where_a_placement_is_too_low_to_order(): void {
		update_option( Options::SETTINGS, array( 'graphic_least_dpi' => 150 ) );
		// 2,550 pixels across 17 in is 150 DPI.
		self::assertSame( array( 150, 'soft', true ), self::band( $this->placed( array( 'at' => '0,0,431800,0' ) ) ) );
		self::assertSame( array( 149, 'low', false ), self::band( $this->placed( array( 'at' => '0,0,431801,0' ) ) ) );
		update_option( Options::SETTINGS, array( 'graphic_least_dpi' => 200 ) );
		self::assertSame( array( 199, 'low', false ), self::band( $this->placed( array( 'at' => '0,0,323851,0' ) ) ), 'a floor at the sharp line leaves no soft band' );
		update_option( Options::SETTINGS, array( 'graphic_least_dpi' => 30 ) );
		self::assertSame( array( 99, 'low', false ), self::band( $this->placed( array( 'at' => '0,0,647701,0' ) ) ), 'a floor stored out of its range reads as 100' );
		delete_option( Options::SETTINGS );
	}

	/**
	 * A placement's resolution, band and whether it may be ordered.
	 *
	 * @param array<string, mixed> $view The route's answer.
	 * @return array{mixed, mixed, mixed}
	 */
	private static function band( array $view ): array {
		return array( $view['dpi'], $view['band'], $view['orderable'] );
	}

	public function test_a_forged_placement_is_kept_on_the_deck_and_a_sent_resolution_is_never_read(): void {
		$view = $this->placed(
			array(
				'at'        => '9999999,-9999999,1,725',
				'dpi'       => 600,
				'band'      => 'sharp',
				'orderable' => true,
			)
		);
		// From 1.13.0 (#377, D-3820) the floor is a tenth of an 8.5 in deck's width, 0.85 in, and the graphic is brought
		// back only until that much of it is on the deck's cut line, along its own sides; one turn at most.
		self::assertSame( '159679,-411965,21590,5', $view['at'] );
		self::assertSame( 3000, $view['dpi'], 'the server\'s own: 2,550 pixels over 0.85 in' );
		$refused = $this->place( array( 'at' => '1,2,3' ) );
		self::assertSame( 400, $refused->get_status(), 'what is no placement is refused by the schema' );
		self::assertSame( 'rest_invalid_param', $refused->as_error()->get_error_code() );
	}

	public function test_fit_to_deck_fill_to_edges_and_reset_are_the_servers(): void {
		$fit = $this->placed( array( 'frame' => 'fit' ) );
		// 9,600 pixels high at 8.5 in wide is 32 in: the art fits the deck exactly.
		self::assertSame( '0,0,215900,0', $fit['at'] );
		$fill = $this->placed( array( 'frame' => 'fill' ) );
		self::assertSame( '0,0,222250,0', $fill['at'], 'the bleed covered: 8.75 in across' );
		$this->placed( array( 'at' => '1000,2000,50800,90' ) );
		self::assertSame( '0,0,57348,90', $this->placed( array( 'frame' => 'fit' ) )['at'], 'Fit keeps the turn' );
		self::assertSame( '0,0,215900,0', $this->placed( array( 'frame' => 'reset' ) )['at'], 'Reset unturns it' );
		self::assertSame( '0,0,215900,0', $this->placed( array() )['at'], 'nothing sent is Fit to deck' );
	}

	public function test_art_past_the_safe_area_is_named_in_words_by_its_edges(): void {
		$view = $this->placed( array( 'frame' => 'fit' ) );
		self::assertSame( array( 'nose', 'tail', 'left', 'right' ), $view['edges'] );
		// The pre-audit walkthrough's defect 9 (D-3298): at Fit to deck each edge is left bare, which is said alone, not
		// that the same edges may be cut off.
		self::assertSame( '', $view['safe'] );
		self::assertSame( 'The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.', $view['bare'] );
		$filled = $this->placed( array( 'frame' => 'fill' ) );
		self::assertSame( 'Part of your graphic is outside the safe area at the nose, the tail, the left rail and the right rail. It may be cut off there.', $filled['safe'] );
		self::assertSame( '', $filled['bare'] );
		$small = $this->placed( array( 'at' => '0,-300000,25400,0' ) );
		self::assertSame( array(), $small['edges'] );
		self::assertSame( '', $small['safe'] );
		self::assertSame( array( 'left' ), $this->placed( array( 'at' => '-100000,0,25400,0' ) )['edges'] );
	}

	// D-2511: the guides draw the shop's bleed, as the print file is made with it: 1/4 in here, past the cut line.
	public function test_the_guides_draw_the_shops_bleed(): void {
		update_option( 'cbuild_settings', array( 'graphic_print_bleed' => '0.25' ) + (array) get_option( 'cbuild_settings', array() ) );
		$guides = $this->placed( array( 'at' => '0,0,215900,0' ) )['guides'];
		self::assertSame( array( 228600, 825500 ), array( $guides['bleed']['width'], $guides['bleed']['height'] ), '8.5 by 32 in, and 1/4 in past each edge' );
		self::assertSame( 215900, $guides['cut']['width'], 'the cut line as it was' );
	}

	public function test_the_view_draws_the_guides_from_the_decks_own_sizes(): void {
		$view   = $this->placed( array( 'at' => '0,0,215900,0' ) );
		$guides = $view['guides'];
		self::assertSame(
			array(
				'x'      => -107950,
				'y'      => -406400,
				'width'  => 215900,
				'height' => 812800,
				'rx'     => 107950,
			),
			$guides['cut']
		);
		self::assertSame( 222250, $guides['bleed']['width'] );
		self::assertSame( 203200, $guides['safe']['width'] );
		self::assertCount( 8, $guides['holes'], 'two trucks of four holes' );
		self::assertSame( '-123825 -422275 247650 844550', $view['box'] );
		self::assertSame( 'translate(0 0) rotate(0)', $view['image']['transform'] );
		// The same numbers the editor's script draws a move with (tests/js/graphic-place.test.ts), in shares of the frame.
		self::assertSame( '--cbuild-layer-x:6.4103%;--cbuild-layer-y:1.8797%;--cbuild-layer-width:87.1795%;--cbuild-layer-height:96.2406%;rotate:0deg', $view['styles']['outside'] );
		self::assertSame( '--cbuild-layer-x:1.4286%;--cbuild-layer-y:0.3876%;--cbuild-layer-width:97.1429%;--cbuild-layer-height:99.2248%;rotate:0deg', $view['styles']['art'] );
		self::assertSame( 'aspect-ratio:247650/844550;inline-size:calc(var(--cbuild-graphic-room,70vh)*247650/844550)', $view['styles']['frame'] );
		self::assertStringEndsWith( ';border-radius:50%/13.2812%', $view['styles']['cut'], 'the ends rounded by half the width' );
		self::assertCount( 8, $view['styles']['holes'] );
		// The display copy's address (PERF-3, D-2297), with the nonce for reading this graphic alone and no REST nonce
		// (the release audit's SEC-10, D-2876).
		self::assertSame( rest_url( 'cbuild/v1/graphics/' . self::TOKEN ) . '&size=view', rawurldecode( (string) remove_query_arg( GraphicReadNonce::PARAM, $view['src'] ) ) );
		parse_str( (string) wp_parse_url( $view['src'], PHP_URL_QUERY ), $query );
		self::assertArrayNotHasKey( '_wpnonce', $query );
		self::assertNotFalse( wp_verify_nonce( (string) ( $query[ GraphicReadNonce::PARAM ] ?? '' ), GraphicReadNonce::action( self::TOKEN ) ), 'an image sends no header, so a signed-in shopper is known by the nonce for this graphic in its address' );
	}
}
