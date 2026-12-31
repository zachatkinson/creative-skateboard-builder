<?php
/**
 * Checks and saves the shop's settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Measure\TypedDigits;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\NameLength;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Port\RouteSettings;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a person sends from WooCommerce > Settings > Builder is checked here, line by line and field by field, and saved
 * only when nothing is wrong with any of it: a mapping half saved would index every part against settings nobody chose.
 * The screen, and anything else that edits the settings, calls this one service.
 *
 * @since 0.3.0
 */
final class SettingsEditor {

	/**
	 * The most lines a mapping holds. A shop maps a handful; the cap bounds what one request can store.
	 */
	public const int MAX_LINES = 50;

	public const string ATTRIBUTE_MISSING = 'mapping_attribute_missing';
	public const string SPEC_MISSING      = 'mapping_spec_missing';
	public const string ATTRIBUTE_LONG    = 'mapping_attribute_long';
	public const string SPEC_UNKNOWN      = 'mapping_spec_unknown';
	public const string UNIT_UNKNOWN      = 'mapping_unit_unknown';
	public const string UNIT_NOT_MEASURE  = 'mapping_unit_not_measure';
	public const string DUPLICATE         = 'mapping_duplicate';
	public const string TOO_MANY          = 'mapping_too_many';
	public const string ORDER_INVALID     = 'order_invalid';
	public const string DISCOUNT_INVALID  = 'discount_invalid';
	public const string COUPONS_INVALID   = 'coupons_invalid';
	public const string RATE_INVALID      = 'rate_invalid';
	public const string HEADER_INVALID    = 'header_invalid';
	public const string FEE_INVALID       = 'fee_invalid';
	public const string LEAD_TIME_LONG    = 'lead_time_long';
	public const string RETURNS_LONG      = 'returns_notice_long';
	public const string ORDER_UNKNOWN     = 'recommended_order_unknown';

	/**
	 * The settings for shoppers' graphics, from 1.9.0; none in a copy the previous release's container built.
	 *
	 * @var GraphicTerms|null
	 */
	private ?GraphicTerms $graphics = null;

	/**
	 * The settings for proving, approving and printing shoppers' graphics, from 1.10.0; none in a copy an earlier
	 * release's container built.
	 *
	 * @var PrintTerms|null
	 */
	private ?PrintTerms $printing = null;

	/**
	 * The shop's defaults for the kits' switches, from 1.10.0; none in a copy the previous release's container built.
	 *
	 * @var ShopDefaults|null
	 */
	private ?ShopDefaults $switches = null;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param ShopSettings $settings The shop's settings.
	 */
	public function __construct( private ShopSettings $settings ) {}

	/**
	 * A copy that checks and saves the settings for shoppers' graphics too, which the screen sends with the terms
	 * (1.9.0, D-2112). Called only from the container's additions (D-208).
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicTerms $graphics The settings for shoppers' graphics.
	 */
	public function withGraphics( GraphicTerms $graphics ): self {
		$copy           = clone $this;
		$copy->graphics = $graphics;
		return $copy;
	}

	/**
	 * A copy that checks and saves the settings for proving, approving and printing shoppers' graphics too, which the
	 * screen sends with the terms (1.10.0, D-2200). Called only from the container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param PrintTerms $printing The settings for printing shoppers' graphics.
	 */
	public function withPrinting( PrintTerms $printing ): self {
		$copy           = clone $this;
		$copy->printing = $printing;
		return $copy;
	}

	/**
	 * A copy that saves the shop's defaults for the kits' switches too, which the screen sends with the terms (1.10.0,
	 * D-2492). Called only from the container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param ShopDefaults $switches The shop's defaults for the kits' switches.
	 */
	public function withSwitches( ShopDefaults $switches ): self {
		$copy           = clone $this;
		$copy->switches = $switches;
		return $copy;
	}

