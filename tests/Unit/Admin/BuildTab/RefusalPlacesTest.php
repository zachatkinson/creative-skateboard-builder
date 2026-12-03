<?php
/**
 * Where the Build tab's refusals are shown.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Assembly;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Layout;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Picture;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\RefusalPlaces;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Refusals;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Rules;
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
		$ids    = array( Rules::FIRST, Rules::RISERS, Assembly::FIRST, Picture::FIRST, Layout::FIRST, WidthGuideCard::FIRST, WidthGuideCard::ROWS, WheelGuideCard::FIRST, 'own' );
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
				Rules::FIRST         => 'said of ' . Codes::RULES,
				Assembly::FIRST      => 'said of ' . Codes::ASSEMBLY,
				Picture::FIRST       => 'said of ' . Codes::PICTURE,
				Layout::FIRST        => 'said of ' . Codes::LAYOUT,
				WidthGuideCard::FIRST  => 'said of ' . Cards::GUIDE,
				WheelGuideCard::FIRST => 'said of ' . Cards::WHEELS,
				Rules::RISERS        => 'all of rules-r3-risers-2-height',
				WidthGuideCard::ROWS   => 'all of ' . Cards::GUIDE . '-rows-1',
				'own'                => 'said of own',
			),
			RefusalPlaces::onForm( $form, $kept )->toArray(),
			'the settings\' own section on the layout\'s first field, after the layout\'s'
		);
	}

	public function test_a_list_is_summed_up_whole_and_the_settings_on_the_layout(): void {
		$form = Form::of( 'f', array( Field::of( Picture::FIRST, '[l]', 'L', 'text' ), Field::of( Layout::FIRST, '[s]', 'S', 'text' ) ), array( Card::of( 'c', 'C', array( Picture::FIRST, Layout::FIRST ) ) ) );
		$one  = static fn( string $at ): array => array(
			'field' => Cards::IDS . '-' . $at,
			'text'  => 'all of ' . $at,
			'said'  => 'said of ' . $at,
		);
		self::assertSame( array( Picture::FIRST => 'said of picture-layers' ), RefusalPlaces::onForm( $form, array( $one( 'picture-layers' ) ) )->toArray(), 'the list itself: its words without its name' );
		self::assertSame( array( Layout::FIRST => 'said of ' . Codes::SETTINGS ), RefusalPlaces::onForm( $form, array( $one( Codes::SETTINGS ) ) )->toArray() );
		self::assertSame( array(), RefusalPlaces::onForm( $form, array( $one( Codes::RULES . 'x' ), $one( 'elsewhere' ) ) )->toArray(), 'a start only where a hyphen follows it' );
	}

	public function test_a_refusal_is_summed_up_once_on_the_longest_start_it_has(): void {
		$own  = Field::of( 'own', '[own]', 'Own', 'text' )->at( Cards::IDS . '-' . Codes::RULES );
		$form = Form::of( 'f', array( $own, Field::of( Rules::RISERS, '[r]', 'R', 'text' ) ), array( Card::of( 'c', 'C', array( 'own', Rules::RISERS ) ) ) );
		self::assertSame(
			array( Rules::RISERS => 'a riser' ),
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
		$problem = static fn( string $document, string $path ): array => array(
			'document' => $document,
			'code'     => 'x',
			'path'     => $path,
			'values'   => array(),
		);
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
		self::assertSame( RefusalPlaces::section( Codes::RULES ), Refusals::section( Codes::RULES ) );
		self::assertSame( Cards::IDS . '-' . Codes::RULES, RefusalPlaces::first( Codes::RULES, array() ) );
		self::assertSame( RefusalPlaces::first( Codes::RULES, array() ), Refusals::first( Codes::RULES, array() ) );
		self::assertSame( array(), Refusals::refusedFields( array() ) );
	}
}
