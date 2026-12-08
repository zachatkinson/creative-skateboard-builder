<?php
/**
 * The kit's document names, tied across the layers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitLayout;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Motion;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShelfSearch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\StageSide;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\LayoutDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsDocument;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * S2-27 (the 1.6.0 audit, D-1174): the editor's document names, the meta keys the kit is stored under and the
 * schemas each document is held to name the same seven documents, so a new one cannot be added to one of them alone.
 */
final class DocumentKeysTest extends TestCase {

	public function test_the_editors_documents_are_the_stored_documents_and_the_schemas(): void {
		$editor = array( Codes::SLOTS, Codes::RULES, Codes::PRESETS, Codes::ASSEMBLY, Codes::PICTURE, Codes::LAYOUT, Codes::SETTINGS );
		self::assertSame( array_keys( Options::kitDocumentNames() ), $editor, 'the meta keys, by the editor\'s names, in order' );

		$schemas = array();
		foreach ( (array) glob( dirname( __DIR__, 4 ) . '/schema/kit-*.json' ) as $file ) {
			$schemas[] = substr( basename( (string) $file, '.json' ), 4 );
		}
		sort( $schemas );
		$sorted = $editor;
		sort( $sorted );
		self::assertSame( $sorted, $schemas, 'a schema for each document, and no other' );
	}

	public function test_every_constant_naming_a_document_is_one_of_the_seven(): void {
		$names = array_keys( Options::kitDocumentNames() );
		foreach ( ( new ReflectionClass( Codes::class ) )->getReflectionConstants() as $constant ) {
			$value = $constant->getValue();
			if ( is_string( $value ) && in_array( $constant->getName(), array( 'SLOTS', 'RULES', 'PRESETS', 'ASSEMBLY', 'PICTURE', 'LAYOUT', 'SETTINGS' ), true ) ) {
				self::assertContains( $value, $names, $constant->getName() );
			}
		}
	}

	/**
	 * The 1.9.0 release audit's COH-A3 (D-2335): each switch the editor writes is the one the kit reads, so a box
	 * unticked on the tab is off in the builder, and ticked is on.
	 */
	public function test_each_switch_the_settings_writer_stores_is_the_one_the_reader_reads(): void {
		$read = static function ( string $box ): array {
			// Show "Build a complete with this deck" is a checkbox: unticked, it is not sent.
			$sent     = array_fill_keys( SettingsKeys::BOXES, $box ) + ( '1' === $box ? array( SettingsKeys::START_BUTTON => '1' ) : array() );
			$settings = KitSettings::fromDocument( SettingsDocument::from( $sent, null, '.' ) );
			return array( $settings->startButton, $settings->swaps, $settings->guided, $settings->cardPicks, $settings->cardRatings, $settings->view3d, $settings->tricks, $settings->ar, $settings->saves, $settings->shares );
		};
		self::assertSame( array_fill( 0, 10, false ), $read( '0' ) );
		self::assertSame( array_fill( 0, 10, true ), $read( '1' ) );
	}

	/**
	 * COH-A3 (D-2335): each layout choice the editor writes is the one the kit reads.
	 */
	public function test_each_layout_choice_the_writer_stores_is_the_one_the_reader_reads(): void {
		$layout = KitLayout::fromDocument(
			LayoutDocument::from(
				array(
					'stage_side' => StageSide::Right->value,
					'board_size' => BoardSize::Balanced->value,
					'search'     => ShelfSearch::Own->value,
					'motion'     => Motion::Subtle->value,
				)
			)
		);
		self::assertSame( array( StageSide::Right->value, BoardSize::Balanced->value, ShelfSearch::Own->value, Motion::Subtle->value, false ), array_values( (array) $layout ) );
	}

	/**
	 * The 1.9.0 release audit's COH-A2 (D-2335): the kit reads each choice its enum has, so a case added to one is
	 * read without a list to update beside it.
	 */
	public function test_the_kit_reads_each_case_of_who_decides_assembly_and_the_boards_view(): void {
		foreach ( AssemblyChoice::cases() as $choice ) {
			self::assertSame( $choice, KitSettings::fromDocument( array( 'schema_version' => 1, 'assembly' => $choice->value ) )->assembly );
		}
		foreach ( BoardView::cases() as $board ) {
			self::assertSame( $board, KitSettings::fromDocument( array( 'schema_version' => 1, 'board_view' => $board->value ) )->board, $board->value );
		}
	}
}
