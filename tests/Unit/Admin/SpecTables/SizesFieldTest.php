<?php
/**
 * A maker's chart's sizes as the admin kit's list.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\SizesField;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Front\RangeWords;
use PHPUnit\Framework\TestCase;

/**
 * X-1 (D-1295): the deck range's column says its two ends in the builder's one range pattern, written in `RangeWords` alone.
 * C-58: a figure's choices and a label with its unit are each made in one place, for the kit's columns and the form
 * with no script alike.
 */
final class SizesFieldTest extends TestCase {

	public function test_the_deck_range_is_said_in_the_one_range_pattern_written_in_words_alone(): void {
		$field = SizesField::of( array() )['field']->toArray();
		self::assertSame( RangeWords::of( '%1$s', '%2$s' ), $field['range']['words']['both'] ?? null );
		$root    = dirname( __DIR__, 4 ) . '/';
		$written = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				if ( str_contains( (string) file_get_contents( (string) $file ), "'%1\$s to %2\$s'" ) ) {
					$written[] = substr( (string) $file, strlen( $root ) );
				}
			}
		}
		self::assertSame( array( 'src/Front/RangeWords.php' ), $written, 'the range pattern is written once' );
	}

	public function test_a_figures_choices_and_a_label_with_its_unit_are_each_made_once(): void {
		$columns = array();
		foreach ( SizesField::of( array() )['field']->toArray()['columns'] as $column ) {
			$columns[ $column['id'] ] = $column;
		}
		foreach ( SizesField::drawn() as $key => $drawn ) {
			$choices = SizesField::choices( SpecKey::from( $key ) );
			self::assertSame( $choices, $drawn['choices'], $key );
			if ( array() !== $choices ) {
				$elements = array_column( $columns[ $key ]['elements'] ?? array(), 'label', 'value' );
				self::assertSame( array( '' => 'Not set' ) + $choices, $elements, $key );
			}
		}
		self::assertContains( SpecKey::Baseplate->value, array_keys( SizesField::drawn() ), 'the form with no script draws the figures' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Admin\Labels::field( SpecKey::Baseplate ), SizesField::drawn()[ SpecKey::Baseplate->value ]['label'] ?? null );
		self::assertSame( array( 'new_school' => 'New school', 'old_school' => 'Old school', 'both' => 'Both' ), SizesField::choices( SpecKey::Baseplate ) );
		self::assertSame( array(), SizesField::choices( SpecKey::AxleWidth ) );
		self::assertSame( 'Axle (in)', SizesField::withUnit( 'Axle', SpecKey::AxleWidth ) );
		self::assertSame( 'Deck range (in)', SizesField::of( array() )['field']->toArray()['range']['label'] );
	}
}
