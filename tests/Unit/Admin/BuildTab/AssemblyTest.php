<?php
/**
 * The Assembly card's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Assembly;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyFields;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S11-5 and S11-20: the note under Who chooses assembly named "Always" and "Never" alone, so read
 * by itself its second sentence said Never assembled leaves assembly out of every build in words that read as the
 * opposite; and the owner's "Lead time" is what the shopper reads after "Assembly time:".
 */
final class AssemblyTest extends TestCase {

	public function test_the_note_names_each_choice_it_speaks_of_by_its_label(): void {
		$note = AssemblyFields::note();
		self::assertStringContainsString( 'Always assembled adds the fee to every build.', $note );
		self::assertStringContainsString( 'Never assembled leaves out assembly, its fee, the assembly time and the returns notice.', $note );
	}

	public function test_the_time_the_shopper_reads_is_labelled_as_the_shopper_reads_it(): void {
		self::assertSame( 'Assembly time', AssemblyFields::timeLabel() );
	}

	/**
	 * The 1.7.0 mutation run on #218: each field of the admin kit's card posts into the document and the tab's control
	 * its one description names, so a save reaches the field the server reads; who decides offers its three choices.
	 */
	public function test_each_field_posts_where_its_one_description_says_the_server_reads_it(): void {
		$form   = Assembly::form( array(), array() );
		$posted = array();
		foreach ( $form['fields'] as $field ) {
			$said                         = $field->toArray();
			$posted[ (string) $said['id'] ] = array( $said['name'], $field->controlId(), $said['label'] );
		}
		self::assertSame(
			array(
				'assembly'       => array( 'cbuild_kit[settings][assembly]', 'cbuild-kit-settings-assembly', 'Who chooses assembly' ),
				'default_on'     => array( 'cbuild_kit[assembly][default_on]', 'cbuild-kit-assembly-default_on', 'Assembly is chosen when a build starts' ),
				'fee'            => array( 'cbuild_kit[assembly][fee]', 'cbuild-kit-assembly-fee', 'Fee ($)' ),
				'lead_time'      => array( 'cbuild_kit[assembly][lead_time]', 'cbuild-kit-assembly-lead_time', 'Assembly time' ),
				'lead_days'      => array( 'cbuild_kit[settings][lead_days]', 'cbuild-kit-settings-lead_days', 'Assembly time in business days' ),
				'returns_notice' => array( 'cbuild_kit[assembly][returns_notice]', 'cbuild-kit-assembly-returns_notice', 'Returns notice' ),
				'assembly_said'  => array( '', null, 'Assembly' ),
			),
			$posted
		);
		self::assertSame( array( 'assembly', 'default_on', 'fee', 'lead_time', 'lead_days', 'returns_notice' ), $form['card']->toArray()['fields'] );
		self::assertSame(
			array(
				array( 'value' => 'shopper', 'label' => 'The shopper chooses' ),
				array( 'value' => 'always', 'label' => 'Always assembled' ),
				array( 'value' => 'never', 'label' => 'Never assembled' ),
			),
			$form['fields'][0]->toArray()['elements'] ?? null
		);
		self::assertSame( 'shopper', $form['fields'][0]->toArray()['value'], 'the shopper decides where the settings say nothing' );
	}

	public function test_a_refusal_names_a_field_by_its_label_and_an_unknown_one_by_its_name(): void {
		self::assertSame( 'Who chooses assembly', AssemblyFields::label( 'assembly' ) );
		self::assertSame( 'Returns notice', AssemblyFields::label( 'returns_notice' ) );
		self::assertSame( 'colour', AssemblyFields::label( 'colour' ) );
	}
}