	/**
	 * Check what was sent, and save it when nothing is wrong. A line left wholly blank is no line.
	 *
	 * @since 0.3.0
	 *
	 * @since 0.4.0 Takes the terms.
	 *
	 * @param array<mixed>      $lines     The mapping as typed: each line an `attribute`, a `spec` and a `unit`.
	 * @param array<mixed>      $order     The sources' names, first wins.
	 * @param array<mixed>|null $terms     The terms as typed: `discount`, `coupons`, `rate`, `header`, and a new kit's
	 *                                     `default_on`, `fee`, `lead_time` and `returns_notice`, and from 1.5.0
	 *                                     `recommended`, the Recommended order (D-661), kept as the shop has it
	 *                                     where it is empty, and from 1.9.0 the five settings for shoppers' graphics
	 *                                     by their keys, each kept where not sent (D-2112). Null leaves the terms as
	 *                                     they are.
	 * @param string            $separator The shop's decimal separator, which the discount and the fee may be typed
	 *                                     with.
	 */
	public function submit( array $lines, array $order, ?array $terms = null, string $separator = '.' ): SettingsDraft {
		$problems = array();
		$mapping  = self::mapping( $lines, $problems );
		if ( count( $mapping ) > self::MAX_LINES ) {
			$problems[] = array(
				'code' => self::TOO_MANY,
				'line' => 0,
			);
		}
		$sources = SourceOrder::of( $order );
		if ( null === $sources ) {
			$problems[] = array(
				'code' => self::ORDER_INVALID,
				'line' => 0,
			);
		}
		$built    = null === $terms ? null : $this->built( $terms, $separator, $problems );
		$route    = null === $terms ? null : $this->route( $terms );
		$graphics = null === $terms ? null : $this->graphics( $terms, $problems );
		$printing = null === $terms ? null : $this->printing( $terms, $problems );
		$switches = null === $terms ? null : $this->switches( $terms );
		$draft    = new SettingsDraft( $mapping, $sources, $problems, $built );
		if ( null !== $sources && $draft->saved() ) {
			$this->settings->save( $mapping, $sources, $built );
			foreach ( array( $route, $graphics, $printing, $switches ) as $save ) {
				if ( null !== $save ) {
					$save();
				}
			}
		}
		return $draft;
	}

	/**
	 * The mapping's lines that read, in their order; each that does not is a problem, by its line number. A line
	 * left empty is skipped.
	 *
	 * @param array<mixed>                                         $lines    The mapping as typed.
	 * @param list<array{code: string, line: int, field?: string}> $problems What is wrong, added to.
	 * @return list<AttributeMap>
	 */
	private static function mapping( array $lines, array &$problems ): array {
		$mapping = array();
		$seen    = array();
		$number  = 0;
		foreach ( $lines as $line ) {
			++$number;
			$row       = SentFields::map( $line );
			$attribute = SentFields::text( $row, 'attribute' );
			$spec      = SentFields::text( $row, 'spec' );
			$unit      = SentFields::text( $row, 'unit' );
			if ( '' === $attribute && '' === $spec ) {
				continue;
			}
			$problem = self::problem( $attribute, $spec, $unit );
			if ( null === $problem && isset( $seen[ $spec ][ $attribute ] ) ) {
				$problem = self::DUPLICATE;
			}
			$map = null === $problem ? AttributeMap::read( compact( 'attribute', 'spec', 'unit' ) ) : null;
			if ( null === $map ) {
				$problems[] = array(
					'code' => $problem ?? self::SPEC_UNKNOWN,
					'line' => $number,
				);
				continue;
			}
			$seen[ $spec ][ $attribute ] = $number;
			$mapping[]                   = $map;
		}
		return $mapping;
	}

	/**
	 * The terms as typed, read, or null where any is wrong; each that is wrong is a problem naming its field.
	 *
	 * @param array<mixed>                                         $terms     The terms as typed.
	 * @param string                                               $separator The decimal separator the shop types.
	 * @param list<array{code: string, line: int, field?: string}> $problems  What is wrong, added to.
	 */
	private function built( array $terms, string $separator, array &$problems ): ?BuildTerms {
		$stored = self::terms( $terms, $separator, $this->settings->terms()->recommendedOrder );
		$wrong  = self::wrong( $stored );
		foreach ( $wrong as $code => $field ) {
			$problems[] = compact( 'code', 'field' ) + array( 'line' => 0 );
		}
		return array() === $wrong ? BuildTerms::read( $stored ) : null;
	}

	/**
	 * What saves the route's two settings as sent, which the build terms no longer hold (D-4240), or null where the
	 * shop's settings cannot take them. They are checked with the terms, in `built()`, and saved only when nothing is
	 * wrong.
	 *
	 * @param array<mixed> $terms The terms as typed.
	 */
	private function route( array $terms ): ?Closure {
		$port = $this->settings;
		if ( ! $port instanceof RouteSettings ) {
			return null;
		}
		$route = self::routeTerms( $terms );
		return static function () use ( $port, $route ): void {
			$port->saveRoute( $route );
		};
	}

