<?php
/**
 * What a part's last save refused, kept for the person who sent it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PartRefusals;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): kept an hour by part and person, let go where a save refused nothing, and read once.
 */
#[CoversClass( PartRefusals::class )]
final class PartRefusalsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_transients'], $GLOBALS['cbuild_test_transient_ttls'], $GLOBALS['cbuild_test_user'] );
	}

	public function test_a_saves_refusals_are_kept_an_hour_for_the_part_and_the_person(): void {
		$GLOBALS['cbuild_test_user'] = 4;
		PartRefusals::keep( 7, array( 'deck_width' => 'Deck width was not saved.' ) );
		self::assertSame( array( 'cbuild_part_refused_7_4' => array( 'deck_width' => 'Deck width was not saved.' ) ), $GLOBALS['cbuild_test_transients'] );
		self::assertSame( array( 'cbuild_part_refused_7_4' => 3600 ), $GLOBALS['cbuild_test_transient_ttls'] );
	}

	public function test_a_save_that_refused_nothing_lets_go_of_an_earlier_ones(): void {
		$GLOBALS['cbuild_test_transients'] = array(
			'cbuild_part_refused_7_0' => array( 'chart' => 'old' ),
			'cbuild_part_refused_8_0' => array( 'chart' => 'other' ),
		);
		PartRefusals::keep( 7, array() );
		self::assertSame( array( 'cbuild_part_refused_8_0' => array( 'chart' => 'other' ) ), $GLOBALS['cbuild_test_transients'] );
		self::assertArrayNotHasKey( 'cbuild_test_transient_ttls', $GLOBALS );
	}

	public function test_the_refusals_are_read_once_each_field_with_its_words(): void {
		$GLOBALS['cbuild_test_user']       = 4;
		$GLOBALS['cbuild_test_transients'] = array(
			'cbuild_part_refused_7_4' => array(
				'deck_width' => 'Deck width was not saved.',
				3            => 'no field',
				'chart'      => array( 'no words' ),
				'grip_width' => 'Grip width was not saved.',
			),
			'cbuild_part_refused_7_5' => array( 'deck_width' => 'someone else' ),
		);
		self::assertSame(
			array(
				'deck_width' => 'Deck width was not saved.',
				'grip_width' => 'Grip width was not saved.',
			),
			PartRefusals::taken( 7 )->toArray()
		);
		self::assertSame( array( 'cbuild_part_refused_7_5' => array( 'deck_width' => 'someone else' ) ), $GLOBALS['cbuild_test_transients'] );
		self::assertSame( array(), PartRefusals::taken( 7 )->toArray() );
	}

	public function test_a_part_not_saved_yet_or_a_kept_value_that_is_no_list_has_none(): void {
		$GLOBALS['cbuild_test_transients'] = array(
			'cbuild_part_refused_0_0' => array( 'deck_width' => 'kept for no part' ),
			'cbuild_part_refused_9_0' => 'not a list',
		);
		self::assertSame( array(), PartRefusals::taken( 0 )->toArray() );
		self::assertSame( array(), PartRefusals::taken( -1 )->toArray() );
		self::assertArrayHasKey( 'cbuild_part_refused_0_0', $GLOBALS['cbuild_test_transients'], 'not read, not let go' );
		self::assertSame( array(), PartRefusals::taken( 9 )->toArray() );
	}
}
