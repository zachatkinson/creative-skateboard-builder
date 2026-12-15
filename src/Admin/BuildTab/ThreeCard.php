<?php
/**
 * The Build tab's 3D view card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\{Card, Field};
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens;
use CreativeBranding\SkateboardBuilder\Words\ControlWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 3D view's controls, each a switch of the kit's (1.8.0, L2-5, D-1904, on D-1951's `ViewControls`): the Trick
 * buttons with each trick under them, then zoom, pan and each view button, where the view opens, which lists only the
 * views left on, and See it at real size. Each is on for a kit that never set it (memory: feature switches per kit),
 * and all of it shows only while the board's view includes the 3D view, as the Layout card's Board view chooses. The
 * trick buttons, where the view opens and See it at real size were the Layout card's until 1.8.0.
 *
 * @since 1.8.0
 */
final class ThreeCard {

	/**
	 * The no-script group's name after the prefix of every control's ID.
	 *
	 * @since 1.8.0
	 */
	public const string GROUP = 'settings-three';

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The card's fields' ids, each its key in the settings, in the order they are shown: the Trick buttons and each
	 * trick, zoom, pan, each view button, where the view opens and See it at real size.
	 *
	 * @since 1.8.0
	 *
	 * @return list<string>
	 */
	public static function ids(): array {
		return array( 'tricks', ...array_values( ViewControls::TRICKS ), ViewControls::ZOOM, ViewControls::PAN, ...array_values( ViewControls::VIEWS ), 'view_3d_opens', 'ar' );
	}

	/**
	 * The card's fields with no script, in a group of the Layout section: each hidden, posting what the kit has, until
	 * the 3D view is saved on, and each trick until the Trick buttons are too.
	 *
	 * @since 1.8.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}
	 */
	public function group( array $settings ): array {
		$flat   = ! Switches::board( $settings )->offers3d();
		$tricks = '1' === SwitchBox::value( $settings, 'tricks' );
		$fields = array();
		foreach ( self::ids() as $key ) {
			$hidden   = $flat || ( self::trick( $key ) && ! $tricks );
			$fields[] = 'view_3d_opens' === $key
				? $this->fields->field(
					Cards::at( 'settings.' . $key ),
					Cards::name( 'settings.' . $key ),
					self::label( $key ),
					'select',
					self::opening( $settings ),
					array(
						'options' => self::places( $settings ),
						'note'    => self::help( $key ),
						'hidden'  => $hidden,
					)
				)
				: $this->fields->field(
					Cards::at( 'settings.' . $key ),
					Cards::name( 'settings.' . $key ),
					self::label( $key ),
					...self::control( $key, $settings, $hidden )
				);
		}
		return Cards::group( Cards::IDS . '-' . self::GROUP, $fields, self::title() );
	}

	/**
	 * The card in the admin kit's form, closed, saying how many of its switches are off.
	 *
	 * @since 1.8.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( array $settings ): array {
		$fields = array();
		$off    = 0;
		foreach ( self::ids() as $key ) {
			if ( 'view_3d_opens' === $key ) {
				// Every place, each offered while its button is on, so the list follows the switches as they change, and
				// a place whose button goes off gives way to the build (#260, D-2173).
				$field = Field::of( $key, Cards::name( 'settings.' . $key ), self::label( $key ), 'text' )
					->control( 'select' )
					->choices( self::places( array() ), PlaceButtons::when( ShopChoice::on( ShopSwitches::CLOSE_UP ) ) )
					->value( self::opening( $settings ) )
					->at( Cards::at( 'settings.' . $key ) );
			} else {
				$value = SwitchBox::value( $settings, $key );
				$off  += '' === $value ? 1 : 0;
				// From 1.10.0 the Trick buttons, the close up and See it at real size are the shop's default or the kit's own
				// (D-2492).
				$field = ShopChoice::has( $key ) ? ShopChoice::field( $key, self::label( $key ), $settings ) : Cards::toggle( $key, 'settings.' . $key, self::label( $key ), $value );
			}
			$help  = self::help( $key );
			$field = ( '' === $help ? $field : $field->help( $help ) )->visibleWhen( 'board_view', ShopChoice::on( 'board_view' ) );
			// A trick shows while the Trick buttons are on, as the builder offers it only then (D-1951).
			$fields[] = self::trick( $key ) ? $field->visibleWhen( 'tricks', ShopChoice::on( 'tricks' ) ) : $field;
		}
		$fields[] = Field::says( 'three_said', self::title(), self::said( $settings, $off ) );
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'three_card', self::title(), self::ids() )
				->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'Shown with the 3D view, chosen in Layout\'s Board view. Turning the board and Reset view are always there.', 'creative-skateboard-builder' ) )
				->closed( 'three_said' ),
		);
	}

	/**
	 * A field's label, the same in the admin kit, the form without a script and a save's notice: a trick or a view
	 * button as the shopper's button is named.
	 *
	 * @since 1.8.0
	 *
	 * @param string $key The field's key in the settings.
	 */
	public static function label( string $key ): string {
		// A trick's and a view button's words are the shopper's button's, said once (COH-D-1, D-2351).
		$named = ControlWords::keyed( $key );
		if ( '' !== $named ) {
			return $named;
		}
		return match ( $key ) {
			ViewControls::ZOOM => _x( 'Zoom', 'the 3D view\'s zoom, a switch', 'creative-skateboard-builder' ),
			ViewControls::PAN  => _x( 'Pan', 'the 3D view\'s pan, a switch', 'creative-skateboard-builder' ),
			default            => Switches::label( $key ),
		};
	}

