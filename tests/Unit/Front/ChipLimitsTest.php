<?php
/**
 * The chips' limits, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Look\ChipLimits;
use CreativeBranding\SkateboardBuilder\Domain\Look\Chips;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's FRONT-6 (D-1636): a link kept `array( 4, 20 )` of its own while the route's schema read
 * `Chips::MOST` and a literal 20. Both now read `ChipLimits::GROUPS` and `ChipLimits::VALUES` (the 1.14.0 whole read's
 * DOM-27).
 */
final class ChipLimitsTest extends TestCase {

	public function test_the_route_and_a_link_keep_the_same_limits(): void {
		$schema = BuildArguments::all()['chips'];
		self::assertSame( ChipLimits::GROUPS, $schema['maxProperties'] );
		self::assertSame( ChipLimits::VALUES, $schema['patternProperties'][ BuildArguments::KEY ]['maxItems'] ?? null );

		$sent = array();
		foreach ( range( 1, ChipLimits::GROUPS + 1 ) as $group ) {
			$sent[ 'pa_g' . $group ] = array_map( static fn( int $i ): string => 'v' . $i, range( 1, ChipLimits::VALUES + 1 ) );
		}
		$read = BuildLink::read( array( '_chips' => $sent ) )->shelf->chips;
		self::assertCount( ChipLimits::GROUPS, $read );
		foreach ( $read as $values ) {
			self::assertCount( ChipLimits::VALUES, $values );
		}
	}

	// The shelf's arguments whole, so none of their keys goes unnoticed.
	public function test_the_shelfs_arguments_are_described_and_bounded(): void {
		$all = BuildArguments::all();
		self::assertSame(
			array(
				'description' => 'The deck width the shelf lists, as its widths name one: 8.25in.',
				'type'        => 'string',
				'pattern'     => SizeName::PATTERN,
			),
			$all['width']
		);
		self::assertSame(
			array(
				'description'          => 'The chips chosen: each group\'s name to the values chosen in it.',
				'type'                 => 'object',
				'maxProperties'        => Chips::MOST,
				'patternProperties'    => array(
					BuildArguments::KEY => array(
						'type'     => 'array',
						'maxItems' => ChipLimits::VALUES,
						'items'    => array(
							'type'    => 'string',
							'pattern' => BuildArguments::CHIP,
						),
					),
				),
				'additionalProperties' => false,
			),
			$all['chips']
		);
		self::assertSame(
			array(
				'description' => 'The order the shelf lists the step in.',
				'type'        => 'string',
				'enum'        => array( 'recommended', 'price-asc', 'price-desc', 'newest' ),
			),
			$all['sort']
		);
	}
}
