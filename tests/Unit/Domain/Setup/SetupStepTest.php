<?php
/**
 * SetupStep.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Setup;

use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupFacts;
use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupStep;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4065): "Set up the builder" ticks itself from the shop's state.
 */
final class SetupStepTest extends TestCase {

	/**
	 * Facts, every one true unless named.
	 *
	 * @param array<string, bool> $named The facts to change.
	 */
	private static function facts( array $named = array() ): SetupFacts {
		$all = $named + array(
			'kit'       => true,
			'checked'   => true,
			'emptySlot' => false,
			'fresh'     => true,
			'offered'   => true,
			'decks'     => true,
			'lead'      => true,
			'shown'     => true,
		);
		return new SetupFacts( $all['kit'], $all['checked'], $all['emptySlot'], $all['fresh'], $all['offered'], $all['decks'], $all['lead'], $all['shown'] );
	}

	/**
	 * The steps done, by their values.
	 *
	 * @param SetupFacts $facts The facts.
	 * @return list<string>
	 */
	private static function done( SetupFacts $facts ): array {
		return array_values( array_map( static fn( SetupStep $step ): string => $step->value, array_filter( SetupStep::cases(), static fn( SetupStep $step ): bool => $step->done( $facts ) ) ) );
	}

	public function test_the_six_steps_in_their_order(): void {
		self::assertSame( array( 'kit', 'parts', 'decks', 'lead', 'page', 'check' ), array_map( static fn( SetupStep $step ): string => $step->value, SetupStep::cases() ) );
	}

	public function test_a_set_up_shop_has_done_every_step_and_the_list_hides_itself(): void {
		self::assertSame( 6, SetupStep::count( self::facts() ) );
		self::assertTrue( SetupStep::all( self::facts() ) );
	}

	// The 1.14.0 whole read's SRV-10: the Overview's list and WooCommerce Home's task read "every step is done" from
	// one place, as D-4066 says.
	public function test_one_step_short_is_not_every_step_and_only_the_steps_say_so(): void {
		self::assertSame( 5, SetupStep::count( self::facts( array( 'emptySlot' => true ) ) ) );
		self::assertFalse( SetupStep::all( self::facts( array( 'emptySlot' => true ) ) ) );
		self::assertSame( array( 'Domain/Setup/SetupStep.php' ), SourceCode::matching( '/count\(\s*(SetupStep|self)::cases\(\)\s*\)\s*(===|<)|(===|<)\s*count\(\s*(SetupStep|self)::cases\(\)/' ), 'the steps counted and compared; SetupRows\' "of 6" compares nothing' );
	}

	public function test_with_no_kit_no_step_is_done(): void {
		self::assertSame( array(), self::done( self::facts( array( 'kit' => false ) ) ) );
		self::assertSame( 0, SetupStep::count( self::facts( array( 'kit' => false ) ) ) );
		self::assertFalse( SetupStep::all( self::facts( array( 'kit' => false ) ) ) );
	}

	public function test_the_parts_need_a_run_that_found_no_empty_slot(): void {
		self::assertSame( array( 'kit', 'decks', 'lead', 'page' ), self::done( self::facts( array( 'checked' => false ) ) ) );
		self::assertSame( array( 'kit', 'decks', 'lead', 'page', 'check' ), self::done( self::facts( array( 'emptySlot' => true ) ) ) );
	}

	public function test_the_check_needs_a_run_newer_than_the_last_change(): void {
		self::assertSame( array( 'kit', 'parts', 'decks', 'lead', 'page' ), self::done( self::facts( array( 'fresh' => false ) ) ) );
	}

	public function test_the_graphics_steps_are_done_by_a_deck_and_a_lead_time_or_by_no_kit_offering_the_graphic(): void {
		self::assertSame( array( 'kit', 'parts', 'lead', 'page', 'check' ), self::done( self::facts( array( 'decks' => false ) ) ) );
		self::assertSame( array( 'kit', 'parts', 'decks', 'page', 'check' ), self::done( self::facts( array( 'lead' => false ) ) ) );
		self::assertSame(
			array( 'kit', 'parts', 'decks', 'lead', 'page', 'check' ),
			self::done(
				self::facts(
					array(
						'offered' => false,
						'decks'   => false,
						'lead'    => false,
					)
				)
			)
		);
	}

	public function test_the_page_needs_a_kit_shoppers_can_see(): void {
		self::assertSame( array( 'kit', 'parts', 'decks', 'lead', 'check' ), self::done( self::facts( array( 'shown' => false ) ) ) );
		self::assertSame( 5, SetupStep::count( self::facts( array( 'shown' => false ) ) ) );
		self::assertFalse( SetupStep::all( self::facts( array( 'shown' => false ) ) ) );
	}

	// The 1.14.0 whole read's DOM-5: the steps judge the shop's state alone. Whether the shop hid the list is the
	// screen's to add, so no reading of the steps takes it, and no caller passes false to mean "a step is left".
	public function test_the_steps_read_the_shops_state_alone(): void {
		foreach ( ( new \ReflectionEnum( SetupStep::class ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) as $method ) {
			if ( in_array( $method->getName(), array( 'cases', 'from', 'tryFrom' ), true ) ) {
				continue;
			}
			foreach ( $method->getParameters() as $parameter ) {
				self::assertSame( SetupFacts::class, (string) $parameter->getType(), $method->getName() . '( $' . $parameter->getName() . ' )' );
			}
		}
	}
}
