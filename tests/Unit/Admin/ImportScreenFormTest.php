<?php
/**
 * The import's file form, as the admin kit reads it after a refused file.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use PHPUnit\Framework\TestCase;

/**
 * #202 F3: a refused file comes back as the kit's refusal on the file field, so its summary is printed and takes focus
 * as every other screen's does, and "Match parts by" keeps what was sent.
 */
final class ImportScreenFormTest extends TestCase {

	public function test_a_refused_file_is_the_kits_refusal_on_the_file_and_keeps_what_parts_are_matched_by(): void {
		$form   = ImportScreen::form( 'sku', 'Choose a CSV file first.' );
		$fields = array_column( $form->toArray()['fields'], null, 'id' );
		self::assertSame( 'sku', $fields['key']['value'] ?? null, 'the choice that was sent is kept' );
		self::assertSame( array( 'file' => 'Choose a CSV file first.' ), $form->toArray()['errors'] );
		self::assertSame(
			array(
				array(
					'id'      => 'file',
					'label'   => 'CSV file, 2 MB and 5,000 rows at most',
					'message' => 'Choose a CSV file first.',
				),
			),
			$form->refusals()
		);
		// With no script, the summary's link goes to the file's own input, not the part around it.
		self::assertSame( 'cbuild-file', $form->control( 'file' ) );
		self::assertSame( 'cbuild-file-field', $fields['file']['drawn'] ?? null, 'the kit still moves the whole part into the card' );
	}

	public function test_a_clean_form_matches_by_id_and_refuses_nothing(): void {
		$form = ImportScreen::form();
		self::assertSame( array(), $form->toArray()['errors'] );
		self::assertSame( 'id', array_column( $form->toArray()['fields'], 'value', 'id' )['key'] ?? null );
		self::assertSame( 'id', array_column( ImportScreen::form( 'anything' )->toArray()['fields'], 'value', 'id' )['key'] ?? null, 'an unknown choice is matched by ID, as the import reads it' );
	}
}
