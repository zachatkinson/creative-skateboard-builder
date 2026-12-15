<?php
/**
 * The Build tab's 3D view card: each of the view's controls a switch.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ShopChoice;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeCard;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Tests\Support\FormFields;
use PHPUnit\Framework\TestCase;

/**
 * L2-5 of milestone 18 (D-1904): the 3D view's controls, each a switch of the kit's (D-1951), on unless the kit says
 * off (memory: feature switches per kit). Each trick under the Trick buttons switch, then zoom, pan and each view
 * button, then where the view opens, which lists only the views left on, and See it at real size. All of it shows with
 * the 3D view alone.
 */
final class ThreeCardTest extends TestCase {

	private const TRICKS = array( 'trick_ollie', 'trick_kickflip', 'trick_heelflip', 'trick_shove_it', 'trick_360_flip' );

	private const VIEWS = array( 'view_top', 'view_under', 'view_side', 'view_graphic' );

	/**
	 * The form's fields as the script reads them, by ID.
	 *
	 * @param array<string, mixed> $settings The kit's settings.
	 * @return array<string, array<string, mixed>>
	 */
	private static function form( array $settings ): array {
		return FormFields::byId( ThreeCard::form( $settings )['fields'] );
	}

	/**
	 * The form with no script's fields, by their key in the settings.
	 *
	 * @param array<string, mixed> $settings The kit's settings.
	 * @return array<string, array<string, mixed>>
	 */
	private static function drawn( array $settings ): array {
		$fields = array();
		foreach ( ( new ThreeCard( new Fields() ) )->group( $settings )['fields'] as $field ) {
			$fields[ substr( (string) $field['id'], strlen( 'cbuild-kit-settings-' ) ) ] = $field;
		}
		return $fields;
	}

	public function test_the_card_holds_each_trick_under_its_master_then_zoom_pan_each_view_where_it_opens_and_real_size(): void {
		$order = array( 'tricks', ...self::TRICKS, 'view_zoom', 'view_pan', ...self::VIEWS, 'view_3d_opens', 'ar' );
		self::assertSame( $order, ThreeCard::ids() );
		self::assertSame( array( ...array_values( ViewControls::TRICKS ), ViewControls::ZOOM, ViewControls::PAN, ...array_values( ViewControls::VIEWS ) ), array_slice( ThreeCard::ids(), 1, 11 ), 'the domain\'s keys, in its order' );
		$card = ThreeCard::form( array() )['card']->toArray();
		self::assertSame( 'three_card', $card['id'] );
		self::assertSame( '3D view', $card['label'] );
		self::assertSame( $order, $card['fields'] );
		self::assertFalse( $card['open'], 'closed, as Layout is' );
		self::assertSame( 'three_said', $card['summary'] );
		self::assertSame( array( ...$order, 'three_said' ), array_keys( self::form( array() ) ) );
		self::assertSame( $order, array_keys( self::drawn( array() ) ) );
	}

	public function test_each_control_is_named_as_its_button_is_and_said_once(): void {
		self::assertSame(
			array( 'Trick buttons', 'Ollie', 'Kickflip', 'Heelflip', 'Pop shove-it', '360 flip', 'Zoom', 'Pan', 'Top', 'Underside', 'Side', 'Close up', 'The 3D view opens on', 'See it at real size' ),
			array_map( array( ThreeCard::class, 'label' ), ThreeCard::ids() )
		);
		$fields = self::form( array() );
		$drawn  = self::drawn( array() );
		foreach ( ThreeCard::ids() as $key ) {
			self::assertSame( ThreeCard::label( $key ), $fields[ $key ]['label'], $key );
			self::assertSame( 'cbuild_kit[settings][' . $key . ']', $fields[ $key ]['name'], $key );
			self::assertSame( 'cbuild-kit-settings-' . $key, $fields[ $key ]['at'], $key );
			self::assertSame( ThreeCard::label( $key ), $drawn[ $key ]['label'], $key . ' with no script' );
			self::assertSame( 'cbuild_kit[settings][' . $key . ']', $drawn[ $key ]['name'], $key . ' with no script, posted where the script\'s is' );
		}
	}

