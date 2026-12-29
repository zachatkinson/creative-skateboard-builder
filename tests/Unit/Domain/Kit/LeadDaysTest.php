<?php
/**
 * LeadDays.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\LeadDays;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * #142: the kit's assembly time in business days, "2" or "2-4", 0 to 60. It is read as an owner types it, "2-4",
 * "2 - 4" or "2–4", and kept as "2-4", the form Creative Checkout's "Delivery time (business days)" has.
 */
final class LeadDaysTest extends TestCase {

	/**
	 * @return iterable<string, array{string, int, int, string}>
	 */
	public static function accepted(): iterable {
		yield 'a day count' => array( '2', 2, 2, '2' );
		yield 'a range' => array( '2-4', 2, 4, '2-4' );
		yield 'a range spaced' => array( '2 - 4', 2, 4, '2-4' );
		yield 'a range with an en dash' => array( '2–4', 2, 4, '2-4' );
		yield 'spaces around' => array( '  3  ', 3, 3, '3' );
		// A browser can send a no-break space, which PHP's own number reading does not pass over.
		yield 'a no-break space before' => array( "\u{00A0}3", 3, 3, '3' );
		yield 'a no-break space in a range' => array( "\u{00A0}2\u{00A0}-\u{00A0}4", 2, 4, '2-4' );
		yield 'none' => array( '0', 0, 0, '0' );
		yield 'the most' => array( '60', 60, 60, '60' );
		yield 'the whole range' => array( '0-60', 0, 60, '0-60' );
		yield 'a range of one day is that day' => array( '5-5', 5, 5, '5' );
		yield 'a zero in front' => array( '02-04', 2, 4, '2-4' );
		// Any script's decimal digits are read as the digits they are, and kept in ASCII for a plugin to count: an
		// owner typing right to left, or with a full-width keyboard, means the same days.
		yield 'Arabic-Indic digits' => array( '٢-٤', 2, 4, '2-4' );
		yield 'an Arabic-Indic digit alone' => array( '٥', 5, 5, '5' );
		yield 'Extended Arabic-Indic digits' => array( '۱۲', 12, 12, '12' );
		yield 'full-width digits' => array( '２-４', 2, 4, '2-4' );
		yield 'Devanagari digits' => array( '०-९', 0, 9, '0-9' );
		yield 'digits beyond the first plane' => array( "\u{1D7D0}\u{1D7CE}", 20, 20, '20' );
		// Five sets of ten run unbroken from U+1D7CE: the last is a nine, not the fiftieth.
		yield 'the last of five sets of digits in a row' => array( "\u{1D7FF}", 9, 9, '9' );
		yield 'digits of two scripts' => array( '1٢-1３', 12, 13, '12-13' );
	}

	#[DataProvider( 'accepted' )]
	public function test_each_form_an_owner_types_is_read_and_kept_as_one( string $typed, int $from, int $to, string $kept ): void {
		$days = LeadDays::read( $typed );
		self::assertSame( array( $from, $to ), array( $days->from, $days->to ) );
		self::assertSame( $kept, $days->stored() );
		self::assertEquals( $days, LeadDays::read( $days->stored() ), 'and what is kept reads the same' );
	}

	/**
	 * @return iterable<string, array{string, DocumentError}>
	 */
	public static function refused(): iterable {
		yield 'one day too many' => array( '61', DocumentError::OutOfRange );
		yield 'a range that ends past 60' => array( '2-61', DocumentError::OutOfRange );
		yield 'a range that starts past 60' => array( '61-70', DocumentError::OutOfRange );
		yield 'a count no int holds' => array( '99999999999999999999', DocumentError::OutOfRange );
		yield 'the most first' => array( '4-2', DocumentError::OutOfOrder );
		yield 'nothing' => array( '', DocumentError::BadMeasure );
		yield 'spaces' => array( '   ', DocumentError::BadMeasure );
		yield 'words' => array( 'two days', DocumentError::BadMeasure );
		yield 'a unit after' => array( '2 days', DocumentError::BadMeasure );
		yield 'a fraction' => array( '2.5', DocumentError::BadMeasure );
		yield 'a decimal comma' => array( '2,5', DocumentError::BadMeasure );
		yield 'a minus' => array( '-2', DocumentError::BadMeasure );
		yield 'a range with no end' => array( '2-', DocumentError::BadMeasure );
		yield 'a range with no start' => array( '- 4', DocumentError::BadMeasure );
		// A word between is one language's: the French "2 à 4" was refused while the English "2 to 4" was read (D-389).
		yield 'a range in English words' => array( '2 to 4', DocumentError::BadMeasure );
		yield 'in English words, capitalised' => array( '2 TO 4', DocumentError::BadMeasure );
		yield 'a range in French words' => array( '2 à 4', DocumentError::BadMeasure );
		yield 'three numbers' => array( '2-4-6', DocumentError::BadMeasure );
		yield 'an em dash' => array( '2—4', DocumentError::BadMeasure );
		yield 'a line after' => array( "2\n", DocumentError::BadMeasure );
		yield 'Arabic-Indic digits past 60' => array( '٦١', DocumentError::OutOfRange );
		yield 'full-width digits, the most first' => array( '４-２', DocumentError::OutOfOrder );
		// A number that is not a decimal digit is no count: a superscript two or a Roman numeral.
		yield 'a superscript' => array( "\u{00B2}", DocumentError::BadMeasure );
		yield 'a Roman numeral' => array( "\u{2163}", DocumentError::BadMeasure );
		yield 'bytes that are not UTF-8' => array( "\xFF2", DocumentError::BadMeasure );
	}

