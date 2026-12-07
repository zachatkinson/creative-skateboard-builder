<?php
/**
 * Where a value in use comes from.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\InUseWords;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): a mapped attribute, the parent's attribute, a maker's chart by its name or its ID, and the parent
 * product, each said with the value and its unit.
 */
#[CoversClass( InUseWords::class )]
final class InUseWordsTest extends TestCase {

	private static function says( Reading $reading ): string {
		return InUseWords::of(
			$reading,
			static fn(): array => array( 12 => array( 'name' => 'Independent' ) ),
			static fn( string $taxonomy ): string => 'Label of ' . $taxonomy
		);
	}

	public function test_a_mapped_attribute_is_named_by_its_label(): void {
		self::assertSame( 'In use: 8.25 in, from the Label of pa_width attribute.', self::says( Reading::of( SpecKey::DeckWidth, Measure::inches( 82500 ), Origin::Attribute, 'pa_width' ) ) );
	}

	public function test_the_parents_attribute_is_named_without_its_prefix(): void {
		self::assertSame( 'In use: 32 in, from the parent product\'s Label of pa_length attribute.', self::says( Reading::of( SpecKey::DeckLength, Measure::inches( 320000 ), Origin::Attribute, '^pa_length' ) ) );
	}

	public function test_a_chart_is_named_with_its_size_or_by_its_id_where_it_is_gone(): void {
		self::assertSame( 'In use: 8.5 in, from Independent\'s chart, size 149.', self::says( Reading::of( SpecKey::AxleWidth, Measure::inches( 85000 ), Origin::Table, '12:149' ) ) );
		self::assertSame( 'In use: 8.5 in, from Independent\'s chart, size 149.', self::says( Reading::of( SpecKey::AxleWidth, Measure::inches( 85000 ), Origin::Table, '012:149' ) ), 'the ID read as a number' );
		self::assertSame( 'In use: 8.5 in, from 13\'s chart, size 139:a.', self::says( Reading::of( SpecKey::AxleWidth, Measure::inches( 85000 ), Origin::Table, '13:139:a' ) ) );
		self::assertSame( 'In use: 8.5 in, from 12\'s chart, size .', InUseWords::of( Reading::of( SpecKey::AxleWidth, Measure::inches( 85000 ), Origin::Table, '12' ), static fn(): array => array(), static fn( string $taxonomy ): string => self::fail( 'no attribute' ) ) );
	}

	public function test_the_charts_are_asked_only_for_a_charts_value(): void {
		self::assertSame( 'In use: 8.25 in, from the parent product.', InUseWords::of( Reading::of( SpecKey::DeckWidth, Measure::inches( 82500 ), Origin::Field, 'parent' ), static fn(): array => self::fail( 'no chart' ), static fn( string $taxonomy ): string => self::fail( 'no attribute' ) ) );
	}
}
