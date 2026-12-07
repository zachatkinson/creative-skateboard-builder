<?php
/**
 * The Settings tab's lists of choices and its controls' IDs.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\Choices;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Controls;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use PHPUnit\Framework\TestCase;

/**
 * S6-6 (the 1.6.0 audit, D-1175): each list is built once, from the domain's own cases, and each control's ID comes
 * from the helper the templates draw it with.
 */
final class ChoicesTest extends TestCase {

	public function test_each_list_holds_every_case_of_the_domains_in_its_order(): void {
		self::assertSame( array_map( static fn( SpecKey $key ): string => $key->value, SpecKey::cases() ), array_keys( Choices::specs() ) );
		self::assertSame( array_map( static fn( Unit $unit ): string => $unit->value, Unit::cases() ), array_keys( Choices::units() ) );
		self::assertSame( array_map( static fn( Origin $origin ): string => $origin->value, Origin::cases() ), array_keys( Choices::sources() ) );
		self::assertSame( array( BuildTerms::ON_KIT, BuildTerms::ON_PARTS ), array_keys( Choices::coupons() ) );
		self::assertSame( array_column( \CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder::cases(), 'value' ), array_keys( Choices::orders() ) );
		foreach ( array( Choices::specs(), Choices::units(), Choices::sources(), Choices::coupons(), Choices::orders() ) as $list ) {
			self::assertNotContains( '', $list, 'every choice has its words' );
		}
	}

	public function test_a_unit_is_chosen_for_the_specs_that_are_lengths_alone(): void {
		$lengths = array_values( array_map( static fn( SpecKey $key ): string => $key->value, array_filter( SpecKey::cases(), static fn( SpecKey $key ): bool => null !== $key->unit() ) ) );
		self::assertSame( $lengths, Choices::lengths() );
		self::assertNotSame( array(), $lengths );
		self::assertLessThan( count( SpecKey::cases() ), count( $lengths ) );
	}

	public function test_the_ids_are_the_ones_the_templates_draw(): void {
		self::assertSame( 'cbuild-mapping-1', Controls::mapping( 1 ) );
		self::assertSame( 'cbuild-order-0', Controls::order( 0 ) );
		self::assertSame( 'cbuild-order-2', Controls::order( 2 ) );
		// TEST-1 (D-2140): a term's ID and the name its field is sent by.
		self::assertSame( 'cbuild-terms-fee', Controls::term( 'fee' ) );
		self::assertSame( 'cbuild_terms[fee]', Controls::termName( 'fee' ) );
	}
}
