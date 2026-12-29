<?php
/**
 * GraphicSettings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SettingRanges;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The shop's eight settings for shoppers' graphics, each a whole number in its range (spec: Your own graphic; D-2112).
 */
final class GraphicSettingsTest extends TestCase {

	private const DEFAULTS = array(
		'graphic_megabytes'      => 25,
		'graphic_megapixels'     => 50,
		'graphic_count'          => 5,
		'graphic_hourly'         => 30,
		'graphic_site_count'     => 200,
		'graphic_unordered_days' => 7,
		'graphic_ordered_days'   => 90,
		'graphic_space_margin'   => 500,
	);

	public function test_the_ranges_are_the_limits_and_the_retentions(): void {
		self::assertSame(
			array(
				'graphic_megabytes'      => array( 1, 50, 25 ),
				'graphic_megapixels'     => array( 1, 100, 50 ),
				'graphic_count'          => array( 1, 20, 5 ),
				'graphic_hourly'         => array( 1, 500, 30 ),
				'graphic_site_count'     => array( 10, 10000, 200 ),
				'graphic_unordered_days' => array( 1, 365, 7 ),
				'graphic_ordered_days'   => array( 1, 3650, 90 ),
				'graphic_space_margin'   => array( 20, 50000, 500 ),
			),
			GraphicSettings::RANGES
		);
	}

	public function test_nothing_stored_reads_as_the_defaults_and_each_stored_one_in_range_is_kept(): void {
		self::assertSame( self::DEFAULTS, GraphicSettings::read( null )->values );
		self::assertSame( self::DEFAULTS, GraphicSettings::read( array() )->values );
		$stored = array(
			'graphic_megabytes'      => 50,
			'graphic_megapixels'     => 1,
			'graphic_count'          => 21,
			'graphic_hourly'         => 500,
			'graphic_site_count'     => 9,
			'graphic_unordered_days' => '8',
			'graphic_ordered_days'   => 3650,
			'graphic_space_margin'   => 2000,
			'rate_limit'             => 120,
		);
		self::assertSame(
			array(
				'graphic_megabytes'      => 50,
				'graphic_megapixels'     => 1,
				'graphic_count'          => 5,
				'graphic_hourly'         => 500,
				'graphic_site_count'     => 200,
				'graphic_unordered_days' => 7,
				'graphic_ordered_days'   => 3650,
				'graphic_space_margin'   => 2000,
			),
			GraphicSettings::read( $stored )->values,
			'one out of range, or not a whole number, reads as its default'
		);
	}

	public function test_what_is_sent_in_range_is_taken_and_what_is_not_sent_keeps_the_stored(): void {
		$stored = GraphicSettings::read( array( 'graphic_count' => 3 ) );
		$sent   = GraphicSettings::sent(
			array(
				'graphic_megabytes'      => '1',
				'graphic_megapixels'     => '100',
				'graphic_hourly'         => '1',
				'graphic_site_count'     => '10000',
				'graphic_unordered_days' => '365',
				'graphic_ordered_days'   => '00012',
				'graphic_space_margin'   => '50000',
			),
			$stored
		);
		self::assertSame( array(), $sent['wrong'] );
		self::assertSame(
			array(
				'graphic_megabytes'      => 1,
				'graphic_megapixels'     => 100,
				'graphic_count'          => 3,
				'graphic_hourly'         => 1,
				'graphic_site_count'     => 10000,
				'graphic_unordered_days' => 365,
				'graphic_ordered_days'   => 12,
				'graphic_space_margin'   => 50000,
			),
			$sent['settings']?->values
		);
	}

