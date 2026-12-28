<?php
/**
 * Where the Build tab's refusals are shown.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\NoticeFields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\RefusalPlaces;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Refusals;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WheelGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WidthGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-92 (D-1232): the refusals are placed apart from their words, each section's on the field
 * its card names first.
 */
#[CoversClass( RefusalPlaces::class )]
final class RefusalPlacesTest extends TestCase {

	public function test_a_sections_refusal_is_summed_up_on_the_field_its_card_names_first(): void {
		$ids    = array( NoticeFields::RULES, NoticeFields::RISERS, NoticeFields::ASSEMBLY, NoticeFields::PICTURE, NoticeFields::LAYOUT, WidthGuideCard::FIRST, WidthGuideCard::ROWS, WheelGuideCard::FIRST, 'own' );
		$fields = array_map( static fn( string $id ): Field => Field::of( $id, '[' . $id . ']', $id, 'text' ), $ids );
		$fields = array_map( static fn( Field $field ): Field => 'own' === $field->id ? $field->at( 'cbuild-own-control' ) : $field, $fields );
		$form   = Form::of( 'f', $fields, array( Card::of( 'c', 'C', $ids ) ) );
		$kept   = array();
		foreach (
			array(
				Codes::RULES,
				Codes::ASSEMBLY,
				Codes::PICTURE,
				Codes::LAYOUT,
				Codes::SETTINGS,
				Cards::GUIDE,
				Cards::WHEELS,
				'rules-r3-risers-2-height',
				Cards::GUIDE . '-rows-1',
			) as $at
		) {
			$kept[] = array(
				'field' => Cards::IDS . '-' . $at,
				'text'  => 'all of ' . $at,
				'said'  => 'said of ' . $at,
			);
		}
		$kept[] = array(
			'field' => 'cbuild-own-control',
			'text'  => 'all of own',
			'said'  => 'said of own',
		);
		self::assertSame(
			array(
				NoticeFields::RULES         => 'said of ' . Codes::RULES,
				NoticeFields::ASSEMBLY      => 'said of ' . Codes::ASSEMBLY,
				NoticeFields::PICTURE       => 'said of ' . Codes::PICTURE,
				NoticeFields::LAYOUT        => 'said of ' . Codes::LAYOUT,
				WidthGuideCard::FIRST  => 'said of ' . Cards::GUIDE,
				WheelGuideCard::FIRST => 'said of ' . Cards::WHEELS,
				NoticeFields::RISERS        => 'all of rules-r3-risers-2-height',
				WidthGuideCard::ROWS   => 'all of ' . Cards::GUIDE . '-rows-1',
				'own'                => 'said of own',
			),
			RefusalPlaces::onForm( $form, $kept )->toArray(),
			'the settings\' own section on the layout\'s first field, after the layout\'s'
		);
	}

	public function test_a_list_is_summed_up_whole_and_the_settings_on_the_layout(): void {
		$form = Form::of( 'f', array( Field::of( NoticeFields::PICTURE, '[l]', 'L', 'text' ), Field::of( NoticeFields::LAYOUT, '[s]', 'S', 'text' ) ), array( Card::of( 'c', 'C', array( NoticeFields::PICTURE, NoticeFields::LAYOUT ) ) ) );
		$one  = static fn( string $at ): array => array(
			'field' => Cards::IDS . '-' . $at,
			'text'  => 'all of ' . $at,
			'said'  => 'said of ' . $at,
		);
		self::assertSame( array( NoticeFields::PICTURE => 'said of picture-layers' ), RefusalPlaces::onForm( $form, array( $one( 'picture-layers' ) ) )->toArray(), 'the list itself: its words without its name' );
		self::assertSame( array( NoticeFields::LAYOUT => 'said of ' . Codes::SETTINGS ), RefusalPlaces::onForm( $form, array( $one( Codes::SETTINGS ) ) )->toArray() );
		self::assertSame( array(), RefusalPlaces::onForm( $form, array( $one( Codes::RULES . 'x' ), $one( 'elsewhere' ) ) )->toArray(), 'a start only where a hyphen follows it' );
	}

