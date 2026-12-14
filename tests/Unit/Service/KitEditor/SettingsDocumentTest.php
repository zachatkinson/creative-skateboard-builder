<?php
/**
 * The settings document from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * S2-5 (the 1.6.0 audit, D-1174): who decides assembly is stored as any of the domain's choices, so a choice the
 * domain gains is never refused by a copy of the list.
 */
final class SettingsDocumentTest extends TestCase {

	/**
	 * Each choice the domain has.
	 *
	 * @return iterable<string, array{AssemblyChoice}>
	 */
	public static function choices(): iterable {
		foreach ( AssemblyChoice::cases() as $choice ) {
			yield $choice->value => array( $choice );
		}
	}

	#[DataProvider( 'choices' )]
	public function test_each_assembly_choice_is_stored_as_sent( AssemblyChoice $choice ): void {
		$document = SettingsDocument::from( array( 'assembly' => ' ' . $choice->value . ' ' ), null, '.' );
		self::assertSame( $choice->value, $document['assembly'] ?? null );
	}

	public function test_anything_else_keeps_the_kits_choice_or_leaves_it_out(): void {
		self::assertSame( 'always', SettingsDocument::from( array( 'assembly' => 'sometimes' ), array( 'assembly' => 'always' ), '.' )['assembly'] ?? null );
		self::assertSame( 'always', SettingsDocument::from( array(), array( 'assembly' => 'always' ), '.' )['assembly'] ?? null );
		self::assertArrayNotHasKey( 'assembly', SettingsDocument::from( array( 'assembly' => 'Shopper' ), null, '.' ) );
	}

	public function test_each_box_is_stored_where_sent_and_kept_where_not(): void {
		$boxes = array( 'swaps', 'guide', 'picks', 'ratings', 'view_3d', 'tricks', 'ar', 'save_build', 'build_link', 'own_graphic' );
		$sent  = array();
		$kept  = array();
		foreach ( $boxes as $at => $box ) {
			$sent[ $box ] = 0 === $at % 2 ? '1' : '0';
			$kept[ $box ] = 0 !== $at % 2;
		}
		$document = SettingsDocument::from( $sent, null, '.' );
		foreach ( $boxes as $at => $box ) {
			self::assertSame( 0 === $at % 2, $document[ $box ] ?? null, $box . ' as sent' );
		}
		self::assertSame( $kept, array_intersect_key( SettingsDocument::from( array(), $kept, '.' ), $kept ), 'each kept where not sent' );
		self::assertSame( array( 'schema_version', 'start_button' ), array_keys( SettingsDocument::from( array(), null, '.' ) ), 'none stored: left out' );
	}

	// L2-5 of milestone 18 (D-1904): each of the 3D view's controls is a box of its own, stored where sent and kept where not.
	public function test_each_of_the_3d_views_controls_is_stored_where_sent_and_kept_where_not(): void {
		$controls = array( 'trick_ollie', 'trick_kickflip', 'trick_heelflip', 'trick_shove_it', 'trick_360_flip', 'view_zoom', 'view_pan', 'view_top', 'view_under', 'view_side', 'view_graphic' );
		$document = SettingsDocument::from( array_fill_keys( $controls, '0' ), null, '.' );
		self::assertSame( array( 'schema_version', 'start_button', ...$controls ), array_keys( $document ), 'each, in the card\'s order' );
		self::assertSame( array_fill_keys( $controls, false ), array_intersect_key( $document, array_flip( $controls ) ), 'each unticked, off' );
		self::assertSame( array_fill_keys( $controls, true ), array_intersect_key( SettingsDocument::from( array_fill_keys( $controls, '1' ), null, '.' ), array_flip( $controls ) ) );
		$kept = array_fill_keys( $controls, false );
		self::assertSame( $kept, array_intersect_key( SettingsDocument::from( array(), $kept, '.' ), $kept ), 'each kept where not sent' );
	}

