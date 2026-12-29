<?php
/**
 * What the kit offers of the 3D view (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildAssembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the kit offers of the 3D view.
 *
 * The view, its trick buttons, AR, where it opens, and its canvas's classes.
 *
 * @since 1.7.0
 */
final class ThreeSwitches {

	/**
	 * The 3D view's part of the view (1.4.0, #139): whether the kit offers it, whether it offers the trick buttons, and
	 * the canvas's classes: its own, then the `cbuild_part_classes` of each part whose image it draws (the deck, the
	 * grip and the wheels; D-584). From 1.5.0 the place it opens on, as its buttons name it: the build's is `reset`
	 * (the options audit's T2, D-660), and whether the board opens in 3D, the kit's Board view the 3D view (#156, D-690).
	 * From 1.6.0 whether it offers See it at real size, the board in the room, which the device's own test then decides
	 * (D-910). From 1.8.0 its controls, each a switch of the kit's (D-1951): the tricks and view buttons offered, and
	 * whether it zooms and pans; `tricks` is false where every trick is off. From 1.9.0 the view and trick buttons with
	 * their words, which the template draws (COH-D-1, D-2351).
	 *
	 * @param State              $state   The build's state.
	 * @param array<string, int> $counted The parts the total counts, by slot.
	 * @return array{shown: bool, first: bool, tricks: bool, ar: bool, canvas: string, opens: string, veiled: bool, controls: array{tricks: list<string>, views: list<string>, zoom: bool, pan: bool}, buttons: array{views: list<array{value: string, text: string}>, tricks: list<array{value: string, text: string}>}}
	 */
	public static function three( State $state, array $counted ): array {
		$settings = $state->kit->settings;
		$controls = $settings->controls;
		// No tricks on a bare deck: a deck sold alone, or with nothing put on it yet (walkthrough D-4, D-2825).
		$tricks = BuildAssembly::needed( $state->kit, $counted ) ? $controls->tricks() : array();
		// The canvas draws the deck's graphic, the grip's sheet on its top and the wheels' images, so it takes each of
		// those parts' classes, as their pictures on the flat board do (F45, D-584). The other parts are drawn in a
		// colour, from no image a plugin could flag.
		$added = array();
		foreach ( array( SlotKey::DECK, SlotKey::GRIP, SlotKey::WHEELS ) as $slot ) {
			if ( isset( $counted[ $slot ] ) ) {
				$added = array_merge( $added, PartClasses::added( $state->id, $slot, $counted[ $slot ] ) );
			}
		}
		return array(
			'shown'    => $settings->view3d,
			'first'    => BoardView::Solid === $settings->board,
			'tricks'   => $settings->view3d && array() !== $tricks,
			// The kit offers the board in the room; whether the device can, its own test decides (1.6.0, D-910).
			'ar'       => $settings->view3d && $settings->ar,
			'canvas'   => PartClasses::joined( array( ThemeClasses::CLASS_THREE_CANVAS ), $added ),
			'opens'    => ViewOpens::Build->value === $settings->view3dOpens ? 'reset' : $settings->view3dOpens,
			// A canvas a plugin veils with its classes would be shown sharp at real size, so See it at real size hides
			// while it is (the options audit's N2, D-1045).
			'veiled'   => array() !== $added,
			// What the shopper may do with it, so the markup leaves out what is off (1.8.0, D-1951).
			'controls' => array(
				'tricks' => $tricks,
				'views'  => $controls->views(),
				'zoom'   => $controls->zoom,
				'pan'    => $controls->pan,
			),
			'buttons'  => ThreeButtons::of( $controls->views(), $tricks ),
		);
	}
}
