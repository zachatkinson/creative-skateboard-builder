<?php
/**
 * The shop-wide terms a build is sold on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function intdiv;
use function is_array;
use function is_string;
use function preg_match;
use function rtrim;
use function str_pad;
use function substr;

/**
 * What a shop sets once for every kit (spec: Admin, Settings): the build discount, where a fixed-product coupon
 * lands, the assembly settings a new kit starts from and, from 1.5.0, the steps' Recommended order. Each reads from
 * what the settings hold, and whatever they hold, the answer is a valid setting: one that is missing or malformed is
 * its default. The state route's rate limit and proxy header are `Service\RouteTerms`' alone (S1-17, D-1633).
 *
 * @since 0.4.0
 * @since 1.5.0 The Recommended order.
 * @since 1.15.0 Holds none of the state route's settings: `RATE`, `PROXY`, `RATE_DEFAULT`, `RATE_MIN`, `RATE_MAX`,
 *               `rateFrom()`, `headerFrom()`, `$rateLimit` and `$proxyHeader` are removed (D-4120, D-4240).
 */
final readonly class BuildTerms {

	/**
	 * The settings' keys.
	 *
	 * @since 0.4.0
	 */
	public const string DISCOUNT     = 'build_discount';
	public const string COUPONS      = 'fixed_coupons';
	public const string KIT_DEFAULTS = 'kit_defaults';
	public const string ORDER        = 'recommended_order';

	/**
	 * Where a fixed-product coupon lands: on the kit's line alone, or on every part as well.
	 *
	 * @since 0.4.0
	 */
	public const string ON_KIT   = 'kit';
	public const string ON_PARTS = 'parts';

	/**
	 * A percentage below 100 with up to two decimals.
	 */
	private const string PERCENT = '/\A(?<whole>\d{1,2})(?:\.(?<places>\d{1,2}))?\z/D';

	/**
	 * Constructor.
	 *
	 * @param int                  $discount         The build discount in basis points: 500 is 5 %. 0 is none.
	 * @param string               $fixedCoupons     `ON_KIT` or `ON_PARTS`.
	 * @param array<string, mixed> $assembly         The assembly document a new kit starts from.
	 * @param string               $recommendedOrder A `RecommendedOrder` case's value (1.5.0, D-661).
	 */
	private function __construct( public int $discount, public string $fixedCoupons, public array $assembly, public string $recommendedOrder ) {}

	/**
	 * From the settings. Anything that is not a setting reads as its default.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		$stored   = is_array( $stored ) ? $stored : array();
		$defaults = is_array( $stored[ self::KIT_DEFAULTS ] ?? null ) ? $stored[ self::KIT_DEFAULTS ] : array();
		return new self(
			self::discountFrom( $stored[ self::DISCOUNT ] ?? null ) ?? 0,
			self::couponsFrom( $stored[ self::COUPONS ] ?? null ) ?? self::ON_KIT,
			self::assemblyFrom( $defaults['assembly'] ?? null ) ?? self::noAssembly(),
			self::orderFrom( $stored[ self::ORDER ] ?? null ) ?? RecommendedOrder::BestSelling->value
		);
	}

	/**
	 * As the settings hold them.
	 *
	 * @since 0.4.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array(
			self::DISCOUNT     => self::decimal( $this->discount, 100 ),
			self::COUPONS      => $this->fixedCoupons,
			self::KIT_DEFAULTS => array( 'assembly' => $this->assembly ),
			self::ORDER        => $this->recommendedOrder,
		);
	}

	/**
	 * The Recommended order, or null when it is neither (1.5.0, D-661).
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $value The setting.
	 */
	public static function orderFrom( mixed $value ): ?string {
		return is_string( $value ) ? RecommendedOrder::tryFrom( $value )?->value : null;
	}

	/**
	 * A discount in basis points from a percentage written with a point, `7.5`; null when it is not one below 100.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $value The setting.
	 */
	public static function discountFrom( mixed $value ): ?int {
		if ( ! is_string( $value ) || 1 !== preg_match( self::PERCENT, $value, $found ) ) {
			return null;
		}
		return (int) ( $found['whole'] . str_pad( $found['places'] ?? '', 2, '0' ) );
	}

	/**
	 * Where a fixed-product coupon lands, or null when it is neither place.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $value The setting.
	 */
	public static function couponsFrom( mixed $value ): ?string {
		return self::ON_KIT === $value || self::ON_PARTS === $value ? $value : null;
	}

	/**
	 * The assembly document a new kit starts from, with the fields an assembly document has and no others; null
	 * when the domain does not read it.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $value The setting.
	 * @return array<string, mixed>|null
	 */
	private static function assemblyFrom( mixed $value ): ?array {
		try {
			$assembly = Assembly::fromDocument( $value );
		} catch ( InvalidDocument ) {
			return null;
		}
		return array(
			'schema_version' => Fields::VERSION,
			'default_on'     => $assembly->defaultOn,
			'fee'            => self::decimal( $assembly->fee( Assembly::MAX_DECIMALS ), 10000 ),
			'lead_time'      => $assembly->leadTime,
			'returns_notice' => $assembly->returnsNotice,
		);
	}

	/**
	 * No assembly by default, and no fee.
	 *
	 * @return array<string, mixed>
	 */
	private static function noAssembly(): array {
		return array(
			'schema_version' => Fields::VERSION,
			'default_on'     => false,
			'fee'            => '0',
			'lead_time'      => '',
			'returns_notice' => '',
		);
	}

	/**
	 * A whole number of hundredths or ten-thousandths as a decimal with a point and no zeros it does not need: 750
	 * hundredths is `7.5`.
	 *
	 * @param int $amount The number.
	 * @param int $unit   How many of them make one: 100 or 10000.
	 */
	private static function decimal( int $amount, int $unit ): string {
		$places = rtrim( substr( (string) ( $unit + $amount % $unit ), 1 ), '0' );
		return intdiv( $amount, $unit ) . ( '' === $places ? '' : '.' . $places );
	}
}
