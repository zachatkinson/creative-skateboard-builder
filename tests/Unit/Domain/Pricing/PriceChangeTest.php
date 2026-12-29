<?php
/**
 * What picking a part does to the total.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Pricing;

use CreativeBranding\SkateboardBuilder\Domain\Pricing\PriceChange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-405: the change's kinds were bare strings in four front classes and the words; they are one
 * enum, and the rule that picks one is the domain's.
 */
final class PriceChangeTest extends TestCase {

	/**
	 * @return iterable<string, array{int|null, bool, PriceChange}>
	 */
	public static function changes(): iterable {
		yield 'not priced' => array( null, false, PriceChange::None );
		yield 'not priced, though counted' => array( null, true, PriceChange::None );
		yield 'the part counted' => array( 0, true, PriceChange::Included );
		yield 'the part counted, at a new price' => array( -100, true, PriceChange::Included );
		yield 'the same price' => array( 0, false, PriceChange::Free );
		yield 'a cent less' => array( -1, false, PriceChange::Less );
		yield 'a cent more' => array( 1, false, PriceChange::More );
	}

	#[DataProvider( 'changes' )]
	public function test_a_change_s_kind( ?int $change, bool $counted, PriceChange $kind ): void {
		self::assertSame( $kind, PriceChange::of( $change, $counted ) );
	}

	public function test_the_kinds_are_the_state_route_s(): void {
		$schema = (string) file_get_contents( __DIR__ . '/../../../../schema/state.json' );
		self::assertSame( 1, preg_match( '/"kind": \{\s*"description": "`more` or `less`[^"]*",\s*"type": "string",\s*"enum": \[([^\]]*)\]/', $schema, $found ) );
		$listed = array_map( static fn( string $kind ): string => trim( $kind, " \t\n\"" ), explode( ',', $found[1] ) );
		$values = array_column( PriceChange::cases(), 'value' );
		sort( $listed );
		sort( $values );
		self::assertSame( $listed, $values );
	}
}
