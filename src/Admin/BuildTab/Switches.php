<?php
/**
 * The switches of the Build tab's Layout card: what the builder shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Layout section's switches for what the builder shows (1.3.0, D-409): "Help me choose" at its start, and on the
 * cards the ready builds that pick a part and its rating, kept in the settings document. Each is ticked for a kit that
 * has none, as one saved before 1.3.0, and its box sends 0 unticked, so a form that sends none keeps the kit's. From
 * 1.4.0 the 3D view, and its trick buttons, shown only once the kit's 3D view is saved on (#139, D-474); from 1.5.0
 * the board's view in its place (#156, D-690), with the trick buttons drawn hidden till then, so the admin kit shows
 * them as the 3D view is chosen (F53, D-609), and the review's Save build and the build's link (S1, S2, D-650). From
 * 1.6.0, See it at real size, after where the 3D view opens (D-909).
 *
 * @since 1.6.0
 */
final class Switches {

	/**
	 * The switches in the order they are shown, the board's view among them.
	 */
	private const KEYS = array( 'guide', 'picks', 'ratings', 'board_view', 'tricks', 'save_build', 'build_link' );

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The switches with no script: a box each, the board's view a list, and where the 3D view opens and See it at real
	 * size after the trick buttons, hidden as they are until the 3D view is saved on, posting what the kit has.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return list<array<string, mixed>>
	 */
	public function groups( array $settings ): array {
		$fields = array();
		$hidden = ! self::board( $settings )->offers3d();
		foreach ( self::KEYS as $key ) {
			if ( 'board_view' === $key ) {
				// From 1.5.0 the board's view in place of the 3D view's box (#156, D-690), read as the kit is: the 2D
				// picture where it says nothing, so an update changes no builder.
				$fields[] = $this->fields->field(
					Cards::IDS . '-settings-board_view',
					Cards::FIELD . '[settings][board_view]',
					self::boardLabel(),
					'select',
					self::board( $settings )->value,
					array(
						'options' => self::boards(),
						'note'    => self::boardHelp() . ' ' . __( 'Save with the 3D view or both chosen to choose its trick buttons and where it opens.', 'creative-skateboard-builder' ),
					)
				);
				continue;
			}
			// Drawn always, so the admin kit shows the trick buttons the moment the 3D view is chosen (F53, #192, D-609);
			// with no script they are hidden until the 3D view is saved on, and post what the kit has (D-474).
			$fields[] = $this->box( $key, self::label( $key ), self::note( $key ), $settings, 'tricks' === $key && $hidden );
			if ( 'tricks' === $key ) {
				$fields[] = $this->opens( $settings, $hidden );
				// See it at real size (1.6.0, D-909), hidden as the trick buttons are, posting what the kit has.
				$fields[] = $this->box( 'ar', self::label( 'ar' ), self::help( 'ar' ), $settings, $hidden );
			}
		}
		return $fields;
	}

