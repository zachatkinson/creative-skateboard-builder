<?php
/**
 * GraphicRetention.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * How long a shopper's graphic is kept (spec: Your own graphic, Retention): 7 days for one no order holds; for one an
 * order holds, until the order is completed and then 90 days. Both are settings.
 */
final class GraphicRetentionTest extends TestCase {

	public function test_the_defaults_are_seven_days_and_ninety(): void {
		$retention = GraphicRetention::read( null );
		self::assertSame( 7, $retention->unorderedDays );
		self::assertSame( 90, $retention->orderedDays );
	}

	public function test_the_settings_set_both(): void {
		$retention = GraphicRetention::read(
			array(
				'graphic_unordered_days' => 1,
				'graphic_ordered_days'   => 3650,
			)
		);
		self::assertSame( array( 1, 3650 ), array( $retention->unorderedDays, $retention->orderedDays ) );
		$most = GraphicRetention::read( array( 'graphic_unordered_days' => 365 ) );
		self::assertSame( 365, $most->unorderedDays );
	}

	/**
	 * @return iterable<string, array{mixed}>
	 */
	public static function notSettings(): iterable {
		yield 'none' => array( 0 );
		yield 'text' => array( '7' );
		yield 'past the most' => array( 3651 );
		yield 'a fraction' => array( 1.5 );
	}

	#[DataProvider( 'notSettings' )]
	public function test_what_is_not_a_setting_reads_as_the_default( mixed $value ): void {
		$retention = GraphicRetention::read(
			array(
				'graphic_unordered_days' => $value,
				'graphic_ordered_days'   => $value,
			)
		);
		self::assertSame( array( 7, 90 ), array( $retention->unorderedDays, $retention->orderedDays ) );
	}

	public function test_an_unordered_graphic_past_a_year_is_not_a_setting(): void {
		self::assertSame( 7, GraphicRetention::read( array( 'graphic_unordered_days' => 366 ) )->unorderedDays );
	}

	public function test_a_graphic_no_order_holds_ends_seven_days_after_its_upload(): void {
		$retention = GraphicRetention::read( array() );
		$uploaded  = self::at( '2026-12-01 10:00:00' );
		self::assertSame( '2026-12-08 10:00:00', $retention->endsAt( $uploaded, false, null )?->format( 'Y-m-d H:i:s' ) );
		self::assertFalse( $retention->due( $uploaded, false, null, self::at( '2026-12-08 09:59:59' ) ) );
		self::assertTrue( $retention->due( $uploaded, false, null, self::at( '2026-12-08 10:00:00' ) ) );
	}

	public function test_a_completed_orders_graphic_is_kept_for_its_days_after(): void {
		$retention = GraphicRetention::read( array() );
		$uploaded  = self::at( '2026-01-01 00:00:00' );
		$completed = self::at( '2026-02-01 12:00:00' );
		self::assertSame( '2026-05-02 12:00:00', $retention->endsAt( $uploaded, true, $completed )?->format( 'Y-m-d H:i:s' ) );
		self::assertFalse( $retention->due( $uploaded, true, $completed, self::at( '2026-05-02 11:59:59' ) ) );
		self::assertTrue( $retention->due( $uploaded, true, $completed, self::at( '2026-05-02 12:00:00' ) ) );
	}

	public function test_an_order_not_completed_keeps_its_graphic(): void {
		$retention = GraphicRetention::read( array() );
		$uploaded  = self::at( '2020-01-01 00:00:00' );
		self::assertNull( $retention->endsAt( $uploaded, true, null ) );
		self::assertFalse( $retention->due( $uploaded, true, null, self::at( '2030-01-01 00:00:00' ) ) );
	}

	public function test_the_days_are_the_shops(): void {
		$retention = GraphicRetention::read(
			array(
				'graphic_unordered_days' => 2,
				'graphic_ordered_days'   => 30,
			)
		);
		$uploaded = self::at( '2026-03-01 00:00:00' );
		self::assertSame( '2026-03-03 00:00:00', $retention->endsAt( $uploaded, false, null )?->format( 'Y-m-d H:i:s' ) );
		self::assertSame( '2026-03-31 00:00:00', $retention->endsAt( $uploaded, true, $uploaded )?->format( 'Y-m-d H:i:s' ) );
	}

	public function test_a_day_is_whole_across_a_change_of_clocks(): void {
		$retention = GraphicRetention::read( array() );
		$uploaded  = new DateTimeImmutable( '2026-03-05 12:00:00', new DateTimeZone( 'America/Toronto' ) );
		// Seven days of 86,400 seconds, wherever the clocks change in between.
		self::assertSame( $uploaded->getTimestamp() + 7 * 86400, $retention->endsAt( $uploaded, false, null )?->getTimestamp() );
	}

	private static function at( string $time ): DateTimeImmutable {
		return new DateTimeImmutable( $time, new DateTimeZone( 'UTC' ) );
	}
}