	public function test_each_switch_is_on_for_a_kit_that_never_set_it_and_off_only_where_the_kit_says_false(): void {
		$switches = array_values( array_diff( ThreeCard::ids(), array( 'view_3d_opens' ) ) );
		$fields   = self::form( array() );
		$drawn    = self::drawn( array() );
		foreach ( $switches as $key ) {
			// From 1.10.0 the Trick buttons, the close up and See it at real size are the shop's default or the kit's own,
			// a list; the rest stay boxes (D-2492).
			$shop = in_array( $key, array( 'tricks', 'view_graphic', 'ar' ), true );
			$off  = $shop ? '0' : '';
			self::assertSame( $shop ? 'text' : 'boolean', $fields[ $key ]['type'], $key );
			self::assertSame( $shop ? 'select' : 'toggle', $fields[ $key ]['control'] ?? null, $key );
			self::assertSame( '1', $fields[ $key ]['value'], $key );
			self::assertSame( $shop ? 'select' : 'checkbox', $drawn[ $key ]['type'], $key );
			self::assertSame( '1', $drawn[ $key ]['value'], $key );
			self::assertSame( $shop ? null : '0', $drawn[ $key ]['unticked'] ?? null, $key . ': a box sends 0 unticked, so a form that sends none keeps the kit\'s; a list always sends one' );
			self::assertSame( $off, self::form( array( $key => false ) )[ $key ]['value'], $key );
			self::assertSame( '1', self::form( array( $key => 0 ) )[ $key ]['value'], $key . ': only false is off' );
			self::assertSame( $off, self::drawn( array( $key => false ) )[ $key ]['value'], $key );
			if ( $shop ) {
				self::assertSame( array( 'shop' => 'Shop default (On)', '1' => 'On', '0' => 'Off' ), $drawn[ $key ]['options'] ?? null, $key );
				self::assertSame( 'shop', self::form( array( 'shop_switches' => array( $key ) ) )[ $key ]['value'], $key . ' following the shop' );
				self::assertSame( 'shop', self::drawn( array( 'shop_switches' => array( $key ) ) )[ $key ]['value'], $key . ' following the shop, with no script' );
			}
		}
	}

	public function test_every_field_shows_with_the_3d_view_and_each_trick_with_the_trick_buttons_too(): void {
		$fields = self::form( array() );
		foreach ( ThreeCard::ids() as $key ) {
			$when = (array) ( $fields[ $key ]['visibleWhen'] ?? array() );
			self::assertSame( array( '3d', 'both', 'shop' ), $when['board_view'] ?? null, $key . ': the shop\'s default is both (D-2492)' );
			self::assertSame( in_array( $key, self::TRICKS, true ) ? array( '1', 'shop' ) : null, $when['tricks'] ?? null, $key );
			// From 1.11.0 a switch the shop sets a default for gives way to Use the shop's defaults (#347, D-3270).
			self::assertSame( ShopChoice::has( $key ) ? array( 'false' ) : null, $when['follow_shop'] ?? null, $key );
			self::assertCount( ( in_array( $key, self::TRICKS, true ) ? 2 : 1 ) + ( ShopChoice::has( $key ) ? 1 : 0 ), $when, $key );
		}
	}

	public function test_the_form_with_no_script_hides_what_waits_for_the_3d_view_or_the_trick_buttons_as_saved(): void {
		$group = ( new ThreeCard( new Fields() ) )->group( array() );
		self::assertSame( 'cbuild-kit-settings-three', $group['id'] );
		self::assertSame( '3D view', $group['legend'] );
		$hidden = static fn( array $settings ): array => array_map( static fn( array $field ): bool => (bool) ( $field['hidden'] ?? false ), self::drawn( $settings ) );
		self::assertSame( array_fill_keys( ThreeCard::ids(), true ), $hidden( array() ), 'all hidden on a 2D kit' );
		self::assertSame( array_fill_keys( ThreeCard::ids(), false ), $hidden( array( 'board_view' => 'both' ) ) );
		$off = $hidden(
			array(
				'board_view' => '3d',
				'tricks'     => false,
			)
		);
		self::assertSame( array_fill_keys( self::TRICKS, true ), array_intersect_key( $off, array_flip( self::TRICKS ) ), 'each trick waits for the Trick buttons' );
		self::assertSame( array( 'tricks' => false, 'view_zoom' => false ), array_intersect_key( $off, array_flip( array( 'tricks', 'view_zoom' ) ) ) );
	}