	/**
	 * The switches in the admin kit's form, the trick buttons, where the 3D view opens and See it at real size shown
	 * as the board's view includes 3D (F53, #192, D-690).
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return list<Field>
	 */
	public static function form( array $settings ): array {
		$fields = array();
		foreach ( self::KEYS as $key ) {
			if ( 'board_view' === $key ) {
				// From 1.5.0 the board's view in place of the 3D view's switch (#156, D-690): the 2D picture, the 3D view or
				// both.
				$fields[] = Field::of( 'board_view', Cards::name( 'settings.board_view' ), self::boardLabel(), 'text' )
					->control( 'radio' )
					->choices( self::boards() )
					->help( self::boardHelp() )
					->value( self::board( $settings )->value )
					->at( Cards::IDS . '-settings-board_view' );
				continue;
			}
			$switch = self::toggle( $key, $settings );
			if ( 'tricks' !== $key ) {
				$fields[] = $switch;
				continue;
			}
			// Where the 3D view opens (the options audit's T2, D-660), and See it at real size (1.6.0, D-909) after it.
			$fields[] = $switch->visibleWhen( 'board_view', Cards::SOLID );
			$fields[] = Field::of( 'view_3d_opens', Cards::name( 'settings.view_3d_opens' ), __( 'The 3D view opens on', 'creative-skateboard-builder' ), 'text' )
				->control( 'select' )
				->choices( self::places() )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'Where the camera starts each time the 3D view opens. Shoppers can still turn it and use every view button.', 'creative-skateboard-builder' ) )
				->value( self::opening( $settings ) )
				->at( Cards::IDS . '-settings-view_3d_opens' )
				->visibleWhen( 'board_view', Cards::SOLID );
			$fields[] = self::toggle( 'ar', $settings )->visibleWhen( 'board_view', Cards::SOLID );
		}
		return $fields;
	}

	/**
	 * The fields' ids in the admin kit's form, in its order, for the Layout card.
	 *
	 * @since 1.6.0
	 *
	 * @return list<string>
	 */
	public static function ids(): array {
		return array( 'guide', 'picks', 'ratings', 'board_view', 'tricks', 'view_3d_opens', 'ar', 'save_build', 'build_link' );
	}

	/**
	 * The kit's board view as the builder reads it (D-690): the one it stores where its `view_3d` agrees, otherwise the
	 * one `view_3d` stands for, the 2D picture where it has neither.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	public static function board( array $settings ): BoardView {
		$named = $settings['board_view'] ?? null;
		$on    = $settings['view_3d'] ?? null;
		return BoardView::read( is_string( $named ) ? BoardView::tryFrom( $named ) : null, is_bool( $on ) ? $on : null );
	}

	/**
	 * A switch's label, the same in the admin kit, the form without a script and a save's notice.
	 *
	 * @since 1.6.0
	 *
	 * @param string $key The switch's key in the settings.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'guide'      => __( 'Help me choose', 'creative-skateboard-builder' ),
			'picks'      => __( 'Ready-build picks on cards', 'creative-skateboard-builder' ),
			'ratings'    => __( 'Ratings on cards', 'creative-skateboard-builder' ),
			'tricks'     => __( 'Trick buttons', 'creative-skateboard-builder' ),
			'save_build' => __( 'Save build', 'creative-skateboard-builder' ),
			'build_link' => __( 'Link to this build', 'creative-skateboard-builder' ),
			'board_view' => self::boardLabel(),
			default      => __( 'See it at real size', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * Whether a switch is on: where the kit says nothing, it is.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @param string       $key      The switch's key in the settings.
	 */
	private static function on( array $settings, string $key ): string {
		return false === ( $settings[ $key ] ?? true ) ? '' : '1';
	}

	/**
	 * A switch's box with no script, which sends 0 unticked, so a form that sends none keeps the kit's.
	 *
	 * @param string       $key      The switch's key in the settings.
	 * @param string       $label    Its label.
	 * @param string       $note     What it does.
	 * @param array<mixed> $settings The settings document to show.
	 * @param bool         $hidden   Whether it waits, hidden, for the 3D view.
	 * @return array<string, mixed>
	 */
	private function box( string $key, string $label, string $note, array $settings, bool $hidden ): array {
		return $this->fields->field(
			Cards::IDS . '-settings-' . $key,
			Cards::FIELD . '[settings][' . $key . ']',
			$label,
			'checkbox',
			self::on( $settings, $key ),
			array(
				'note'     => $note,
				'unticked' => '0',
				'hidden'   => $hidden,
			)
		);
	}

	/**
	 * Where the 3D view opens, with no script (the options audit's T2, D-660), hidden as the trick buttons are.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @param bool         $hidden   Whether it waits, hidden, for the 3D view.
	 * @return array<string, mixed>
	 */
	private function opens( array $settings, bool $hidden ): array {
		return $this->fields->field(
			Cards::IDS . '-settings-view_3d_opens',
			Cards::FIELD . '[settings][view_3d_opens]',
			__( 'The 3D view opens on', 'creative-skateboard-builder' ),
			'select',
			self::opening( $settings ),
			array(
				'options' => self::places(),
				'note'    => __( 'Where the camera starts each time the 3D view opens. Shoppers can still turn it and use every view button.', 'creative-skateboard-builder' ),
				'hidden'  => $hidden,
			)
		);
	}

	/**
	 * A switch in the admin kit's form.
	 *
	 * @param string       $key      The switch's key in the settings.
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function toggle( string $key, array $settings ): Field {
		return Cards::toggle( $key, 'settings.' . $key, self::label( $key ), self::on( $settings, $key ) )->help( self::help( $key ) );
	}

	/**
	 * What a switch does, as the form with no script says it.
	 *
	 * @param string $key The switch's key in the settings.
	 */
	private static function note( string $key ): string {
		return match ( $key ) {
			'guide'      => __( 'At the builder\'s start, offers a few optional questions that recommend ready builds. Off, the builder starts at its first step with no questions.', 'creative-skateboard-builder' ),
			'picks'      => __( 'A card whose part a ready build uses says which, such as "Picked for Street". Off, no card says it.', 'creative-skateboard-builder' ),
			'ratings'    => __( 'A card whose part has reviews shows its star and score. Off, no card shows them. They are never shown while WooCommerce\'s star ratings are off.', 'creative-skateboard-builder' ),
			'tricks'     => __( 'The 3D view offers buttons that play an ollie, a kickflip, a heelflip, a pop shove-it and a 360 flip. None plays until it is pressed.', 'creative-skateboard-builder' ),
			'save_build' => __( 'At the review, saves the build to the shopper\'s My builds, or offers a way to sign in. Off, builds saved before stay.', 'creative-skateboard-builder' ),
			default      => __( 'At the review, the build\'s link with Copy link, to share it. Off, a link shared before still opens.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * What a switch does, as the admin kit's help says it, 140 characters at most.
	 *
	 * @param string $key The switch's key in the settings.
	 */
	private static function help( string $key ): string {
		return match ( $key ) {
			'guide'      => /* translators: A field's help, 140 characters at most. */ __( 'A few optional questions at the builder\'s start that recommend ready builds.', 'creative-skateboard-builder' ),
			'picks'      => /* translators: A field's help, 140 characters at most. */ __( 'A card whose part a ready build uses says which, such as "Picked for Street".', 'creative-skateboard-builder' ),
			'ratings'    => /* translators: A field's help, 140 characters at most. */ __( 'A card whose part has reviews shows its star and score, while WooCommerce\'s star ratings are on.', 'creative-skateboard-builder' ),
			'tricks'     => /* translators: A field's help, 140 characters at most. */ __( 'In the 3D view, buttons that play an ollie, a kickflip and three more tricks. None plays until it is pressed.', 'creative-skateboard-builder' ),
			'save_build' => /* translators: A field's help, 140 characters at most. */ __( 'At the review, saves the build to the shopper\'s My builds, or offers a way to sign in. Off, builds saved before stay.', 'creative-skateboard-builder' ),
			'build_link' => /* translators: A field's help, 140 characters at most. */ __( 'At the review, the build\'s link with Copy link, to share it. Off, a link shared before still opens.', 'creative-skateboard-builder' ),
			default      => /* translators: A field's help, 140 characters at most. */ __( 'On phones that can, a button in the 3D view shows the board in the room at its real size.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The places the 3D view may open on, by the names its buttons have (the options audit's T2, D-660).
	 *
	 * @return array<string, string>
	 */
	private static function places(): array {
		return array(
			'build'   => __( 'The build, as Reset view shows it', 'creative-skateboard-builder' ),
			'graphic' => __( 'The graphic, as Graphic close-up shows it', 'creative-skateboard-builder' ),
			'top'     => __( 'The top, as Top shows it', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * Where the kit's 3D view opens: the place it stores, or the build for one it does not know or has none.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function opening( array $settings ): string {
		$opens = $settings['view_3d_opens'] ?? null;
		return is_string( $opens ) && in_array( $opens, KitSettings::OPENS, true ) ? $opens : KitSettings::OPENS[0];
	}

	/**
	 * Board view's label (1.5.0, #156, D-690).
	 */
	private static function boardLabel(): string {
		return __( 'Board view', 'creative-skateboard-builder' );
	}

	/**
	 * Board view's help (1.5.0, D-690).
	 */
	private static function boardHelp(): string {
		return /* translators: A field's help, 140 characters at most. */ __( 'The 3D view is drawn from the parts\' sizes, true to scale with shapes simplified. Where a browser can\'t show it, the 2D picture stays.', 'creative-skateboard-builder' );
	}

	/**
	 * The board's views, by the value `board_view` stores (1.5.0, #156, D-690).
	 *
	 * @return array<string, string>
	 */
	private static function boards(): array {
		return array(
			BoardView::Flat->value  => __( '2D picture', 'creative-skateboard-builder' ),
			BoardView::Solid->value => __( '3D view: the board opens in 3D', 'creative-skateboard-builder' ),
			BoardView::Both->value  => __( 'Both: the 2D picture with View in 3D', 'creative-skateboard-builder' ),
		);
	}
}
