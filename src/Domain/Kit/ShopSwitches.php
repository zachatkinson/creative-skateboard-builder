<?php
/**
 * The shop's defaults for the kits' switches, and which of a kit's switches follow them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;

/**
 * Each kit switch reads the kit's own value, or, where the kit's Build tab says Shop default, the shop's default for it,
 * and where the shop has set none, the plugin's (1.10.0, D-2492). The cascade is decided here, once, so `KitSettings`,
 * a 1.9.0 class, gains no member (D-1351): the kit's `_cbuild_settings` names the switches that follow the shop, under
 * `shop_switches`, and keeps each switch's value as it last read, so a rollback to 1.9.0, which passes the list over,
 * reads the kit as it was. 1.10.0 reads the list first, and puts the shop's values in for those switches.
 *
 * The shop's defaults are kept in `cbuild_settings` under `switch_defaults`, each a boolean but the board's view, one of
 * `BoardView`'s values. One that is missing, or not of its switch's kind, is the plugin's: every switch on and the
 * board's view both, "Your own graphic" among them (D-2495).
 *
 * @since 1.10.0
 */
final readonly class ShopSwitches {

	/**
	 * The kit settings document's list of the switches that follow the shop.
	 *
	 * @since 1.10.0
	 */
	public const string FOLLOWS = 'shop_switches';

	/**
	 * The shop's defaults' key in `cbuild_settings`.
	 *
	 * @since 1.10.0
	 */
	public const string SETTING = 'switch_defaults';

	/**
	 * What a shop default's field among the settings is named with, before its switch's key: `switch_guide`. The one
	 * home of the prefix, which the fields' description and the service that reads them both ask (the cohesion
	 * review's P-5, D-3025).
	 *
	 * @since 1.10.0
	 */
	public const string FIELD = 'switch_';

	/**
	 * What the Build tab sends for a switch that follows the shop.
	 *
	 * @since 1.10.0
	 */
	public const string SHOP = 'shop';

	/**
	 * The board's view, the one switch with three values.
	 *
	 * @since 1.10.0
	 */
	public const string BOARD = 'board_view';

	/**
	 * The close up, the 3D view's Close up button (1.8.0, D-1951), the one view button among the switches the shop
	 * sets (M20's plan, item 2).
	 *
	 * @since 1.10.0
	 */
	public const string CLOSE_UP = ViewControls::VIEWS['graphic'];

	/**
	 * The switches the shop sets a default for, in the settings card's order.
	 *
	 * @since 1.10.0
	 */
	public const array SWITCHES = array(
		SettingsKeys::START_BUTTON,
		SettingsKeys::SWAPS,
		SettingsKeys::GUIDE,
		SettingsKeys::PICKS,
		SettingsKeys::RATINGS,
		self::BOARD,
		SettingsKeys::TRICKS,
		self::CLOSE_UP,
		SettingsKeys::AR,
		SettingsKeys::SAVE_BUILD,
		SettingsKeys::BUILD_LINK,
		GraphicSwitch::KEY,
	);

	/**
	 * Constructor.
	 *
	 * @param array<string, bool|string> $values Each switch's default, by its key.
	 */
	private function __construct( private array $values ) {}

	/**
	 * The shop's defaults from its settings, each the plugin's where it is missing or not of its switch's kind: from
	 * none, the plugin's own, every switch on and the board's view both.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $settings The `cbuild_settings` option as stored.
	 */
	public static function read( mixed $settings ): self {
		$stored = is_array( $settings ) && is_array( $settings[ self::SETTING ] ?? null ) ? $settings[ self::SETTING ] : array();
		$values = array();
		foreach ( self::SWITCHES as $key ) {
			$value          = $stored[ $key ] ?? null;
			$values[ $key ] = self::BOARD === $key
				? ( BoardView::tryFrom( is_string( $value ) ? $value : '' ) ?? BoardView::Both )->value
				: false !== $value;
		}
		return new self( $values );
	}

	/**
	 * The shop's default for a switch: a boolean, or the board's view's value.
	 *
	 * @since 1.10.0
	 *
	 * @param string $key The switch, one of `SWITCHES`.
	 */
	public function value( string $key ): bool|string {
		return $this->values[ $key ] ?? false;
	}

	/**
	 * Every default, by its switch, as stored under `switch_defaults`.
	 *
	 * @since 1.10.0
	 *
	 * @return array<string, bool|string>
	 */
	public function toArray(): array {
		return $this->values;
	}

	/**
	 * The defaults with one switch's changed; a value not of its switch's kind is left out, keeping the one there.
	 *
	 * @since 1.10.0
	 *
	 * @param string      $key   The switch, one of `SWITCHES`.
	 * @param bool|string $value Its default.
	 */
	public function with( string $key, bool|string $value ): self {
		if ( ! isset( $this->values[ $key ] ) || ( self::BOARD === $key ) !== is_string( $value ) || ( is_string( $value ) && null === BoardView::tryFrom( $value ) ) ) {
			return $this;
		}
		$values         = $this->values;
		$values[ $key ] = $value;
		return new self( $values );
	}

	/**
	 * The switches a kit's settings document says follow the shop, in `SWITCHES`' order; none where it names none, as
	 * every kit saved before 1.10.0.
	 *
	 * @since 1.10.0
	 *
	 * @param array<mixed> $document The kit's settings document.
	 * @return list<string>
	 */
	public static function follows( array $document ): array {
		$named = $document[ self::FOLLOWS ] ?? null;
		return is_array( $named ) ? array_values( array_intersect( self::SWITCHES, array_filter( $named, is_string( ... ) ) ) ) : array();
	}

	/**
	 * The kit's settings document with the shop's value for each switch that follows it, and the 3D view's switch
	 * beside the board's view, as a save writes them (D-690). The kit's own values are left as they are.
	 *
	 * @since 1.10.0
	 *
	 * @template K of array-key
	 *
	 * @param array<K, mixed> $document The kit's settings document.
	 * @return array<K|string, mixed>
	 */
	public function applied( array $document ): array {
		foreach ( self::follows( $document ) as $key ) {
			$document = self::set( $document, $key, $this->values[ $key ] );
		}
		return $document;
	}

	/**
	 * A switch's value in the kit's settings document, with the 3D view's switch beside the board's view.
	 *
	 * @since 1.10.0
	 *
	 * @template K of array-key
	 *
	 * @param array<K, mixed> $document The kit's settings document.
	 * @param string          $key      The switch.
	 * @param bool|string     $value    Its value.
	 * @return array<K|string, mixed>
	 */
	public static function set( array $document, string $key, bool|string $value ): array {
		$document[ $key ] = $value;
		if ( self::BOARD === $key ) {
			$document[ SettingsKeys::VIEW_3D ] = BoardView::Flat->value !== $value;
		}
		return $document;
	}

	/**
	 * A new kit's settings: every switch following the shop, at the shop's values (D-2492, D-2495).
	 *
	 * @since 1.10.0
	 *
	 * @return array<string, mixed>
	 */
	public function fresh(): array {
		return $this->applied(
			array(
				'schema_version' => Fields::VERSION,
				self::FOLLOWS    => self::SWITCHES,
			)
		);
	}

	/**
	 * A kit's settings with each switch's value as it reads now written as the kit's own, and none following the shop:
	 * what the update to 1.10.0 does to a kit saved before it, so no shop's builder changes (D-2492). "Your own graphic"
	 * is off where the kit left it out (D-2495), the board's view as `KitSettings` reads it, and the rest on where it
	 * is left out. The document is read as 1.9.0 reads it, so one it refuses is refused here too. From 1.14.0
	 * `OwnDifferences` reads it too, for the switches a kit holds apart from the shop's defaults.
	 *
	 * @since 1.10.0
	 *
	 * @param array<mixed> $document The kit's settings document, or none.
	 * @return array<mixed>
	 *
	 * @throws InvalidDocument When it breaks the document's shape.
	 */
	public static function owned( ?array $document ): array {
		$read   = KitSettings::fromDocument( $document );
		$kept   = $document ?? array( 'schema_version' => Fields::VERSION );
		$values = array(
			SettingsKeys::START_BUTTON => $read->startButton,
			SettingsKeys::SWAPS        => $read->swaps,
			SettingsKeys::GUIDE        => $read->guided,
			SettingsKeys::PICKS        => $read->cardPicks,
			SettingsKeys::RATINGS      => $read->cardRatings,
			self::BOARD                => $read->board->value,
			SettingsKeys::TRICKS       => $read->tricks,
			// On unless it says false, as `ViewControls` reads a view button; the document is read, so it is a boolean.
			self::CLOSE_UP             => false !== ( $kept[ self::CLOSE_UP ] ?? true ),
			SettingsKeys::AR           => $read->ar,
			SettingsKeys::SAVE_BUILD   => $read->saves,
			SettingsKeys::BUILD_LINK   => $read->shares,
			GraphicSwitch::KEY         => GraphicSwitch::on( $kept ),
		);
		$owned  = $kept;
		foreach ( $values as $key => $value ) {
			$owned = self::set( $owned, $key, $value );
		}
		$owned[ self::FOLLOWS ] = array();
		return $owned;
	}
}