	public function test_a_refusal_is_summed_up_once_on_the_longest_start_it_has(): void {
		$own  = Field::of( 'own', '[own]', 'Own', 'text' )->at( Cards::IDS . '-' . Codes::RULES );
		$form = Form::of( 'f', array( $own, Field::of( NoticeFields::RISERS, '[r]', 'R', 'text' ) ), array( Card::of( 'c', 'C', array( 'own', NoticeFields::RISERS ) ) ) );
		self::assertSame(
			array( NoticeFields::RISERS => 'a riser' ),
			RefusalPlaces::onForm(
				$form,
				array(
					array(
						'field' => Cards::IDS . '-rules-r3-risers-2-height',
						'text'  => 'a riser',
						'said'  => 'said',
					),
				)
			)->toArray(),
			'the risers\' list, though a shorter control of the form starts it too'
		);
	}

	public function test_a_notice_leads_to_the_first_refused_field_and_each_settings_field_once(): void {
		$problem = self::problem( ... );
		$found   = array( $problem( Codes::RULES, 'over' ), $problem( Codes::SETTINGS, 'lead_days' ), $problem( Codes::SETTINGS, 'width_guide.rows.1' ), $problem( Codes::SETTINGS, 'width_guide.rows.2' ) );
		self::assertSame( Cards::id( Codes::SETTINGS, 'lead_days' ), RefusalPlaces::first( Codes::SETTINGS, $found ) );
		self::assertSame(
			array(
				'lead_days'   => 'lead_days',
				'width_guide' => 'width_guide.rows.1',
			),
			RefusalPlaces::refusedFields( $found ),
			'each settings field with its first problem\'s path'
		);
	}

	public function test_the_previous_releases_calls_say_the_same(): void {
		self::assertSame( Cards::IDS . '-' . Codes::RULES, RefusalPlaces::first( Codes::RULES, array() ) );
		self::assertSame( RefusalPlaces::first( Codes::RULES, array() ), Refusals::first( Codes::RULES, array() ) );
	}

	/**
	 * TEST-1 (D-2140): the settings' notice leads to the one card all their refused fields are on, and to the layout's
	 * where they are on more than one, or none is said; another section's problems are not counted.
	 */
	public function test_the_settings_section_is_the_one_card_its_refused_fields_share_or_else_the_layout(): void {
		$problem = self::problem( ... );
		self::assertSame( Cards::IDS . '-' . Codes::RULES, RefusalPlaces::section( Codes::RULES, array( $problem( Codes::SETTINGS, 'lead_days' ) ) ) );
		self::assertSame( 'cbuild-kit-assembly', RefusalPlaces::section( Codes::SETTINGS, array( $problem( Codes::RULES, 'over' ), $problem( Codes::SETTINGS, 'lead_days' ) ) ), 'the rules\' problem is not the settings\'' );
		self::assertSame( 'cbuild-kit-assembly', RefusalPlaces::section( Codes::SETTINGS, array( $problem( Codes::SETTINGS, 'lead_days' ), $problem( Codes::SETTINGS, 'lead_days' ) ) ), 'one card, said twice' );
		self::assertSame( 'cbuild-kit-layout', RefusalPlaces::section( Codes::SETTINGS, array( $problem( Codes::SETTINGS, 'lead_days' ), $problem( Codes::SETTINGS, 'width_guide.rows.1' ) ) ), 'two cards' );
		self::assertSame( 'cbuild-kit-layout', RefusalPlaces::section( Codes::SETTINGS ), 'none said' );
	}

	/**
	 * A problem a document's check found, at a path.
	 *
	 * @param string $document The document.
	 * @param string $path     Where.
	 * @return array{document: string, code: string, path: string, values: array<string, string>}
	 */
	private static function problem( string $document, string $path ): array {
		return array(
			'document' => $document,
			'code'     => 'x',
			'path'     => $path,
			'values'   => array(),
		);
	}

	// The 1.14.0 audit's ADM-209: a section's address is built in RefusalPlaces alone, which the cards and the
	// Catalogue check's links read.
	public function test_a_sections_address_is_built_here_alone(): void {
		self::assertSame( array( 'Admin/BuildTab/RefusalPlaces.php' ), \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::holding( "Cards::IDS . '-' . Codes::" ) );
		self::assertSame( 'cbuild-kit-slots', RefusalPlaces::section( 'slots' ) );
	}
}