	/**
	 * The 1.6.0 cohesion review's §2 (D-1182): the five fields that keep the kit's where a form does not send them are
	 * kept by one rule. Each is the kit's where not sent; each sent that makes nothing is left out, but who decides
	 * assembly, which keeps the kit's then too; and each sent that makes something is stored as made.
	 */
	public function test_each_field_a_form_may_leave_out_keeps_the_kits_and_one_sent_empty_is_left_out(): void {
		$stored = array(
			'swaps'         => true,
			'view_3d_opens' => 'graphic',
			'assembly'      => 'always',
			'builder_page'  => 42,
			'lead_days'     => '2-4',
		);
		self::assertSame( $stored, array_intersect_key( SettingsDocument::from( array(), $stored, '.' ), $stored ), 'the kit\'s where not sent' );

		$empty = SettingsDocument::from( array_fill_keys( array( 'view_3d_opens', 'assembly', 'builder_page', 'lead_days' ), '' ), $stored, '.' );
		self::assertSame( array( 'swaps' => true, 'assembly' => 'always' ), array_intersect_key( $empty, $stored ), 'sent empty: left out, but assembly; swaps was not sent' );
		self::assertArrayNotHasKey( 'builder_page', SettingsDocument::from( array( 'builder_page' => '0' ), $stored, '.' ), '0 is the kit\'s own page' );

		$sent = SettingsDocument::from(
			array(
				'view_3d_opens' => 'nowhere',
				'builder_page'  => ' 17 ',
				'lead_days'     => '4 to 2',
				'swaps'         => '0',
			),
			$stored,
			'.'
		);
		self::assertArrayNotHasKey( 'view_3d_opens', $sent, 'a place the view does not offer' );
		self::assertSame( 17, $sent['builder_page'] );
		self::assertSame( '4 to 2', $sent['lead_days'], 'not business days: as typed, for the domain to refuse' );
		self::assertFalse( $sent['swaps'] );
		self::assertSame( 'about', SettingsDocument::from( array( 'builder_page' => 'about' ), null, '.' )['builder_page'], 'not an ID: as typed' );
		self::assertSame( '3', SettingsDocument::from( array( 'lead_days' => '3' ), null, '.' )['lead_days'] );
	}

	/**
	 * Each switch the shop sets a default for.
	 *
	 * @return iterable<string, array{string}>
	 */
	public static function switches(): iterable {
		foreach ( ShopSwitches::SWITCHES as $key ) {
			yield $key => array( $key );
		}
	}

	#[DataProvider( 'switches' )]
	public function test_shop_default_puts_a_switch_on_the_list_and_keeps_the_kits_value( string $key ): void {
		$own    = 'board_view' === $key ? '3d' : false;
		$stored = array(
			'schema_version' => 1,
			$key             => $own,
		);
		$document = SettingsDocument::from( array( $key => 'shop' ), $stored, '.' );
		self::assertSame( array( $key ), $document['shop_switches'] ?? null, 'it follows the shop (D-2492)' );
		self::assertSame( $own, $document[ $key ] ?? null, 'the value is kept, for the write to put the shop\'s in' );

		$back = SettingsDocument::from( array( $key => 'board_view' === $key ? '2d' : '1' ), $document, '.' );
		self::assertSame( array(), $back['shop_switches'] ?? null, 'a value of the kit\'s own takes it off the list' );
		self::assertSame( 'board_view' === $key ? '2d' : true, $back[ $key ] ?? null );

		$kept = SettingsDocument::from( array(), $document, '.' );
		self::assertSame( array( $key ), $kept['shop_switches'] ?? null, 'a form that does not send it keeps the list' );
	}

	public function test_a_form_that_sends_no_shop_default_adds_no_list(): void {
		self::assertArrayNotHasKey( 'shop_switches', SettingsDocument::from( array( 'guide' => '0' ), null, '.' ), 'a form of 1.9.0\'s' );
		self::assertArrayNotHasKey( 'shop_switches', SettingsDocument::from( array( 'guide' => '1' ), array( 'schema_version' => 1 ), '.' ) );
		self::assertSame( array( 'guide', 'ratings' ), SettingsDocument::from( array( 'ratings' => 'shop', 'guide' => 'shop' ), array( 'shop_switches' => array( 'nope' ) ), '.' )['shop_switches'] ?? null, 'in the switches\' order, the unknown dropped' );
	}

	public function test_the_start_button_is_off_where_sent_0_or_nothing_and_shop_default_keeps_the_kits(): void {
		self::assertFalse( SettingsDocument::from( array( 'start_button' => '0' ), null, '.' )['start_button'] );
		self::assertFalse( SettingsDocument::from( array(), null, '.' )['start_button'], 'a box not ticked is not sent' );
		self::assertTrue( SettingsDocument::from( array( 'start_button' => '1' ), null, '.' )['start_button'] );
		self::assertTrue( SettingsDocument::from( array( 'start_button' => 'shop' ), null, '.' )['start_button'], 'on where the kit says nothing' );
		self::assertFalse( SettingsDocument::from( array( 'start_button' => 'shop' ), array( 'start_button' => false ), '.' )['start_button'] );
		self::assertTrue( SettingsDocument::from( array( 'start_button' => 'shop' ), array( 'start_button' => 'no' ), '.' )['start_button'], 'only false is off' );
	}
}