	/**
	 * What saves the graphics' five settings as sent, or null where one is out of its range, each such one a problem on
	 * its field.
	 * None where nothing stores them or none was sent, as from a form drawn before 1.9.0.
	 *
	 * @param array<mixed>                                         $terms    The terms as typed.
	 * @param list<array{code: string, line: int, field?: string}> $problems Each problem found, to add to.
	 */
	private function graphics( array $terms, array &$problems ): ?Closure {
		$port = $this->graphics;
		if ( null === $port ) {
			return null;
		}
		return self::saving( self::typed( $terms, array_keys( GraphicSettings::RANGES ) ), static fn( array $typed ): array => GraphicSettings::sent( $typed, $port->settings() ), $port->save( ... ), $problems );
	}

	/**
	 * What saves the printing's settings as sent, or null where one is wrong, each such one a problem on its field
	 * (1.10.0, D-2200). None where nothing stores them or none was sent, as from a form drawn before 1.10.0.
	 *
	 * @param array<mixed>                                         $terms    The terms as typed.
	 * @param list<array{code: string, line: int, field?: string}> $problems Each problem found, to add to.
	 */
	private function printing( array $terms, array &$problems ): ?Closure {
		$port = $this->printing;
		if ( null === $port ) {
			return null;
		}
		return self::saving( self::typed( $terms, PrintSettings::keys() ), static fn( array $typed ): array => PrintSettings::sent( $typed, $port->settings() ), $port->save( ... ), $problems );
	}

