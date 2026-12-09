<?php
/**
 * The shop's seven settings for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The limits and the retention as the shop sets them at WooCommerce > Settings > Builder (spec: Your own graphic; D-2079,
 * D-2112): each a whole number in its range, stored under its key in `cbuild_settings`. `UploadLimits` and
 * `GraphicRetention` read the same keys; this reads and checks them as the settings screen shows and sends them.
 *
 * @since 1.9.0
 */
final readonly class GraphicSettings {

	/**
	 * Each setting's key, with its least, its most and its default.
	 *
	 * @since 1.9.0
	 *
	 * @var array<string, array{0: int, 1: int, 2: int}>
	 */
	public const array RANGES = array(
		UploadLimits::BYTES_KEY         => array( UploadLimits::MEGABYTES_MIN, UploadLimits::MEGABYTES_MAX, UploadLimits::MEGABYTES_DEFAULT ),
		UploadLimits::PIXELS_KEY        => array( UploadLimits::MEGAPIXELS_MIN, UploadLimits::MEGAPIXELS_MAX, UploadLimits::MEGAPIXELS_DEFAULT ),
		UploadLimits::COUNT_KEY         => array( UploadLimits::COUNT_MIN, UploadLimits::COUNT_MAX, UploadLimits::COUNT_DEFAULT ),
		UploadLimits::HOURLY_KEY        => array( UploadLimits::HOURLY_MIN, UploadLimits::HOURLY_MAX, UploadLimits::HOURLY_DEFAULT ),
		UploadLimits::SITE_KEY          => array( UploadLimits::SITE_MIN, UploadLimits::SITE_MAX, UploadLimits::SITE_DEFAULT ),
		GraphicRetention::UNORDERED_KEY => array( GraphicRetention::DAYS_MIN, GraphicRetention::UNORDERED_MAX, GraphicRetention::UNORDERED_DEFAULT ),
		GraphicRetention::ORDERED_KEY   => array( GraphicRetention::DAYS_MIN, GraphicRetention::ORDERED_MAX, GraphicRetention::ORDERED_DEFAULT ),
		SpaceMargin::KEY                => array( SpaceMargin::LEAST, SpaceMargin::MOST, SpaceMargin::DEFAULT ),
	);

	/**
	 * The code of a setting sent out of its range, after its key, as `graphic_megabytes_invalid`.
	 *
	 * @since 1.9.0
	 */
	public const string INVALID = '_invalid';

	/**
	 * Constructor.
	 *
	 * @param array<string, int> $values Each setting, by key, in `RANGES`' order.
	 */
	private function __construct( public array $values ) {}

	/**
	 * From the stored settings: each one stored in its range, the rest their defaults.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		$stored = is_array( $stored ) ? $stored : array();
		$values = array();
		foreach ( self::RANGES as $key => [ $least, $most, $default ] ) {
			$values[ $key ] = UploadLimits::whole( $stored[ $key ] ?? null, $least, $most ) ?? $default;
		}
		return new self( $values );
	}

	/**
	 * From what the screen sent, each typed as digits alone: the settings, or the code of each one out of its range by
	 * its key. One not sent keeps the stored one.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, string> $sent   What was typed, by key.
	 * @param self                  $stored The settings as they are.
	 * @return array{settings: self|null, wrong: array<string, string>}
	 */
	public static function sent( array $sent, self $stored ): array {
		$values = array();
		$wrong  = array();
		foreach ( self::RANGES as $key => [ $least, $most ] ) {
			$typed = $sent[ $key ] ?? null;
			$value = null === $typed ? $stored->values[ $key ] : self::number( $typed, $least, $most );
			if ( null === $value ) {
				$wrong[ $key ] = $key . self::INVALID;
				continue;
			}
			$values[ $key ] = $value;
		}
		return array(
			'settings' => array() === $wrong ? new self( $values ) : null,
			'wrong'    => $wrong,
		);
	}

	/**
	 * A setting's range from its code, or null for a code that is none of these.
	 *
	 * @since 1.9.0
	 *
	 * @param string $code A problem's code.
	 * @return array{0: int, 1: int}|null
	 */
	public static function rangeOf( string $code ): ?array {
		foreach ( self::RANGES as $key => [ $least, $most ] ) {
			if ( $key . self::INVALID === $code ) {
				return array( $least, $most );
			}
		}
		return null;
	}

	/**
	 * Typed digits as a whole number in its range, or null.
	 *
	 * @param string $typed What was typed.
	 * @param int    $least The least it may be.
	 * @param int    $most  The most it may be.
	 */
	private static function number( string $typed, int $least, int $most ): ?int {
		// `\preg_match()` is named in full, as in `LeadDays`: PHP 8.4 and later look a frameless function's unqualified
		// name up in the namespace first, a branch no input takes.
		if ( 1 !== \preg_match( '/\A\d{1,5}\z/', $typed ) ) {
			return null;
		}
		return UploadLimits::whole( (int) $typed, $least, $most );
	}
}
