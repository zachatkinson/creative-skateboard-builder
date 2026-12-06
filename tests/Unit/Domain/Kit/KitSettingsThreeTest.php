<?php
/**
 * KitSettings' 3D switches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use PHPUnit\Framework\TestCase;

/**
 * #139: the 3D view's two switches in `_cbuild_settings`. "3D view" is off unless the kit turns it on, so a kit saved
 * before 1.4.0 shows the builder as it did; "Trick buttons" is on unless the kit turns it off.
 */
final class KitSettingsThreeTest extends TestCase {

	public function test_the_3d_view_is_off_and_the_tricks_on_unless_the_kit_says_otherwise(): void {
		foreach ( array(
			'a kit with no settings'      => null,
			'settings saved before 1.4.0' => array( 'schema_version' => 1, 'guide' => false ),
		) as $case => $document ) {
			$settings = KitSettings::fromDocument( $document );
			self::assertFalse( $settings->view3d, $case . ': the 3D view' );
			self::assertTrue( $settings->tricks, $case . ': the tricks' );
		}
		$on = KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => true ) );
		self::assertTrue( $on->view3d );
		self::assertTrue( $on->tricks );
		self::assertTrue( $on->guided, 'and nothing else changes' );
		$off = KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => false, 'tricks' => false ) );
		self::assertFalse( $off->view3d );
		self::assertFalse( $off->tricks );
	}

	// The options audit's T2 (D-660): where the 3D view opens, the build's place unless the kit names the graphic or the
	// top. A place this release does not know, as a later one might add, or anything not a place reads as the build,
	// so the kit stays readable.
	public function test_the_3d_view_opens_on_the_build_unless_the_kit_names_a_place_it_knows(): void {
		self::assertSame( 'build', KitSettings::fromDocument( null )->view3dOpens, 'a kit with no settings' );
		self::assertSame( 'build', KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => true ) )->view3dOpens, 'settings saved before 1.5.0' );
		foreach ( \CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens::values() as $place ) {
			self::assertSame( $place, KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d_opens' => $place ) )->view3dOpens );
		}
		self::assertSame( array( 'build', 'graphic', 'top' ), \CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens::values(), 'the build first, the default' );
		foreach ( array( 'side', 'Top', '', 3, true, null, array( 'top' ) ) as $other ) {
			$read = KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d_opens' => $other, 'tricks' => false ) );
			self::assertSame( 'build', $read->view3dOpens, var_export( $other, true ) );
			self::assertFalse( $read->tricks, 'and the rest is read' );
		}
	}

	// Board view (1.5.0, #156, D-690): the 2D picture, the 3D view or both. A kit saved before 1.5.0 has no board_view and
	// reads from its view_3d, on as both and off as the 2D picture, so an update changes no page. Where the two disagree,
	// as after a rollback to 1.4.0 turned the 3D view off or on, view_3d is what the owner said last, and wins; so it does
	// where board_view names a view this release does not know.
	public function test_the_board_view_reads_from_view_3d_where_it_is_left_out_or_disagrees(): void {
		foreach ( array(
			'a kit with no settings'               => array( null, BoardView::Flat ),
			'settings saved before 1.4.0'          => array( array( 'schema_version' => 1 ), BoardView::Flat ),
			'1.4.0, the 3D view off'               => array( array( 'schema_version' => 1, 'view_3d' => false ), BoardView::Flat ),
			'1.4.0, the 3D view on'                => array( array( 'schema_version' => 1, 'view_3d' => true ), BoardView::Both ),
			'the 2D picture'                       => array( array( 'schema_version' => 1, 'view_3d' => false, 'board_view' => '2d' ), BoardView::Flat ),
			'the 3D view'                          => array( array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => '3d' ), BoardView::Solid ),
			'both'                                 => array( array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => 'both' ), BoardView::Both ),
			'the 3D view, no view_3d'              => array( array( 'schema_version' => 1, 'board_view' => '3d' ), BoardView::Solid ),
			'the 2D picture, no view_3d'           => array( array( 'schema_version' => 1, 'board_view' => '2d' ), BoardView::Flat ),
			'the 3D view, view_3d turned off'      => array( array( 'schema_version' => 1, 'view_3d' => false, 'board_view' => '3d' ), BoardView::Flat ),
			'both, view_3d turned off'             => array( array( 'schema_version' => 1, 'view_3d' => false, 'board_view' => 'both' ), BoardView::Flat ),
			'the 2D picture, view_3d turned on'    => array( array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => '2d' ), BoardView::Both ),
			'a view not known, the 3D view on'     => array( array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => 'ar' ), BoardView::Both ),
			'a view not known, the 3D view off'    => array( array( 'schema_version' => 1, 'view_3d' => false, 'board_view' => '3D' ), BoardView::Flat ),
			'not a string'                         => array( array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => 3 ), BoardView::Both ),
			'a list'                               => array( array( 'schema_version' => 1, 'board_view' => array( '3d' ) ), BoardView::Flat ),
		) as $case => [ $document, $board ] ) {
			$settings = KitSettings::fromDocument( $document );
			self::assertSame( $board, $settings->board, $case );
			self::assertSame( BoardView::Flat !== $board, $settings->view3d, $case . ': the 3D view offered' );
		}
		self::assertFalse( KitSettings::fromDocument( array( 'schema_version' => 1, 'board_view' => 'ar', 'tricks' => false ) )->tricks, 'and the rest is read' );
	}

	// See it at real size (1.6.0, D-909): on unless the kit turns it off, for a new kit and for one saved before 1.6.0,
	// whatever its board view; a value not a boolean is refused as the other switches' are.
	public function test_see_it_at_real_size_is_on_unless_the_kit_turns_it_off(): void {
		foreach ( array(
			'a kit with no settings'         => null,
			'settings saved before 1.4.0'    => array( 'schema_version' => 1, 'guide' => false ),
			'settings saved by 1.5.0, 2D'    => array( 'schema_version' => 1, 'view_3d' => false, 'board_view' => '2d' ),
			'settings saved by 1.5.0, 3D'    => array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => '3d' ),
			'settings saved by 1.5.0, both'  => array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => 'both' ),
			'turned on'                      => array( 'schema_version' => 1, 'view_3d' => true, 'ar' => true ),
		) as $case => $document ) {
			self::assertTrue( KitSettings::fromDocument( $document )->ar, $case );
		}
		$off = KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => '3d', 'ar' => false ) );
		self::assertFalse( $off->ar );
		self::assertTrue( $off->tricks, 'and nothing else changes' );
		self::assertSame( BoardView::Solid, $off->board );
	}

	public function test_each_board_view_says_whether_it_offers_the_3d_view(): void {
		self::assertSame( array( '2d', '3d', 'both' ), array_map( static fn( BoardView $view ): string => $view->value, BoardView::cases() ) );
		self::assertFalse( BoardView::Flat->offers3d() );
		self::assertTrue( BoardView::Solid->offers3d() );
		self::assertTrue( BoardView::Both->offers3d() );
		self::assertSame( BoardView::Both, BoardView::fromSwitch( true ) );
		self::assertSame( BoardView::Flat, BoardView::fromSwitch( false ) );
		foreach ( BoardView::cases() as $view ) {
			self::assertSame( $view, BoardView::read( $view, null ), $view->value . ', no view_3d' );
			self::assertSame( $view, BoardView::read( $view, $view->offers3d() ), $view->value . ', view_3d agreeing' );
			self::assertSame( $view->offers3d() ? BoardView::Flat : BoardView::Both, BoardView::read( $view, ! $view->offers3d() ), $view->value . ', view_3d disagreeing' );
		}
		self::assertSame( array( BoardView::Flat, BoardView::Both, BoardView::Flat ), array( BoardView::read( null, null ), BoardView::read( null, true ), BoardView::read( null, false ) ), 'none named' );
	}

	public function test_a_switch_that_is_not_true_or_false_is_refused(): void {
		$this->expectException( InvalidDocument::class );
		KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => 'on' ) );
	}
}
