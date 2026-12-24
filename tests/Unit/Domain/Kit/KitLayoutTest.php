<?php
/**
 * KitLayout.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitLayout;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Spec (configurator): Settings (D-255): the kit's Layout, in `_cbuild_layout`: the stage's side and the board's size
 * on a desktop, and which search the steps use. A kit with none is laid out with the defaults.
 */
final class KitLayoutTest extends TestCase {

	public function test_a_kit_with_no_layout_has_the_defaults(): void {
		$layout = KitLayout::fromDocument( null );
		self::assertSame( array( 'left', 'large', 'creative_search', 'playful' ), array( $layout->stageSide, $layout->boardSize, $layout->search, $layout->motion ) );
		$kit = KitDocuments::kit();
		self::assertEquals( $layout, $kit->layout, 'and so does a kit saved before 1.0.0' );
	}

	public function test_a_layout_names_its_choices_and_leaves_the_rest_as_they_are(): void {
		$layout = KitLayout::fromDocument(
			array(
				'schema_version' => 1,
				'stage_side'     => 'right',
				'board_size'     => 'balanced',
			)
		);
		self::assertSame( array( 'right', 'balanced', 'creative_search' ), array( $layout->stageSide, $layout->boardSize, $layout->search ) );
		self::assertSame( 'own', KitLayout::fromDocument( array( 'schema_version' => 1, 'search' => 'own' ) )->search );
		// Milestone 11: Motion, playful unless the kit says subtle. A layout saved by 1.0.0 has none, so it is playful.
		self::assertSame( 'subtle', KitLayout::fromDocument( array( 'schema_version' => 1, 'motion' => 'subtle' ) )->motion );
		self::assertSame( 'playful', KitLayout::fromDocument( array( 'schema_version' => 1, 'stage_side' => 'right' ) )->motion );
		$kit = KitDocuments::kit( layout: array( 'schema_version' => 1, 'stage_side' => 'right' ) );
		self::assertSame( 'right', $kit->layout->stageSide );
	}

	// #104 (R1): Show ready builds, on unless the kit says off. A kit saved before 1.1.0 has no key, so its ready
	// builds show as they did.
	public function test_ready_builds_show_unless_the_kit_turns_them_off(): void {
		self::assertTrue( KitLayout::fromDocument( null )->showPresets, 'a kit with no layout' );
		self::assertTrue( KitLayout::fromDocument( array( 'schema_version' => 1, 'motion' => 'subtle' ) )->showPresets, 'a layout saved before 1.1.0' );
		self::assertTrue( KitLayout::fromDocument( array( 'schema_version' => 1, 'show_presets' => true ) )->showPresets );
		self::assertFalse( KitLayout::fromDocument( array( 'schema_version' => 1, 'show_presets' => false ) )->showPresets );
		$kit = KitDocuments::kit( layout: array( 'schema_version' => 1, 'show_presets' => false ) );
		self::assertFalse( $kit->layout->showPresets );
	}

	/**
	 * @return iterable<string, array{mixed, string}>
	 */
	public static function refused(): iterable {
		yield 'no version' => array( array( 'stage_side' => 'left' ), 'document_unknown_version' );
		yield 'another version' => array( array( 'schema_version' => 2 ), 'document_unknown_version' );
		yield 'a side that is none' => array( array( 'schema_version' => 1, 'stage_side' => 'top' ), 'document_out_of_range' );
		yield 'a size that is none' => array( array( 'schema_version' => 1, 'board_size' => 'huge' ), 'document_out_of_range' );
		yield 'a search that is none' => array( array( 'schema_version' => 1, 'search' => 'google' ), 'document_out_of_range' );
		yield 'a motion that is none' => array( array( 'schema_version' => 1, 'motion' => 'wild' ), 'document_out_of_range' );
		yield 'a side that is no text' => array( array( 'schema_version' => 1, 'stage_side' => 1 ), 'document_wrong_type' );
		yield 'ready builds shown as text' => array( array( 'schema_version' => 1, 'show_presets' => 'yes' ), 'document_wrong_type' );
	}

	#[DataProvider( 'refused' )]
	public function test_a_layout_with_a_choice_it_does_not_have_is_refused( mixed $document, string $code ): void {
		try {
			KitLayout::fromDocument( $document );
			self::fail( 'refused' );
		} catch ( InvalidDocument $refused ) {
			self::assertSame( $code, $refused->reason->value );
		}
	}

	/**
	 * A kit with no layout stored reads as an empty layout of the version, each choice's first, so a choice's order
	 * changed in one place changes both; the null branch named each enum's case by hand (the 1.14.0 audit's DOM-16, as
	 * `KitSettings` ended in S1-14). They agree today, so the equality guards a reorder and the structural half fails.
	 */
	public function test_no_layout_reads_as_an_empty_layout_of_the_version(): void {
		self::assertEquals( KitLayout::fromDocument( array( 'schema_version' => Fields::VERSION ) ), KitLayout::fromDocument( null ) );
		self::assertStringNotContainsString( 'StageSide::Left', SourceCode::code( 'src/Domain/Kit/KitLayout.php' ) );
	}
}
