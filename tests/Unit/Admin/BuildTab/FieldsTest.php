<?php
/**
 * The Build tab's fields as its template draws them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-3: the Build tab's card classes were left out of mutation testing. A field carries what was
 * not saved of it, by its own ID or the ID of a control inside it (D-609).
 */
final class FieldsTest extends TestCase {

	public function test_a_field_is_drawn_with_every_key_the_template_reads(): void {
		self::assertSame(
			array(
				'id'       => 'cbuild-kit-a',
				'name'     => 'cbuild_kit[a]',
				'label'    => 'A',
				'type'     => 'text',
				'value'    => '8',
				'error'    => '',
				'options'  => array(),
				'note'     => '',
				'class'    => '',
				'multiple' => false,
				'data'     => array(),
				'max'      => 0,
				'choose'   => array(),
			),
			( new Fields() )->field( 'cbuild-kit-a', 'cbuild_kit[a]', 'A', 'text', '8' )
		);
	}

	public function test_what_a_field_is_given_wins_over_the_defaults(): void {
		$field = ( new Fields() )->field( 'a', 'n', 'A', 'select', '1', array( 'note' => 'Said.', 'max' => 12 ) );
		self::assertSame( 'Said.', $field['note'] );
		self::assertSame( 12, $field['max'] );
		self::assertSame( 'a', $field['id'], 'what it is given never stands in for its own keys' );
	}

	public function test_a_field_carries_its_own_error_before_one_inside_it(): void {
		$fields = new Fields(
			array(
				'a-0-from' => 'inside',
				'a'        => 'own',
			)
		);
		self::assertSame( 'own', $fields->field( 'a', 'n', 'A', 'text', '' )['error'] );
	}

	public function test_a_problem_inside_a_field_is_the_fields_unless_it_is_hidden(): void {
		$fields = new Fields(
			array(
				'other'    => 'not this',
				'ab'       => 'nor a field whose ID only starts the same',
				'a-0-from' => 'the first inside',
				'a-1-from' => 'the second inside',
			)
		);
		self::assertSame( 'the first inside', $fields->field( 'a', 'n', 'A', 'text', '' )['error'] );
		self::assertSame( '', $fields->field( 'a', 'n', 'A', 'hidden', '' )['error'] );
		self::assertSame( '', $fields->field( 'b', 'n', 'B', 'text', '' )['error'] );
	}

	public function test_a_list_of_fields_is_wrong_while_any_carries_an_error(): void {
		self::assertFalse( Fields::wrong( array() ) );
		self::assertFalse( Fields::wrong( array( array( 'error' => '' ), array() ) ) );
		self::assertTrue( Fields::wrong( array( array( 'error' => '' ), array( 'error' => 'No.' ), array( 'error' => '' ) ) ) );
		self::assertTrue( Fields::wrong( array( array( 'error' => 'No.' ), array( 'error' => '' ) ) ) );
	}
}