	public function test_where_it_opens_lists_only_the_views_left_on(): void {
		$values = static fn( array $settings ): array => self::offered( $settings );
		self::assertSame( array( 'build', 'graphic', 'top' ), $values( array() ) );
		self::assertSame(
			array(
				'build'   => null,
				'graphic' => array( 'view_graphic' => array( '1', 'shop' ) ),
				'top'     => array( 'view_top' => array( 'true' ) ),
			),
			array_column( array_map( static fn( array $one ): array => $one + array( 'when' => null ), (array) ( self::form( array() )['view_3d_opens']['elements'] ?? array() ) ), 'when', 'value' ),
			'the script lists each place while its button is on, as the switches change (#260, D-2173)'
		);
		self::assertSame( array( 'build', 'top' ), $values( array( 'view_graphic' => false ) ) );
		self::assertSame( array( 'build', 'graphic' ), $values( array( 'view_top' => false ) ) );
		self::assertSame(
			array( 'build' ),
			$values(
				array(
					'view_top'     => false,
					'view_graphic' => false,
				)
			),
			'the build always, as Reset view always is'
		);
		self::assertSame( array( 'build', 'graphic', 'top' ), $values( array( 'view_side' => false ) ), 'a view it never opens on changes nothing' );
		self::assertSame( array( 'build', 'top' ), array_keys( self::drawn( array( 'view_graphic' => false ) )['view_3d_opens']['options'] ), 'and with no script' );
		self::assertSame(
			array( 'The build, as Reset view shows it', 'The close-up, as Close up shows it', 'The top, as Top shows it' ),
			array_column( (array) ( self::form( array() )['view_3d_opens']['elements'] ?? array() ), 'label' )
		);

		$opens = static fn( array $settings ): array => array( self::form( $settings )['view_3d_opens']['value'], self::drawn( $settings )['view_3d_opens']['value'] );
		self::assertSame( array( 'top', 'top' ), $opens( array( 'view_3d_opens' => 'top' ) ) );
		self::assertSame(
			array( 'build', 'build' ),
			$opens(
				array(
					'view_3d_opens' => 'top',
					'view_top'      => false,
				)
			),
			'a view whose button is off opens on the build, as the builder does (D-1951)'
		);
		self::assertSame( array( 'graphic', 'graphic' ), $opens( array( 'view_3d_opens' => 'graphic', 'view_top' => false ) ) );
		self::assertSame( array( 'build', 'build' ), $opens( array( 'view_3d_opens' => 'side' ) ), 'a place it has no camera for' );
		self::assertSame( array( 'build', 'build' ), $opens( array( 'view_3d_opens' => 2 ) ) );
	}

	public function test_the_help_is_one_short_sentence_where_the_label_does_not_say_it_all(): void {
		$fields = self::form( array() );
		$helped = array( 'tricks', 'view_zoom', 'view_pan', 'view_3d_opens', 'ar' );
		foreach ( ThreeCard::ids() as $key ) {
			$help = (string) ( $fields[ $key ]['description'] ?? '' );
			self::assertSame( in_array( $key, $helped, true ), '' !== $help, $key . ': a trick or a view is named by its button alone (D-1904)' );
			self::assertLessThanOrEqual( 140, mb_strlen( $help ), $key );
		}
		self::assertSame(
			array(
				'In the 3D view, buttons that play an ollie, a kickflip and three more tricks. None plays until it is pressed.',
				'The mouse wheel, a pinch and the zoom buttons. Off, the board stays the size it opens at.',
				'Moving the board across the view, to bring a part to the middle. Off, the board stays in the middle.',
				'Where the camera starts each time the 3D view opens: the build, or a view whose button is on.',
				'On phones that can, a button in the 3D view shows the board at real size. On a computer it shows a code to open it on a phone.',
			),
			array_map( static fn( string $key ): mixed => $fields[ $key ]['description'], $helped )
		);
		$drawn = self::drawn( array() );
		self::assertSame( $fields['tricks']['description'], $drawn['tricks']['note'], 'with no script, the same help as the kit\'s: one wording for the Trick buttons (the auditor\'s minor, D-2011)' );
		self::assertSame( $fields['view_zoom']['description'], $drawn['view_zoom']['note'] );
		self::assertSame( '', $drawn['trick_ollie']['note'] );
		$card = ThreeCard::form( array() )['card']->toArray();
		self::assertSame( 'Shown with the 3D view, chosen in Layout\'s Board view. Turning the board and Reset view are always there.', $card['description'] ?? null );
	}

