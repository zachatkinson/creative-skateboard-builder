<?php
/**
 * What the Build tab sends: the kit's switches and views.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitEditorFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, The kit's Build tab: each setting is checked against its schema; one that fails isn't saved, the rest saves, and each problem is named with its field. The switches are stored as sent and kept as the kit has them.
 */
final class KitEditorSwitchesTest extends TestCase {

	use KitEditorFixture;

	// #104 (R1): Show ready builds is a checkbox, so one not ticked is not sent, and the kit's ready builds are hidden.
	public function test_show_ready_builds_is_kept_on_when_ticked_and_off_when_not(): void {
		$sent           = self::sent();
		$sent['layout'] = array( 'show_presets' => '1' );
		$draft          = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( 'schema_version' => 1, 'show_presets' => true ), $draft->documents[ Codes::LAYOUT ] );

		$sent['layout'] = array( 'stage_side' => 'left' );
		$draft          = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( 'schema_version' => 1, 'stage_side' => 'left', 'show_presets' => false ), $draft->documents[ Codes::LAYOUT ] );
	}

	// #115: Show on its parts' pages is a checkbox, so one not ticked is not sent, and the kit places no start button.
	public function test_the_start_button_is_kept_on_when_ticked_and_off_when_not(): void {
		$sent           = self::sent();
		$sent['settings'] = array( 'start_button' => '1' );
		$draft            = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( 'schema_version' => 1, 'start_button' => true ), $draft->documents[ Codes::SETTINGS ] );
		self::assertArrayNotHasKey( Codes::LAYOUT, $draft->documents, 'nothing of it in the layout (D-354)' );

		$sent['settings'] = array( 'builder_page' => '' );
		$draft            = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( 'schema_version' => 1, 'start_button' => false ), $draft->documents[ Codes::SETTINGS ] );
	}

	/**
	 * The kit as sent with only its Start button ticked, held to its first answer: the settings left out, on.
	 *
	 * @return array<string, mixed>
	 */
	private function startButtonOn(): array {
		$sent             = self::sent();
		$sent['settings'] = array( 'start_button' => '1' );
		$draft            = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( 'schema_version' => 1, 'start_button' => true ), $draft->documents[ Codes::SETTINGS ], 'none stored and none sent: left out, on' );
		return $sent;
	}

	// #135: Offer smart swaps sends 0 unticked, so it is stored where sent and kept where not (D-397).
	public function test_smart_swaps_are_stored_as_sent_and_kept_as_the_kit_has_them_where_not(): void {
		$sent = $this->startButtonOn();
		foreach ( array( '0' => false, '1' => true, '' => false, 'yes' => true ) as $box => $on ) {
			$sent['settings']['swaps'] = (string) $box;
			self::assertSame( $on, $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ]['swaps'] ?? null, var_export( $box, true ) );
		}
		unset( $sent['settings']['swaps'] );
		$stored                       = self::stored();
		$stored[ Codes::SETTINGS ] = array( 'schema_version' => 1, 'swaps' => false );
		self::assertFalse( $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ]['swaps'] ?? null, 'not sent: the kit\'s kept' );
	}

	// D-409: Help me choose, the cards' ready-build picks and their ratings each send 0 unticked, so each is stored where
	// sent and kept as the kit has it where not; one never stored and never sent is left out, at its default. From 1.4.0
	// the 3D view and its tricks the same (D-474), from 1.5.0 Save build and the build's link (S1, S2, D-650), and from
	// 1.6.0 See it at real size (D-909). Only a boolean is stored: a list or a number sent in a hostile POST is unticked.
	public function test_the_shown_switches_are_stored_as_sent_and_kept_as_the_kit_has_them_where_not(): void {
		$sent = $this->startButtonOn();
		foreach ( array( 'guide', 'picks', 'ratings', 'view_3d', 'tricks', 'ar', 'save_build', 'build_link' ) as $key ) {
			foreach ( array( array( '0', false ), array( '1', true ), array( '', false ), array( 'yes', true ), array( array( '1' ), false ), array( 1, false ) ) as [ $box, $on ] ) {
				$with                    = $sent;
				$with['settings'][ $key ] = $box;
				$document                = $this->editor->draft( $with, self::stored() )->documents[ Codes::SETTINGS ] ?? array();
				self::assertSame( $on, $document[ $key ] ?? null, $key . ' sent as ' . var_export( $box, true ) );
				self::assertSame( array( 'schema_version', 'start_button', $key ), array_keys( $document ), $key . ': the others left out' );
			}
			$stored                       = self::stored();
			$stored[ Codes::SETTINGS ] = array( 'schema_version' => 1, $key => false );
			self::assertFalse( $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ][ $key ] ?? null, $key . ' not sent: the kit\'s kept' );
		}
	}

	// Board view (1.5.0, #156, D-690): one of its three choices is stored where sent, and view_3d with it, false only for
	// the 2D picture, so a rollback to 1.4.0 reads the kit whatever a form sent for view_3d. Anything else, or a form
	// without it, keeps the kit's, unless view_3d, sent by a form of 1.4.0's, now disagrees with it: then it is left out,
	// and read from view_3d.
	public function test_the_board_view_is_stored_with_view_3d_beside_it_and_kept_where_not_sent(): void {
		$sent             = self::sent();
		$sent['settings'] = array( 'start_button' => '1' );
		$document         = fn( array $with, ?array $kit = null ): array => $this->editor->draft( $with, $kit ?? self::stored() )->documents[ Codes::SETTINGS ] ?? array();
		foreach ( array( '2d' => false, '3d' => true, 'both' => true ) as $view => $on ) {
			foreach ( array( null, '0', '1' ) as $box ) {
				$with                           = $sent;
				$with['settings']['board_view'] = $view;
				if ( null !== $box ) {
					$with['settings']['view_3d'] = $box;
				}
				$drawn = $document( $with );
				self::assertSame( $view, $drawn['board_view'] ?? null, $view );
				self::assertSame( $on, $drawn['view_3d'] ?? null, $view . ', view_3d sent as ' . var_export( $box, true ) );
			}
		}
		$stored                       = self::stored();
		$stored[ Codes::SETTINGS ] = array( 'schema_version' => 1, 'view_3d' => true, 'board_view' => '3d' );
		foreach ( array( 'not sent' => null, 'a view not known' => 'ar', 'empty' => '', 'upper case' => '3D' ) as $case => $other ) {
			$with = $sent;
			if ( null !== $other ) {
				$with['settings']['board_view'] = $other;
			}
			$drawn = $document( $with, $stored );
			self::assertSame( array( '3d', true ), array( $drawn['board_view'] ?? null, $drawn['view_3d'] ?? null ), $case . ': the kit\'s kept' );
		}
		$with                        = $sent;
		$with['settings']['view_3d'] = '1';
		self::assertSame( '3d', $document( $with, $stored )['board_view'] ?? null, 'view_3d sent on, as the kit has it: kept' );
		$with['settings']['view_3d'] = '0';
		$drawn                       = $document( $with, $stored );
		self::assertArrayNotHasKey( 'board_view', $drawn, 'view_3d sent off by an older form: left out, read as the 2D picture' );
		self::assertFalse( $drawn['view_3d'] ?? null );
		$stored[ Codes::SETTINGS ] = array( 'schema_version' => 1, 'view_3d' => false, 'board_view' => '2d' );
		$with['settings']['view_3d']   = '1';
		self::assertArrayNotHasKey( 'board_view', $document( $with, $stored ), 'view_3d sent on where the kit has the 2D picture: left out, read as both' );
		$with['settings']['view_3d'] = '0';
		self::assertSame( '2d', $document( $with, $stored )['board_view'] ?? null, 'view_3d sent off where the kit has the 2D picture: kept' );
		$stored[ Codes::SETTINGS ] = array( 'schema_version' => 1, 'board_view' => 'both' );
		self::assertSame( array( 'schema_version', 'start_button', 'board_view' ), array_keys( $document( $sent, $stored ) ), 'kept with no view_3d stored or sent' );
		self::assertArrayNotHasKey( 'board_view', $document( $sent ), 'none stored and none sent: left out' );
	}

	// The options audit's T2 (D-660): where the 3D view opens is stored only as a place it offers, kept as the kit has
	// it where the form sends none, and left out, so the view opens on the build, for anything else.
	public function test_where_the_3d_view_opens_is_stored_only_as_a_place_it_offers_and_kept_where_not_sent(): void {
		$sent             = self::sent();
		$sent['settings'] = array( 'start_button' => '1' );
		$stored           = self::stored();
		$stored[ Codes::SETTINGS ] = array( 'schema_version' => 1, 'view_3d_opens' => 'graphic' );
		self::assertSame( 'graphic', $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ]['view_3d_opens'] ?? null, 'not sent: the kit\'s kept' );
		self::assertArrayNotHasKey( 'view_3d_opens', $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ], 'none stored and none sent: left out' );
		foreach ( array( 'build', 'graphic', 'top' ) as $place ) {
			$with                              = $sent;
			$with['settings']['view_3d_opens'] = $place;
			self::assertSame( $place, $this->editor->draft( $with, $stored )->documents[ Codes::SETTINGS ]['view_3d_opens'] ?? null, $place . ', in place of the kit\'s' );
		}
		foreach ( array( 'side', 'reset', '' ) as $other ) {
			$with                              = $sent;
			$with['settings']['view_3d_opens'] = $other;
			self::assertArrayNotHasKey( 'view_3d_opens', $this->editor->draft( $with, $stored )->documents[ Codes::SETTINGS ], var_export( $other, true ) . ' sent: left out, not the kit\'s kept' );
		}
	}

	// The options audit's B6 (D-651): who decides assembly is stored as one of its three choices where one is sent;
	// anything else, or a form without it, keeps the kit's, and one with none stored leaves it out, the shopper's.
	public function test_who_decides_assembly_is_stored_as_a_choice_and_anything_else_keeps_the_kits(): void {
		$sent             = self::sent();
		$sent['settings'] = array( 'start_button' => '1' );
		self::assertArrayNotHasKey( 'assembly', $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ], 'none stored and none sent' );
		foreach ( array( 'shopper', 'always', 'never' ) as $choice ) {
			$sent['settings']['assembly'] = $choice;
			$draft                        = $this->editor->draft( $sent, self::stored() );
			self::assertSame( array(), $draft->problems );
			self::assertSame( $choice, $draft->documents[ Codes::SETTINGS ]['assembly'] ?? null );
		}
		$stored                        = self::stored();
		$stored[ Codes::SETTINGS ] = array( 'schema_version' => 1, 'assembly' => 'never' );
		foreach ( array( 'sometimes', 'Always', '', 'never!' ) as $wrong ) {
			$sent['settings']['assembly'] = $wrong;
			self::assertSame( 'never', $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ]['assembly'] ?? null, var_export( $wrong, true ) . ': the kit\'s kept' );
			self::assertArrayNotHasKey( 'assembly', $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ], var_export( $wrong, true ) . ': none stored, left out' );
		}
		unset( $sent['settings']['assembly'] );
		self::assertSame( 'never', $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ]['assembly'] ?? null, 'not sent: the kit\'s kept' );
	}
}
