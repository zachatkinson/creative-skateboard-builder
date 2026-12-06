<?php
/**
 * Which of the 3D view's controls a kit offers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * Which of the 3D view's controls a kit offers (1.8.0, m18-notes, D-1951): each trick on its own under the Trick
 * buttons switch, zoom, pan, and each view button. Every one is on unless the kit's settings turn it off, so a kit saved
 * before 1.8.0 shows every control it showed. Turning and Reset view are no switches: without turning the view is a
 * still picture, and Reset view is the way back.
 *
 * One list for the template, the state answer and the Build tab: each control's button value with its settings key.
 *
 * @since 1.8.0
 */
final readonly class ViewControls {

	/**
	 * Each trick by its button's value, in the order the buttons show, with its key in `_cbuild_settings`.
	 *
	 * @since 1.8.0
	 */
	public const array TRICKS = array(
		'ollie'        => 'trick_ollie',
		'kickflip'     => 'trick_kickflip',
		'heelflip'     => 'trick_heelflip',
		'pop-shove-it' => 'trick_shove_it',
		'360-flip'     => 'trick_360_flip',
	);

	/**
	 * Each view button but Reset view by its value, in the order the buttons show, with its key in `_cbuild_settings`.
	 *
	 * @since 1.8.0
	 */
	public const array VIEWS = array(
		'top'     => 'view_top',
		'under'   => 'view_under',
		'side'    => 'view_side',
		'graphic' => 'view_graphic',
	);

	/**
	 * Zoom's key: the wheel, a pinch and the zoom buttons.
	 *
	 * @since 1.8.0
	 */
	public const string ZOOM = 'view_zoom';

	/**
	 * Pan's key: dragging the board to move it.
	 *
	 * @since 1.8.0
	 */
	public const string PAN = 'view_pan';

	/**
	 * Constructor.
	 *
	 * @param list<string>          $tricks The tricks offered, by value, in order.
	 * @param bool                  $zoom   Whether the view zooms.
	 * @param bool                  $pan    Whether the view pans.
	 * @param array<string, string> $views The view buttons offered: each value with its key, in order.
	 */
	private function __construct( private array $tricks, public bool $zoom, public bool $pan, private array $views ) {}

	/**
	 * From the kit's settings document: each control on unless its key says false, and no trick where the Trick buttons
	 * switch, the master, is off.
	 *
	 * @since 1.8.0
	 *
	 * @param Fields $root   The settings document.
	 * @param bool   $tricks The Trick buttons switch (`tricks`).
	 *
	 * @throws InvalidDocument When a control's key is there and not a boolean.
	 */
	public static function fromFields( Fields $root, bool $tricks ): self {
		// With the Trick buttons switch off, no trick's key is read and none is offered.
		return self::of( static fn( string $key ): bool => ( $tricks || ! in_array( $key, self::TRICKS, true ) ) && ( ! $root->has( $key ) || $root->flag( $key ) ) );
	}

	/**
	 * From whether each control's key is on, as the Build tab reads a document a shop is still editing, so the tab
	 * offers and selects what the builder will (D-2011).
	 *
	 * @since 1.8.0
	 *
	 * @param callable(string): bool $on Whether a control's key is on, a trick's with the Trick buttons switch.
	 */
	public static function of( callable $on ): self {
		return new self(
			self::offered( self::TRICKS, $on ),
			$on( self::ZOOM ),
			$on( self::PAN ),
			array_filter( self::VIEWS, $on ),
		);
	}

	/**
	 * The tricks offered, by value, in the order the buttons show; none where the Trick buttons switch is off.
	 *
	 * @since 1.8.0
	 *
	 * @return list<string>
	 */
	public function tricks(): array {
		return $this->tricks;
	}

	/**
	 * The view buttons offered but Reset view, which always is, by value, in the order the buttons show.
	 *
	 * @since 1.8.0
	 *
	 * @return list<string>
	 */
	public function views(): array {
		return array_keys( $this->views );
	}

	/**
	 * Where the 3D view opens, given where the kit says: there, or the build where that view's button is off, since
	 * the view never opens on a place the shopper can't go back to (m18-notes).
	 *
	 * @since 1.8.0
	 *
	 * @param ViewOpens $opens Where the kit says the view opens.
	 */
	public function opens( ViewOpens $opens ): ViewOpens {
		// The build has no button of its own, so it is never among the views: it stays the build.
		return isset( $this->views[ $opens->value ] ) ? $opens : ViewOpens::Build;
	}

	/**
	 * The values of a list's controls that are on, in its order.
	 *
	 * @param array<string, string>  $controls Each control's value with its key.
	 * @param callable(string): bool $on       Whether a key is on.
	 * @return list<string>
	 */
	private static function offered( array $controls, callable $on ): array {
		return array_keys( array_filter( $controls, $on ) );
	}
}