	public function test_the_closed_card_says_how_many_controls_are_off(): void {
		$said = static fn( array $settings ): mixed => self::form( $settings )['three_said']['value'];
		self::assertSame( 'No 3D view', $said( array() ) );
		self::assertSame( 'Every control on', $said( array( 'board_view' => '3d' ) ) );
		self::assertSame(
			'1 control off',
			$said(
				array(
					'board_view' => 'both',
					'view_pan'   => false,
				)
			)
		);
		self::assertSame(
			'2 controls off',
			$said(
				array(
					'board_view'  => 'both',
					'view_pan'    => false,
					'trick_ollie' => false,
					'view_zoom'   => true,
				)
			)
		);
	}

	// The auditor's should-fix (D-2011): the Build tab's choice of where the view opens is the domain's own, so for every
	// combination of the view buttons and every place a kit may store, the place it shows selected, with the script and
	// without, is the one the builder opens on, `KitSettings::view3dOpens`.
	public function test_the_place_shown_selected_is_where_the_builder_opens_for_every_combination_of_view_buttons(): void {
		$checked = 0;
		for ( $mask = 0; $mask < 16; $mask++ ) {
			$settings = array(
				'schema_version' => 1,
				'view_3d'        => true,
				'board_view'     => '3d',
			);
			foreach ( self::VIEWS as $at => $key ) {
				$settings[ $key ] = 0 !== ( $mask & ( 1 << $at ) );
			}
			foreach ( array( null, 'build', 'graphic', 'top' ) as $opens ) {
				$document = null === $opens ? $settings : $settings + array( 'view_3d_opens' => $opens );
				$builder  = KitSettings::fromDocument( $document )->view3dOpens;
				$case     = $mask . ' ' . ( $opens ?? 'none' );
				self::assertSame( $builder, self::form( $document )['view_3d_opens']['value'], $case );
				self::assertSame( $builder, self::drawn( $document )['view_3d_opens']['value'], $case . ', with no script' );
				self::assertContains( $builder, self::offered( $document ), $case . ': among the places offered' );
				++$checked;
			}
		}
		self::assertSame( 64, $checked );
	}

	// The 1.11.0 release audit's ALL-K2-7: a kit that follows the shop's close up offers the close up, as the script's
	// rule reads each value a place's `when` lists.
	public function test_a_kit_following_the_shops_close_up_offers_the_close_up(): void {
		$document = array(
			'schema_version' => 1,
			'view_3d'        => true,
			'board_view'     => '3d',
			'shop_switches'  => array( 'view_graphic' ),
		);
		self::assertSame( 'shop', self::form( $document )['view_graphic']['value'] );
		self::assertSame( array( 'build', 'graphic', 'top' ), self::offered( $document ) );
	}

	/**
	 * The places the admin kit lists for a document, as it reads the form: each whose buttons hold a value its `when`
	 * lists, a switch read as the script's data holds it, `true` or `false` (holds.ts, ALL-K2-7).
	 *
	 * @param array<mixed> $settings The settings document.
	 * @return list<string>
	 */
	private static function offered( array $settings ): array {
		$form     = self::form( $settings );
		$offered  = array();
		$elements = $form['view_3d_opens']['elements'] ?? array();
		foreach ( is_array( $elements ) ? $elements : array() as $element ) {
			$when = is_array( $element ) && is_array( $element['when'] ?? null ) ? $element['when'] : array();
			$on   = true;
			foreach ( $when as $button => $values ) {
				$value = $form[ $button ]['value'] ?? null;
				$data  = 'boolean' === ( $form[ $button ]['type'] ?? null ) ? ( '1' === $value ? 'true' : 'false' ) : (string) $value;
				$on    = $on && in_array( $data, (array) $values, true );
			}
			if ( $on && is_array( $element ) ) {
				$offered[] = (string) $element['value'];
			}
		}
		return $offered;
	}
}
