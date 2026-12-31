<?php
/**
 * The ready builds the state route offers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;

/**
 * Spec, Presets: the route offers whole ready builds alone, none with Show ready builds off, each with its place
 * among the kits, and an option names the ready builds shown that pick it.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteReadyBuildsTest extends StateRouteCase {

	/**
	 * #104 (R1), on the route: a ready build with a part that's gone, sold out or no longer fits is listed in the
	 * answer's presets as not shown, and left out of the view's section; a kit with Show ready builds off shows none; a
	 * kit saved before 1.1.0 shows its whole ones (D-336). A link with `cbuild[preset]` still opens each, and says what is missing (F6).
	 */
	public function test_the_route_offers_whole_ready_builds_alone_and_none_with_show_ready_builds_off(): void {
		$start = array( 'step' => 'deck' );

		// Set up's Street names the 8.0 deck in every other slot, which none of them offers.
		$gone = $this->answer( array( 'cbuild' => $start ) );
		self::assertSame( array( false ), array_column( $gone['presets'], 'shown' ) );
		self::assertFalse( $gone['view']['presets']['shown'] );
		$street = array(
			'deck'   => $this->parts['deck 8.0'],
			'trucks' => $this->parts['truck 139'],
		) + array_fill_keys( array( 'wheels', 'bearings', 'hardware', 'grip' ), $this->parts['deck 8.0'] );
		$opened = $this->answer( array( 'cbuild' => array_map( 'strval', $street ) + array( 'step' => 'review', 'preset' => '0' ) ) );
		self::assertSame( 'part_not_in_slot', $opened['refused'][0]['code'] ?? null, 'the link still opens it' );
		self::assertMatchesRegularExpression( '/\AWheels: .+ is no longer offered here\. Choose another part\.\z/', (string) ( $opened['refused'][0]['message'] ?? '' ), 'named as its tile named it' );

		// A whole Street on a kit saved before 1.1.0, with no show_presets: its tile, at its place among the kit's.
		$whole     = $this->whole( array( 'schema_version' => 1, 'stage_side' => 'right' ) );
		$shown     = $this->answer( array( 'cbuild' => $start ) );
		self::assertSame( array( 'Street' ), array_column( $shown['presets'], 'name' ) );
		self::assertSame( array( true ), array_column( $shown['presets'], 'shown' ) );
		self::assertTrue( $shown['presets'][0]['ready'] );
		self::assertTrue( $shown['view']['presets']['shown'] );
		self::assertTrue( $shown['view']['guide']['shown'], 'the guided start beside them' );
		// #446 (D-4292): deck-alone mode, opened from a deck's page, is no complete's start: no ready build and no guided
		// start, which lead to completes on other decks.
		$alone = $this->answer( array( 'cbuild' => $start + array( '_alone' => '1' ) ) );
		self::assertFalse( $alone['view']['presets']['shown'], 'no ready builds in deck-alone mode' );
		self::assertFalse( $alone['view']['guide']['shown'], 'no guided start in deck-alone mode' );

		// Its grip sold out: left out, and the Catalogue check lists it.
		$grip = wc_get_product( $whole['picks']['grip'] );
		$grip->set_stock_status( 'outofstock' );
		$grip->save();
		$sold = $this->answer( array( 'cbuild' => $start ) );
		self::assertSame( array( false ), array_column( $sold['presets'], 'shown' ) );
		self::assertFalse( $sold['presets'][0]['ready'] );
		self::assertFalse( $sold['view']['presets']['shown'] );
		$lines = array_map( static fn( CheckFinding $finding ): string => $finding->code . ' ' . $finding->part . ' ' . ( $finding->values['problem'] ?? '' ), $this->service( CatalogueCheck::class )->run() );
		self::assertContains( CatalogueCheck::PRESET . ' ' . $whole['picks']['grip'] . ' part_sold_out', $lines );

		// Show ready builds off: none, and the ready build kept, which its link opens with nothing missing.
		$off       = $this->whole( array( 'schema_version' => 1, 'show_presets' => false ) );
		$hidden    = $this->answer( array( 'cbuild' => $start ) );
		self::assertSame( array( false ), array_column( $hidden['presets'], 'shown' ) );
		self::assertTrue( $hidden['presets'][0]['ready'] );
		self::assertFalse( $hidden['view']['presets']['shown'] );
		$review = $this->answer( array( 'cbuild' => array_map( 'strval', $off['picks'] ) + array( 'step' => 'review', 'preset' => '0' ) ) );
		self::assertSame( 'review', $review['step'] );
		self::assertSame( array(), $review['refused'] );
		self::assertTrue( $review['ready'] );
	}

	/**
	 * The interim audit of milestone 11, should-fix 1, and the final audit's should-fix 2: a minor release only gains
	 * fields, so the answer lists every ready build, `presets[i]` is the preset `cbuild[preset]=i` opens and says so in
	 * `at`, and a broken one says it is not `shown` (#104, D-336). The view has a tile for the shown ones alone.
	 */
	public function test_each_ready_build_offered_says_its_place_among_the_kits(): void {
		$whole     = $this->whole(
			array(
				'schema_version' => 1,
				'stage_side'     => 'right',
			),
			fn( array $picks ): array => array(
				array(
					'name'        => 'Street',
					'description' => 'For ledges.',
					'picks'       => $picks,
				),
				// The 8.0 deck in every slot but the deck's and the trucks': none of them offers it.
				array(
					'name'        => 'Broken',
					'description' => '',
					'picks'       => array(
						'deck'   => $this->parts['deck 8.0'],
						'trucks' => $this->parts['truck 139'],
					) + array_fill_keys( array( 'wheels', 'bearings', 'hardware', 'grip' ), $this->parts['deck 8.0'] ),
				),
				array(
					'name'        => 'Park',
					'description' => '',
					'picks'       => $picks,
				),
			)
		);
		$shown     = $this->answer( array( 'cbuild' => array( 'step' => 'deck' ) ) );
		self::assertCount( 3, $shown['presets'], 'each of the kit\'s ready builds' );
		self::assertSame( array( 'Street', 'Broken', 'Park' ), array_column( $shown['presets'], 'name' ) );
		self::assertSame( array( 0, 1, 2 ), array_column( $shown['presets'], 'at' ), 'presets[i] is preset i' );
		self::assertSame( array( true, false, true ), array_column( $shown['presets'], 'shown' ) );
		self::assertSame( array( 'Start from Street', 'Start from Park' ), array_column( $shown['view']['presets']['tiles'], 'button' ), 'no tile for the broken one' );
		$fields = array_map( static fn( array $tile ): array => array_column( $tile['fields'], 'value', 'name' ), $shown['view']['presets']['tiles'] );
		self::assertSame( array( '0', '2' ), array_column( $fields, BuildLink::PARAM . '[preset]' ), 'each tile opens its own' );
	}

	/**
	 * #137 (D-392): each option names the ready builds shown that pick it, by their places among the kit's, and the
	 * view's card says so in words; none where the kit's ready builds are not shown (#104).
	 */
	public function test_an_option_names_the_ready_builds_shown_that_pick_it(): void {
		$whole     = $this->whole(
			null,
			static fn( array $picks ): array => array(
				array(
					'name'  => 'Street',
					'picks' => $picks,
				),
				array(
					'name'  => 'Ledge',
					'picks' => array( 'trucks' => $picks['trucks'] ) + $picks,
				),
			)
		);
		$build     = array(
			'deck' => (string) $whole['picks']['deck'],
			'step' => 'trucks',
		);
		$answer    = $this->answer( array( 'cbuild' => $build ) );
		$named     = array_column( array_merge( $answer['options'], $answer['hidden'] ), 'presets', 'id' );
		self::assertSame( array( 0, 1 ), $named[ $this->parts['truck 139'] ] );
		self::assertSame( array(), $named[ $this->parts['truck 149'] ], 'hidden, and no ready build picks it' );
		$card = array_column( $answer['view']['step']['options'], null, 'id' )[ $this->parts['truck 139'] ];
		self::assertSame( array( 'Picked for Street and Ledge', true ), array( $card['pickedFor'], $card['hasPickedFor'] ) );

		$off       = $this->whole( array( 'schema_version' => 1, 'show_presets' => false ) );
		$hidden    = $this->answer(
			array(
				'cbuild' => array(
					'deck' => (string) $off['picks']['deck'],
					'step' => 'trucks',
				),
			)
		);
		self::assertSame( array( array() ), array_values( array_unique( array_column( array_merge( $hidden['options'], $hidden['hidden'] ), 'presets' ), SORT_REGULAR ) ) );
		self::assertFalse( array_column( $hidden['view']['step']['options'], null, 'id' )[ $this->parts['truck 139'] ]['hasPickedFor'] );
	}
}
