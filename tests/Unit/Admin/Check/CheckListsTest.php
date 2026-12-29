<?php
/**
 * The check's lists, as the page draws them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\CheckLists;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-509 (m23's F7-5): the check's template held its six lists as data of its own and decided the
 * Pick column by a list's id. `CheckLists` says them, each with whether its parts can be picked (D-633).
 */
final class CheckListsTest extends TestCase {

	public function test_each_list_in_order_with_its_rows_and_only_the_kept_parts_picked(): void {
		$row   = array(
			'kit'   => '',
			'about' => 'Grip 7',
			'link'  => '',
			'says'  => 'Not offered',
			'part'  => 7,
		);
		$lists = CheckLists::of(
			array(
				'out'    => array(
					'rows' => array( $row ),
					'more' => 2,
				),
				'layers' => array(
					'rows' => array(),
					'more' => 0,
				),
			),
			3
		);
		self::assertSame( array( 'cbuild-found', 'cbuild-unlaid', 'cbuild-scene', 'cbuild-shared', 'cbuild-kept', 'cbuild-packs' ), array_column( $lists, 'id' ) );
		self::assertSame( array( false, false, false, false, true, false ), array_column( $lists, 'pick' ) );
		self::assertSame( array( array( $row ), 2 ), array( $lists[4]['rows'], $lists[4]['more'] ) );
		self::assertSame( array( array(), 0 ), array( $lists[0]['rows'], $lists[0]['more'] ), 'a list the check did not give is empty' );
		self::assertSame( array( 'What to fix', 'What to fix', 'What it says' ), array_column( array_slice( $lists, 0, 3 ), 'column' ) );
		self::assertStringStartsWith( '3 parts the picture draws', $lists[1]['intro'] );
	}

	public function test_the_template_decides_no_list_by_its_id(): void {
		self::assertStringNotContainsString( "'cbuild-kept' ===", SourceCode::code( 'templates/admin/check.php' ) );
	}
}
