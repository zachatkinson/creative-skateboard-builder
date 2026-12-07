<?php
/**
 * A refused Settings tab's problems, each on the field it is about.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\Refused;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Service\SettingsDraft;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the order's problem, each term's first, each line's own with its unit marked, and the mapping's as a
 * whole, routed as the page and the admin kit's form show them.
 */
final class RefusedTest extends TestCase {

	private const ORDER     = 'Put each source in one place: first, second and third.';
	private const ATTRIBUTE = 'Choose the attribute this spec is read from, or clear the line.';
	private const UNIT      = 'Choose a unit from the list.';
	private const MEASURE   = 'This spec is not a length, so it has no unit. Set the unit to the spec\'s own.';
	private const MANY      = 'The mapping holds 50 lines at most. Clear some lines.';
	private const FEE       = 'Type an amount with up to four decimals, or 0 for none.';

	public function test_each_problem_goes_to_its_field_and_a_terms_first_one_is_kept(): void {
		$refused = self::refused(
			null,
			array(
				array(
					'code' => SettingsEditor::ORDER_INVALID,
					'line' => 0,
				),
				array(
					'code' => SettingsEditor::ATTRIBUTE_MISSING,
					'line' => 2,
				),
				array(
					'code' => SettingsEditor::UNIT_UNKNOWN,
					'line' => 2,
				),
				array(
					'code' => SettingsEditor::UNIT_NOT_MEASURE,
					'line' => 3,
				),
				array(
					'code' => SettingsEditor::TOO_MANY,
					'line' => 0,
				),
				array(
					'code'  => SettingsEditor::FEE_INVALID,
					'line'  => 0,
					'field' => 'fee',
				),
				array(
					'code'  => SettingsEditor::RATE_INVALID,
					'line'  => 0,
					'field' => 'fee',
				),
			)
		);
		self::assertSame( self::ORDER, $refused->order(), 'an order that did not read is said once, from the draft' );
		self::assertSame( array( 'fee' => self::FEE ), $refused->terms() );
		self::assertSame(
			array(
				2 => array( self::ATTRIBUTE, self::UNIT ),
				3 => array( self::MEASURE ),
				0 => array( self::MANY ),
			),
			$refused->lines()
		);
		self::assertSame(
			array(
				2 => true,
				3 => true,
			),
			$refused->units()
		);
		self::assertSame(
			array(
				'order'   => self::ORDER,
				'mapping' => 'Line 2: ' . self::ATTRIBUTE . ' Line 2: ' . self::UNIT . ' Line 3: ' . self::MEASURE . ' ' . self::MANY,
				'fee'     => self::FEE,
			),
			$refused->errors()->toArray()
		);
	}

	public function test_a_draft_whose_order_read_says_nothing_of_it(): void {
		$refused = self::refused(
			SourceOrder::standard(),
			array(
				array(
					'code' => SettingsEditor::ATTRIBUTE_MISSING,
					'line' => 1,
				),
			)
		);
		self::assertSame( '', $refused->order() );
		self::assertSame( array(), $refused->terms() );
		self::assertSame( array(), $refused->units(), 'a problem that is not the unit marks no unit' );
		self::assertSame( array( 'mapping' => 'Line 1: ' . self::ATTRIBUTE ), $refused->errors()->toArray() );
		self::assertSame( array(), self::refused( SourceOrder::standard(), array() )->errors()->toArray() );
	}

	/**
	 * @param list<array{code: string, line: int, field?: string}> $problems
	 */
	private static function refused( ?SourceOrder $order, array $problems ): Refused {
		return new Refused( array(), array(), null, new SettingsDraft( array(), $order, $problems ) );
	}
}
