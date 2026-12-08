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
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyShown;
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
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

	/**
	 * The 1.9.0 release audit's COH-B2-1 (D-2331): each field the admin kit draws takes the longest value its one
	 * description gives the tab's control, the fee's 14 characters among them, and shows what the tab's control shows.
	 */
	public function test_each_field_takes_the_longest_value_and_shows_the_value_its_description_and_the_tab_give(): void {
		$assembly = array( 'default_on' => true, 'fee' => '12.5000', 'lead_time' => '2 days', 'returns_notice' => 'Kept.' );
		$settings = array( 'assembly' => 'always', 'lead_days' => '2-4' );
		$shown    = AssemblyShown::values( $assembly, $settings );
		$form     = Assembly::form( $assembly, $settings );
		foreach ( $form['fields'] as $field ) {
			$said = $field->toArray();
			$name = (string) $said['id'];
			if ( 'assembly_said' === $name ) {
				self::assertSame( AssemblyShown::summary( $shown['fee'], $shown['assembly'], true ), $said['value'] ?? null );
				continue;
			}
			$max = AssemblyFields::all()[ $name ]['max'] ?? null;
			self::assertSame( null === $max ? null : array( 'maxLength' => $max ), $said['rules'] ?? null, $name );
			self::assertSame( $shown[ $name ], $said['value'] ?? null, $name );
		}
		self::assertSame( AssemblyShown::FEE_LENGTH, AssemblyFields::all()['fee']['max'] ?? null );
		self::assertSame( '12.5', $shown['fee'] );
		self::assertSame( 'Always assembled, $12.50 fee', AssemblyShown::summary( $shown['fee'], $shown['assembly'], false ) );
	}

	/**
	 * COH-B-2 (D-2331): who decides assembly offers the enum's cases, in its order, and reads one it knows.
	 */
	public function test_who_decides_offers_the_enums_cases_and_reads_back_what_it_knows(): void {
		self::assertSame( array_map( static fn( AssemblyChoice $choice ): string => $choice->value, AssemblyChoice::cases() ), array_keys( AssemblyFields::deciders() ) );
		self::assertSame( 'never', AssemblyShown::decides( array( 'assembly' => 'never' ) ) );
		self::assertSame( 'shopper', AssemblyShown::decides( array( 'assembly' => 'sometimes' ) ) );
		self::assertSame( 'shopper', AssemblyShown::decides( array( 'assembly' => 3 ) ) );
		self::assertSame( 'Never assembled', AssemblyShown::summary( '12', 'never', true ) );
		self::assertSame( 'Chosen at the start, $12.00 fee', AssemblyShown::summary( '12', 'shopper', true ) );
		self::assertSame( '$12.00 fee', AssemblyShown::summary( '12', 'shopper', false ) );
	}

	public function test_a_refusal_names_a_field_by_its_label_and_an_unknown_one_by_its_name(): void {
		self::assertSame( 'Who chooses assembly', AssemblyFields::label( 'assembly' ) );
		self::assertSame( 'Returns notice', AssemblyFields::label( 'returns_notice' ) );
		self::assertSame( 'colour', AssemblyFields::label( 'colour' ) );
	}

	public function test_the_start_box_is_ticked_for_true_alone(): void {
		self::assertSame( '1', AssemblyShown::values( array( 'default_on' => true ), array() )['default_on'] );
		self::assertSame( '', AssemblyShown::values( array( 'default_on' => false ), array() )['default_on'] );
		self::assertSame( '', AssemblyShown::values( array(), array() )['default_on'], 'nothing stored' );
		self::assertSame( '', AssemblyShown::values( array( 'default_on' => '1' ), array() )['default_on'], 'not a boolean' );
	}
}
