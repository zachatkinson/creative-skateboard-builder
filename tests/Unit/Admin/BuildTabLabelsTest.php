<?php
/**
 * The Build tab's labels, said once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Assembly;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\CardTitles;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ControlLabels;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WheelGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WidthGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Picture;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Presets;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Refusals;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Rules;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Slots;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\SwitchBox;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Switches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-88 (D-1226): each card owns its labels and its title, and a save's notices name a field as
 * its card does.
 */
final class BuildTabLabelsTest extends TestCase {

	public function test_a_notice_names_a_field_by_the_label_its_card_gives_it(): void {
		$shown = array( Codes::SLOTS => array( 'slots' => array( array( 'label' => 'Trucks' ) ) ) );
		self::assertSame( 'The Trucks slot, ' . ControlLabels::slot( 'units' ), self::named( Codes::SLOTS, 'slots[0].units', $shown ) );
		self::assertSame( 'Preset 2, ' . ControlLabels::preset( 'name' ), self::named( Codes::PRESETS, 'presets[1].name', $shown ) );
		self::assertSame( Rules::name( 'r1' ) . ', ' . ControlLabels::rule( 'axle_fit' ), self::named( Codes::RULES, 'r1.axle_fit', $shown ) );
		self::assertSame( ControlLabels::rule( 'over' ), substr( self::named( Codes::RULES, 'r3.risers[0].over', $shown ), strlen( Rules::name( 'r3' ) . ', ' ) ) );
		self::assertSame( WidthGuideCard::label( 'width_guide.shown' ), self::named( Codes::SETTINGS, 'width_guide.shown', $shown ) );
		self::assertSame( 'Width guide, row 3, ' . WidthGuideCard::label( 'from' ), self::named( Codes::SETTINGS, 'width_guide.rows[2].from', $shown ) );
		self::assertSame( ControlLabels::picture( 'wheelbase' ), self::named( Codes::PICTURE, 'wheelbase', $shown ) );
		self::assertSame( ControlLabels::page(), self::named( Codes::SETTINGS, 'builder_page', $shown ) );
		self::assertSame( Switches::label( 'view_3d' ), self::named( Codes::SETTINGS, 'view_3d', $shown ) );
	}

	// The 1.11.0 audit's ALL-A-13 (D-3320): each field of a preset the schema holds is named in a notice by its own label,
	// so a refused photo is not named "Preset 2" alone. A pick is named by its slot.
	public function test_each_field_of_a_preset_is_named_in_a_notice(): void {
		$schema = json_decode( (string) file_get_contents( __DIR__ . '/../../../schema/kit-presets.json' ), true );
		self::assertIsArray( $schema );
		$fields = array_diff( array_keys( $schema['properties']['presets']['items']['properties'] ), array( 'picks' ) );
		self::assertNotSame( array(), $fields );
		foreach ( $fields as $field ) {
			self::assertNotSame( 'Preset 2', self::named( Codes::PRESETS, 'presets[1].' . $field, array() ), $field );
		}
		self::assertSame( 'Preset 2, ' . ControlLabels::preset( 'photo' ), self::named( Codes::PRESETS, 'presets[1].image', array() ) );
	}

	public function test_each_card_gives_each_of_its_fields_a_label_of_its_own(): void {
		$cards = array(
			array( 'slot', array( 'key', 'label', 'question', 'help', 'required', 'units', 'default', 'sources.categories', 'sources.brands', 'sources.products', 'sources.attributes' ) ),
			array( 'preset', array( 'name', 'description', 'photo', 'show_presets' ) ),
			array( 'rule', array( 'range_tolerance', 'axle_fit', 'axle_warn', 'limits.low', 'limits.mid', 'limits.high', 'over', 'riser', 'check_length' ) ),
			array( 'picture', array( 'layers', 'wheelbase' ) ),
			array( WidthGuideCard::class, array( 'width_guide.shown', 'width_guide.plugins', 'shoe', 'from', 'to' ) ),
			array( WheelGuideCard::class, array( 'from', 'to' ) ),
			array( Switches::class, array( 'guide', 'picks', 'ratings', 'tricks', 'save_build', 'build_link', 'board_view', 'view_3d_opens', 'view_3d', 'ar' ) ),
		);
		foreach ( $cards as [ $card, $keys ] ) {
			$labels = array_map( static fn( string $key ): string => class_exists( $card ) ? $card::label( $key ) : ControlLabels::$card( $key ), $keys );
			self::assertSame( $labels, array_values( array_unique( $labels ) ), $card . ': no two fields share a label' );
			self::assertNotContains( '', $labels, $card );
		}
	}

	public function test_a_notice_names_a_section_by_its_cards_title(): void {
		foreach ( array( Codes::SLOTS => 'Slots', Codes::RULES => 'Rules', Codes::PRESETS => 'Presets', Codes::PICTURE => 'Picture', Codes::LAYOUT => 'Layout', Codes::SETTINGS => 'Layout', Codes::ASSEMBLY => 'Assembly' ) as $document => $title ) {
			self::assertSame( $title, CardTitles::of( $document ), $document );
			self::assertSame( $title, self::named( $document, '', array() ), $document );
		}
		self::assertSame( 'Wheel guide', WheelGuideCard::title() );
		self::assertSame( 'Width guide', WidthGuideCard::title() );
	}

	public function test_a_switch_the_kit_says_nothing_of_is_on(): void {
		self::assertSame( '1', SwitchBox::value( array(), 'shown' ) );
		self::assertSame( '1', SwitchBox::value( array( 'shown' => true ), 'shown' ) );
		self::assertSame( '', SwitchBox::value( array( 'shown' => false ), 'shown' ) );
	}

	/**
	 * A field's name as a save's notices say it: the start of the notice of a field left empty, which names its field
	 * and says to fill it in (the after-fixes review's T-1, D-3629), where the test asked the private reader by
	 * reflection.
	 *
	 * @param string                           $document The document's name.
	 * @param string                           $path     The field's path in it.
	 * @param array<string, array<mixed>|null> $shown    The kit's documents as the tab shows them.
	 */
	private static function named( string $document, string $path, array $shown ): string {
		$said = Refusals::problem(
			array(
				'document' => $document,
				'code'     => DocumentError::Missing->value,
				'path'     => $path,
				'values'   => array(),
			),
			$shown
		);
		self::assertStringEndsWith( ': fill this in.', $said );
		return substr( $said, 0, -strlen( ': fill this in.' ) );
	}
}