	/**
	 * Values a setting refuses.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function refused(): array {
		return array(
			'below the least'      => array( 'graphic_megabytes', '0' ),
			'above the most'       => array( 'graphic_megabytes', '51' ),
			'above the days'       => array( 'graphic_ordered_days', '3651' ),
			'a decimal'            => array( 'graphic_count', '2.5' ),
			'a sign'               => array( 'graphic_count', '-1' ),
			'empty'                => array( 'graphic_megapixels', '' ),
			'words'                => array( 'graphic_unordered_days', 'seven' ),
			'six digits'           => array( 'graphic_ordered_days', '000001' ),
			'a line after it'      => array( 'graphic_count', "3\n" ),
			'a space before it'    => array( 'graphic_count', ' 3' ),
			'no hourly uploads'    => array( 'graphic_hourly', '0' ),
			'past the hourly most' => array( 'graphic_hourly', '501' ),
			'below the site least' => array( 'graphic_site_count', '9' ),
			'past the site most'   => array( 'graphic_site_count', '10001' ),
		);
	}

	/**
	 * Each refused value is named by its code, and nothing is taken.
	 *
	 * @param string $key   The setting.
	 * @param string $typed What was typed.
	 */
	#[DataProvider( 'refused' )]
	public function test_a_value_out_of_its_range_is_refused_by_its_code( string $key, string $typed ): void {
		$sent = GraphicSettings::sent( array( $key => $typed, 'graphic_unordered_days' === $key ? 'graphic_count' : 'graphic_unordered_days' => '3' ), GraphicSettings::read( array() ) );
		self::assertNull( $sent['settings'], 'nothing is taken, the rest in range too' );
		self::assertSame( array( $key => $key . '_invalid' ), $sent['wrong'] );
	}

	public function test_each_code_gives_its_range_back(): void {
		self::assertSame( array( 1, 50 ), GraphicSettings::rangeOf( 'graphic_megabytes_invalid' ) );
		self::assertSame( array( 1, 3650 ), GraphicSettings::rangeOf( 'graphic_ordered_days_invalid' ) );
		self::assertSame( array( 1, 500 ), GraphicSettings::rangeOf( 'graphic_hourly_invalid' ) );
		self::assertSame( array( 10, 10000 ), GraphicSettings::rangeOf( 'graphic_site_count_invalid' ) );
		self::assertNull( GraphicSettings::rangeOf( 'graphic_megabytes' ) );
		self::assertNull( GraphicSettings::rangeOf( 'rate_invalid' ) );
		self::assertSame( UploadLimits::COUNT_KEY . SettingRanges::INVALID, 'graphic_count_invalid' );
		self::assertSame( GraphicRetention::UNORDERED_KEY, 'graphic_unordered_days' );
	}

	// COH-11 of the 1.9.0 release audit (D-2294): the limits and the retention read each setting as the settings screen
	// does, by the one table of ranges and defaults, so a key or a pairing can't drift between them.
	public function test_the_limits_and_the_retention_read_every_setting_as_the_screen_does(): void {
		foreach ( GraphicSettings::RANGES as $key => [ $least, $most ] ) {
			foreach ( array( $least - 1, $least, intdiv( $least + $most, 2 ), $most, $most + 1, (string) $most, null ) as $value ) {
				$stored = array( $key => $value );
				$shown  = GraphicSettings::read( $stored )->values;
				$limits = UploadLimits::read( $stored );
				$kept   = GraphicRetention::read( $stored );
				$read   = array(
					UploadLimits::BYTES_KEY         => intdiv( $limits->bytes, UploadLimits::MEGABYTE ),
					UploadLimits::PIXELS_KEY        => intdiv( $limits->pixels, UploadLimits::MEGAPIXEL ),
					UploadLimits::COUNT_KEY         => $limits->count,
					UploadLimits::HOURLY_KEY        => $limits->hourly,
					UploadLimits::SITE_KEY          => $limits->site,
					GraphicRetention::UNORDERED_KEY => $kept->unorderedDays,
					GraphicRetention::ORDERED_KEY   => $kept->orderedDays,
					SpaceMargin::KEY                => intdiv( SpaceMargin::read( $stored )->margin, UploadLimits::MEGABYTE ),
				);
				self::assertSame( $shown, $read, $key . ' at ' . var_export( $value, true ) );
			}
		}
	}
}