	#[DataProvider( 'refused' )]
	public function test_what_is_not_business_days_from_0_to_60_is_refused_with_its_code( string $typed, DocumentError $reason ): void {
		try {
			LeadDays::read( $typed );
			self::fail( 'read: ' . $typed );
		} catch ( InvalidDocument $refused ) {
			self::assertSame( $reason, $refused->reason );
			self::assertSame( 'lead_days', $refused->path, 'named at its field' );
		}
	}

	// What a document keeps is "2" or "2-4" alone, as its schema says; typed forms are for the Build tab to read.
	public function test_a_document_keeps_the_days_in_one_form_alone(): void {
		self::assertSame( '2-4', LeadDays::kept( '2-4' )->stored() );
		self::assertSame( '0', LeadDays::kept( '0' )->stored() );
		foreach ( array( '2 to 4', '2 - 4', '2–4', ' 2', '02', '3-3' ) as $other ) {
			try {
				LeadDays::kept( $other, 'settings.lead_days' );
				self::fail( 'kept: ' . $other );
			} catch ( InvalidDocument $refused ) {
				self::assertSame( array( DocumentError::BadMeasure, 'settings.lead_days' ), array( $refused->reason, $refused->path ), $other );
			}
		}
		try {
			LeadDays::kept( '61' );
			self::fail( 'kept: 61' );
		} catch ( InvalidDocument $refused ) {
			self::assertSame( array( DocumentError::OutOfRange, 'lead_days' ), array( $refused->reason, $refused->path ), 'past 60, as typed' );
		}
	}

	public function test_a_refusal_is_named_at_the_path_given(): void {
		try {
			LeadDays::read( '61', 'settings.lead_days' );
			self::fail( 'read: 61' );
		} catch ( InvalidDocument $refused ) {
			self::assertSame( 'settings.lead_days', $refused->path );
			self::assertSame( 'document_out_of_range', $refused->getMessage() );
		}
	}

	// The 1.14.0 audit's TDOM-D2: value() works each digit out from its UTF-8 bytes, and the cases above pin six scripts
	// of about seventy. Every code point ICU names a decimal digit, and PCRE reads as \p{Nd} as LeadDays does, is read as
	// the digit ICU says it is. Without intl it is skipped; a digit only one of the two libraries knows is not read here.
	public function test_every_decimal_digit_of_every_script_is_read_as_its_value(): void {
		if ( ! class_exists( \IntlChar::class ) ) {
			self::markTestSkipped( 'intl is not loaded' );
		}
		$read = 0;
		$said = array();
		\IntlChar::enumCharTypes(
			static function ( int $start, int $limit, int $type ) use ( &$read, &$said ): void {
				if ( \IntlChar::CHAR_CATEGORY_DECIMAL_DIGIT_NUMBER !== $type ) {
					return;
				}
				for ( $point = $start; $point < $limit; ++$point ) {
					$digit = (string) \IntlChar::chr( $point );
					if ( 1 !== preg_match( '/\A\p{Nd}\z/u', $digit ) ) {
						continue;
					}
					++$read;
					$days = LeadDays::read( $digit );
					if ( array( \IntlChar::charDigitValue( $point ), (string) \IntlChar::charDigitValue( $point ) ) !== array( $days->from, $days->stored() ) ) {
						$said[] = sprintf( 'U+%04X read as %d', $point, $days->from );
					}
				}
			}
		);
		self::assertSame( array(), $said );
		self::assertGreaterThan( 600, $read, 'every script\'s digits, not a few' );
	}
}