	/**
	 * The card's title, said once for its card, its group with no script and its summary.
	 */
	private static function title(): string {
		return __( '3D view', 'creative-skateboard-builder' );
	}

	/**
	 * A switch's control with no script, after its id, name and label: from 1.10.0 a list of the shop's default and the
	 * kit's own for a switch the shop sets (D-2492), a box that sends 0 unticked for the rest.
	 *
	 * @param string       $key      The field's key in the settings.
	 * @param array<mixed> $settings The settings document to show.
	 * @param bool         $hidden   Whether it is drawn hidden.
	 * @return array{0: string, 1: string, 2: array<string, mixed>}
	 */
	private static function control( string $key, array $settings, bool $hidden ): array {
		if ( ShopChoice::has( $key ) ) {
			return array(
				'select',
				ShopChoice::value( $settings, $key ),
				array(
					'options' => ShopChoice::choices( $key ),
					'note'    => self::help( $key ),
					'hidden'  => $hidden,
				),
			);
		}
		return array(
			'checkbox',
			SwitchBox::value( $settings, $key ),
			array(
				'note'     => self::help( $key ),
				'unticked' => '0',
				'hidden'   => $hidden,
			),
		);
	}

	/**
	 * Whether a field is a trick's own switch.
	 *
	 * @param string $key The field's key in the settings.
	 */
	private static function trick( string $key ): bool {
		return in_array( $key, ViewControls::TRICKS, true );
	}

	/**
	 * A field's help, 140 characters at most, or none where its label says it all: a trick or a view button is named by
	 * its button, and the card's help says the rest (D-1904).
	 *
	 * @param string $key The field's key in the settings.
	 */
	private static function help( string $key ): string {
		return match ( $key ) {
			'tricks'        => /* translators: A field's help, 140 characters at most. */ __( 'In the 3D view, buttons that play an ollie, a kickflip and three more tricks. None plays until it is pressed.', 'creative-skateboard-builder' ),
			'view_zoom'     => /* translators: A field's help, 140 characters at most. */ __( 'The mouse wheel, a pinch and the zoom buttons. Off, the board stays the size it opens at.', 'creative-skateboard-builder' ),
			'view_pan'      => /* translators: A field's help, 140 characters at most. */ __( 'Moving the board across the view, to bring a part to the middle. Off, the board stays in the middle.', 'creative-skateboard-builder' ),
			'view_3d_opens' => /* translators: A field's help, 140 characters at most. */ __( 'Where the camera starts each time the 3D view opens: the build, or a view whose button is on.', 'creative-skateboard-builder' ),
			'ar'            => /* translators: A field's help, 140 characters at most. */ __( 'On phones that can, a button in the 3D view shows the board at real size. On a computer it shows a code to open it on a phone.', 'creative-skateboard-builder' ),
			default         => '',
		};
	}

	/**
	 * The places the 3D view may open on, by the names its buttons have (the options audit's T2, D-660): the build, as
	 * Reset view always shows it, and each other place whose button the kit leaves on.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array<string, string>
	 */
	private static function places( array $settings ): array {
		$places = array( ViewOpens::Build->value => __( 'The build, as Reset view shows it', 'creative-skateboard-builder' ) );
		if ( self::offers( $settings, ViewOpens::Graphic ) ) {
			$places[ ViewOpens::Graphic->value ] = __( 'The close-up, as Close up shows it', 'creative-skateboard-builder' );
		}
		if ( self::offers( $settings, ViewOpens::Top ) ) {
			$places[ ViewOpens::Top->value ] = __( 'The top, as Top shows it', 'creative-skateboard-builder' );
		}
		return $places;
	}

	/**
	 * Where the kit's 3D view opens, as the builder reads it: the domain's own rule, `ViewControls::opens()`, on the
	 * document shown (D-1951, D-2011).
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function opening( array $settings ): string {
		$opens = $settings['view_3d_opens'] ?? null;
		$place = is_string( $opens ) ? ViewOpens::tryFrom( $opens ) : null;
		return self::controls( $settings )->opens( $place ?? ViewOpens::Build )->value;
	}

	/**
	 * Whether the kit leaves a place's view button on.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @param ViewOpens    $place    The place, not the build.
	 */
	private static function offers( array $settings, ViewOpens $place ): bool {
		return in_array( $place->value, self::controls( $settings )->views(), true );
	}

	/**
	 * The controls the document shown offers, read as the builder reads them: each on unless the kit says off.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function controls( array $settings ): ViewControls {
		return ViewControls::of( static fn( string $key ): bool => '1' === SwitchBox::value( $settings, $key ) );
	}

	/**
	 * What the closed card says: no 3D view, every control on, or how many of its switches are off.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @param int          $off      How many of its switches are off.
	 */
	private static function said( array $settings, int $off ): string {
		if ( ! Switches::board( $settings )->offers3d() ) {
			return __( 'No 3D view', 'creative-skateboard-builder' );
		}
		if ( 0 === $off ) {
			return __( 'Every control on', 'creative-skateboard-builder' );
		}
		/* translators: %s: how many of the 3D view's switches are off. */
		return sprintf( _n( '%s control off', '%s controls off', $off, 'creative-skateboard-builder' ), number_format_i18n( $off ) );
	}
}
