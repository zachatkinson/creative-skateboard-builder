<?php
/**
 * The Build tab's notices for a settings field refused alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Refusals;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;

/**
 * D-385: a settings field the editor refuses alone gets a notice of its own. Each field it may refuse alone names
 * itself, and a field it never refuses alone falls back on the sentence for the whole settings, which is true of any.
 */
final class BuildTabNoticesTest extends TestCase {

	public function test_each_field_refused_alone_has_a_sentence_of_its_own_and_any_other_the_whole_settings(): void {
		$fields = ( new ReflectionClassConstant( \CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsAcceptance::class, 'OWN_FIELDS' ) )->getValue();
		self::assertIsArray( $fields );
		$whole = self::call( 'refused', Codes::SETTINGS );
		self::assertSame( $whole, self::call( 'refusedField', 'start_button' ), 'a field never refused alone: the whole settings' );
		self::assertSame( $whole, self::call( 'refusedField', '' ), 'and a problem that is no one field\'s' );

		$sentences = array();
		foreach ( $fields as $field ) {
			self::assertIsString( $field );
			$sentences[ $field ] = self::call( 'refusedField', $field );
			self::assertNotSame( $whole, $sentences[ $field ], $field . ': its own sentence, not the whole settings\'' );
		}
		self::assertSame( $sentences, array_unique( $sentences ), 'no two fields share a sentence' );
		self::assertSame( 'The kit\'s assembly time in business days was not saved. The Build tab shows it as you typed it, with what to put right.', $sentences['lead_days'] ?? null );
	}

	/**
	 * ALL-B-2 (D-2390): a problem that is no one field's refuses the whole settings document, so its notice names every
	 * card and field the document holds, not the four it held in 1.6.0. An owner who changed a feature switch or a 3D
	 * control must not read that only four things went unsaved.
	 */
	public function test_the_whole_settings_refused_names_every_card_and_field_the_document_holds(): void {
		self::assertSame(
			'Nothing on the kit\'s Layout and 3D view cards was saved, nor its width guide, wheel guide, slots\' questions or assembly time in business days. The Build tab shows them as you chose them, with what to put right.',
			self::call( 'refused', Codes::SETTINGS )
		);
	}

	/**
	 * One of the tab's sentences, through its public method (the after-fixes review's T-1, D-3629: both are public, and
	 * the test asked them by reflection).
	 *
	 * @param string $method The sentence's method.
	 * @param string $key    Its document or field.
	 */
	private static function call( string $method, string $key ): string {
		return 'refused' === $method ? Refusals::refused( $key ) : Refusals::refusedField( $key );
	}
}