	/**
	 * The settings of these keys that were sent, as typed.
	 *
	 * @param array<mixed> $terms The terms as typed.
	 * @param list<string> $keys  The keys.
	 * @return array<string, string>
	 */
	private static function typed( array $terms, array $keys ): array {
		$typed = array();
		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, $terms ) ) {
				$typed[ $key ] = SentFields::text( $terms, $key );
			}
		}
		return $typed;
	}

	/**
	 * What saves settings as sent, or null where none was sent or one is wrong, each such one a problem on its field.
	 *
	 * @template T of object
	 *
	 * @param array<string, string>                                                                 $typed    The settings sent.
	 * @param Closure(array<string, string>): array{settings: T|null, wrong: array<string, string>} $sent     Reads them.
	 * @param Closure(T): void                                                                      $save     Saves them.
	 * @param list<array{code: string, line: int, field?: string}>                                  $problems Each problem found, to add to.
	 */
	private static function saving( array $typed, Closure $sent, Closure $save, array &$problems ): ?Closure {
		if ( array() === $typed ) {
			return null;
		}
		$read = $sent( $typed );
		foreach ( $read['wrong'] as $field => $code ) {
			$problems[] = compact( 'code', 'field' ) + array( 'line' => 0 );
		}
		$settings = $read['settings'];
		return null === $settings ? null : static function () use ( $save, $settings ): void {
			$save( $settings );
		};
	}

	/**
	 * The shop's defaults for the kits' switches as sent (1.10.0, D-2492): each switch's `1` on and `0` off, the board's
	 * view one of its views; anything else, or a switch not sent, keeps the shop's. None where nothing stores them or
	 * none was sent, as from a form drawn before 1.10.0.
	 *
	 * @param array<mixed> $terms The terms as typed.
	 * @return (callable(): void)|null What saves them, or none.
	 */
	private function switches( array $terms ): ?callable {
		$port = $this->switches;
		if ( null === $port ) {
			return null;
		}
		$switches = $port->switches();
		$sent     = false;
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$name = ShopSwitches::FIELD . $key;
			if ( ! array_key_exists( $name, $terms ) ) {
				continue;
			}
			$sent     = true;
			$value    = SentFields::text( $terms, $name );
			$switches = $switches->with( $key, ShopSwitches::BOARD === $key ? $value : self::flag( $value ) );
		}
		return $sent ? static function () use ( $port, $switches ): void {
			$port->save( $switches );
		} : null;
	}

	/**
	 * A switch's default as sent: `1` on, `0` off, anything else as it is, which `ShopSwitches::with()` passes over.
	 *
	 * @param string $value The value sent.
	 */
	private static function flag( string $value ): bool|string {
		return match ( $value ) {
			'1'     => true,
			'0'     => false,
			default => $value,
		};
	}

	/**
	 * The terms as the settings write them, from what was typed. A discount or a fee left empty is none, and a rate
	 * that is no whole number is no rate.
	 *
	 * @param array<mixed> $sent      The fields.
	 * @param string       $separator The shop's decimal separator.
	 * @param string       $order     The Recommended order the shop has, kept where none is sent (D-661).
	 * @return array{build_discount: string, fixed_coupons: string, rate_limit: int|null, trusted_proxy_header: string, kit_defaults: array{assembly: array<string, mixed>}, recommended_order: string}
	 */
	private static function terms( array $sent, string $separator, string $order ): array {
		$ordered = SentFields::text( $sent, SettingsFields::RECOMMENDED );
		return array(
			BuildTerms::DISCOUNT     => AssemblyFields::decimal( SentFields::text( $sent, SettingsFields::DISCOUNT ), $separator ),
			BuildTerms::COUPONS      => SentFields::text( $sent, SettingsFields::COUPONS ),
			BuildTerms::KIT_DEFAULTS => array( 'assembly' => AssemblyFields::document( $sent, $separator ) ),
			BuildTerms::ORDER        => '' === $ordered ? $order : $ordered,
		) + self::routeTerms( $sent );
	}

	/**
	 * The route's two settings as the settings write them, from what was typed: a rate that is no whole number is no
	 * rate.
	 *
	 * @param array<mixed> $sent The fields.
	 * @return array{rate_limit: int|null, trusted_proxy_header: string}
	 */
	private static function routeTerms( array $sent ): array {
		$rate = SentFields::text( $sent, SettingsFields::RATE );
		return array(
			RouteTerms::RATE  => TypedDigits::are( $rate, strlen( (string) RouteTerms::RATE_MAX ) ) ? (int) $rate : null,
			RouteTerms::PROXY => SentFields::text( $sent, SettingsFields::HEADER ),
		);
	}

	/**
	 * What is wrong with the terms: for each field the domain does not take, its code and the field it is on (the
	 * cohesion review's C-40).
	 *
	 * @param array{build_discount: string, fixed_coupons: string, rate_limit: int|null, trusted_proxy_header: string, kit_defaults: array{assembly: array<string, mixed>}, recommended_order: string} $stored The terms as the settings would write them.
	 * @return array<string, string> Each code, and the field it is on.
	 */
	private static function wrong( array $stored ): array {
		$wrong = array();
		if ( null === BuildTerms::discountFrom( $stored[ BuildTerms::DISCOUNT ] ) ) {
			$wrong[ self::DISCOUNT_INVALID ] = SettingsFields::DISCOUNT;
		}
		if ( null === BuildTerms::couponsFrom( $stored[ BuildTerms::COUPONS ] ) ) {
			$wrong[ self::COUPONS_INVALID ] = SettingsFields::COUPONS;
		}
		if ( null === RouteTerms::rateFrom( $stored[ RouteTerms::RATE ] ) ) {
			$wrong[ self::RATE_INVALID ] = SettingsFields::RATE;
		}
		if ( null === BuildTerms::orderFrom( $stored[ BuildTerms::ORDER ] ) ) {
			$wrong[ self::ORDER_UNKNOWN ] = SettingsFields::RECOMMENDED;
		}
		if ( null === RouteTerms::headerFrom( $stored[ RouteTerms::PROXY ] ) ) {
			$wrong[ self::HEADER_INVALID ] = SettingsFields::HEADER;
		}
		try {
			Assembly::fromDocument( $stored[ BuildTerms::KIT_DEFAULTS ]['assembly'] );
		} catch ( InvalidDocument $refused ) {
			$wrong += match ( $refused->path ) {
				'lead_time'      => array( self::LEAD_TIME_LONG => 'lead_time' ),
				'returns_notice' => array( self::RETURNS_LONG => 'returns_notice' ),
				default          => array( self::FEE_INVALID => 'fee' ),
			};
		}
		return $wrong;
	}

	/**
	 * What is wrong with a line that is not blank, or null.
	 *
	 * @param string $attribute The attribute's name.
	 * @param string $spec      The spec's key.
	 * @param string $unit      The unit, '' for the spec's own.
	 */
	private static function problem( string $attribute, string $spec, string $unit ): ?string {
		if ( '' === $attribute ) {
			return self::ATTRIBUTE_MISSING;
		}
		if ( '' === $spec ) {
			return self::SPEC_MISSING;
		}
		if ( NameLength::over( $attribute ) ) {
			return self::ATTRIBUTE_LONG;
		}
		$key = SpecKey::tryFrom( $spec );
		if ( null === $key ) {
			return self::SPEC_UNKNOWN;
		}
		if ( '' === $unit ) {
			return null;
		}
		if ( null === Unit::tryFrom( $unit ) ) {
			return self::UNIT_UNKNOWN;
		}
		return null === $key->unit() ? self::UNIT_NOT_MEASURE : null;
	}
}
