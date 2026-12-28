<?php
/**
 * The switches of the Build tab's Layout card: what the builder shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Words\ListWords;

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
	 * The switches in the order they are shown, the board's view among them: one list for both forms (the cohesion
	 * review's C-94). From 1.8.0 the trick buttons, where the 3D view opens and See it at real size are the 3D view
	 * card's (`ThreeCard`, D-1904).
	 */
	private const array KEYS = array( 'guide', 'picks', 'ratings', 'board_view', 'save_build', 'build_link', GraphicSwitch::KEY );

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields            $fields  Draws the fields.
	 * @param list<GraphicType> $unsaved The types of graphic no image editor of the site saves, said under Your own
	 *                                   graphic (#294, D-2731).
	 */
	public function __construct( private Fields $fields, private array $unsaved = array() ) {}

	/**
	 * The switches with no script: a box each, and the board's view a list. The 3D view's are `ThreeCard`'s from 1.8.0.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return list<array<string, mixed>>
	 */
	public function groups( array $settings ): array {
		$fields = array();
		foreach ( self::KEYS as $key ) {
			$fields[] = 'board_view' === $key ? $this->boardBox( $settings ) : $this->box( $key, self::label( $key ), GraphicSwitch::KEY === $key ? EditorLine::noted( self::note( $key ), $this->unsaved ) : self::note( $key ), $settings );
		}
		return $fields;
	}

	/**
	 * The switches in the admin kit's form. The 3D view's are `ThreeCard`'s from 1.8.0 (D-1904).
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed>      $settings The settings document to show.
	 * @param list<GraphicType> $unsaved  The types of graphic no image editor of the site saves, said under Your own
	 *                                    graphic from 1.10.0 (#294, D-2731).
	 * @return list<Field>
	 */
	public static function form( array $settings, array $unsaved = array() ): array {
		$fields = array();
		foreach ( self::KEYS as $key ) {
			$field = match ( $key ) {
				// From 1.5.0 the board's view in place of the 3D view's switch (#156, D-690): the 2D picture, the 3D view or
				// both, or from 1.10.0 the shop's default (D-2492).
				'board_view'    => FollowShop::hidden(
					Field::of( 'board_view', Cards::name( 'settings.board_view' ), self::boardLabel(), 'text' )
						->control( 'radio' )
						->choices( ShopChoice::choices( 'board_view', self::boards() ) )
						->help( self::boardHelp() )
						->value( ShopChoice::value( $settings, 'board_view' ) )
						->at( Cards::IDS . '-settings-board_view' )
				),
				default         => self::toggle( $key, $settings ),
			};
			$fields[] = $field;
		}
		return array( ...$fields, ...EditorLine::fields( $unsaved ) );
	}

	/**
	 * The fields' ids in the admin kit's form, in its order, for the Layout card.
	 *
	 * @since 1.6.0
	 *
	 * @return list<string>
	 */
	public static function ids(): array {
		return self::KEYS;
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
		$named = $settings[ ShopSwitches::BOARD ] ?? null;
		$on    = $settings[ SettingsKeys::VIEW_3D ] ?? null;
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
			'save_build' => __( 'Save build', 'creative-skateboard-builder' ),
			'build_link' => __( 'Link to this build', 'creative-skateboard-builder' ),
			GraphicSwitch::KEY => __( 'Your own graphic', 'creative-skateboard-builder' ),
			'board_view'    => self::boardLabel(),
			'view_3d'       => __( '3D view', 'creative-skateboard-builder' ),
			// The 3D view card's are ThreeWords' (the 1.14.0 audit's ADM-213), which 1.13.0's code still asks here.
			default         => ThreeWords::of( $key ),
		};
	}

	/**
	 * A switch with no script: from 1.10.0 a list of the shop's default and the kit's On and Off, which always sends one
	 * (D-2492).
	 *
	 * @param string       $key      The switch's key in the settings.
	 * @param string       $label    Its label.
	 * @param string       $note     What it does.
	 * @param array<mixed> $settings The settings document to show.
	 * @return array<string, mixed>
	 */
	private function box( string $key, string $label, string $note, array $settings ): array {
		return $this->fields->field(
			Cards::IDS . '-settings-' . $key,
			Cards::FIELD . '[settings][' . $key . ']',
			$label,
			'select',
			ShopChoice::value( $settings, $key ),
			array(
				'options' => ShopChoice::choices( $key ),
				'note'    => $note,
			)
		);
	}

	/**
	 * The board's view with no script, from 1.5.0 in place of the 3D view's box (#156, D-690), read as the kit is: the 2D
	 * picture where it says nothing, so an update changes no builder.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array<string, mixed>
	 */
	private function boardBox( array $settings ): array {
		return $this->fields->field(
			Cards::IDS . '-settings-board_view',
			Cards::FIELD . '[settings][board_view]',
			self::boardLabel(),
			'select',
			ShopChoice::value( $settings, 'board_view' ),
			array(
				'options' => ShopChoice::choices( 'board_view', self::boards() ),
				'note'    => ListWords::sentences( self::boardHelp(), __( 'To choose its trick buttons and where it opens, choose 3D view or Both under Board view, then save.', 'creative-skateboard-builder' ) ),
			)
		);
	}

	/**
	 * A switch in the admin kit's form: from 1.10.0 the shop's default or the kit's own (D-2492).
	 *
	 * @param string       $key      The switch's key in the settings.
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function toggle( string $key, array $settings ): Field {
		return ShopChoice::field( $key, self::label( $key ), $settings )->help( self::help( $key ) );
	}

	/**
	 * What a switch does, as the form with no script says it.
	 *
	 * @param string $key The switch's key in the settings.
	 */
	private static function note( string $key ): string {
		return match ( $key ) {
			'guide'      => __( 'At the builder\'s start, offers a few optional questions that lead to suggested builds. Off, the builder starts at its first step with no questions.', 'creative-skateboard-builder' ),
			'picks'      => __( 'A card whose part a suggested build uses says which, such as "Picked for Street". Off, no card says it.', 'creative-skateboard-builder' ),
			'ratings'    => __( 'A card whose part has reviews shows its star and score. Off, no card shows them. They are never shown while WooCommerce\'s star ratings are off.', 'creative-skateboard-builder' ),
			GraphicSwitch::KEY => __( 'A deck whose Part specs take your own graphic lets the shopper upload an image of their own and order it printed on that deck, once they confirm its proof.', 'creative-skateboard-builder' ),
			default      => self::help( $key ),
		};
	}

	/**
	 * What a switch does, as the admin kit's help says it, 140 characters at most.
	 *
	 * @param string $key The switch's key in the settings.
	 */
	private static function help( string $key ): string {
		return match ( $key ) {
			'guide'      => /* translators: A field's help, 140 characters at most. */ __( 'A few optional questions at the builder\'s start that lead to suggested builds.', 'creative-skateboard-builder' ),
			'picks'      => /* translators: A field's help, 140 characters at most. */ __( 'A card whose part a suggested build uses says which, such as "Picked for Street".', 'creative-skateboard-builder' ),
			'ratings'    => /* translators: A field's help, 140 characters at most. */ __( 'A card whose part has reviews shows its star and score, while WooCommerce\'s star ratings are on.', 'creative-skateboard-builder' ),
			GraphicSwitch::KEY => /* translators: A field's help, 140 characters at most. */ __( 'A deck that takes one lets the shopper upload an image of their own, printed on the deck once they confirm its proof.', 'creative-skateboard-builder' ),
			'save_build' => /* translators: A field's help, 140 characters at most. */ __( 'At the review, saves the build to the shopper\'s My builds, or offers a way to sign in. Off, builds saved before stay.', 'creative-skateboard-builder' ),
			default      => /* translators: A field's help, 140 characters at most. */ __( 'At the review, the build\'s link with Copy link, to share it. Off, a link shared before still opens, and the QR code opens the builder.', 'creative-skateboard-builder' ),
		};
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
		return BoardViews::named();
	}
}
