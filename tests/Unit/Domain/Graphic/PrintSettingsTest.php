<?php
/**
 * PrintSettings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every value A3 leaves to the shop or its print supplier is a setting with a safe default (spec: Proof, rights,
 * approval and the print file (A3); D-2194, D-2200).
 */
final class PrintSettingsTest extends TestCase {

	private const DEFAULTS = array(
		'graphic_print_dpi'   => 300,
		'graphic_least_dpi'   => 100,
		'graphic_lead_days'   => 21,
		'graphic_white'       => 'wood',
		'graphic_print_type'  => 'png',
		'graphic_print_bleed' => '0.125',
		'graphic_refusals'    => '',
	);

	// D-2511: the bleed the editor's and the proof's guides draw, in the micrometres a deck is measured in.
	public function test_the_bleed_in_micrometres(): void {
		self::assertSame( 3175, PrintSettings::read( array() )->bleedMicrometres(), 'an eighth of an inch' );
		self::assertSame( 6350, PrintSettings::read( array( 'graphic_print_bleed' => '0.25' ) )->bleedMicrometres() );
		self::assertSame( 2540, PrintSettings::read( array( 'graphic_print_bleed' => '0.1' ) )->bleedMicrometres() );
		self::assertSame( 51, PrintSettings::read( array( 'graphic_print_bleed' => '0.002' ) )->bleedMicrometres(), 'two thousandths, 50.8, rounded up' );
		self::assertSame( 25, PrintSettings::read( array( 'graphic_print_bleed' => '0.001' ) )->bleedMicrometres(), 'a thousandth, 25.4, rounded down' );
		self::assertSame( 0, PrintSettings::read( array( 'graphic_print_bleed' => '0' ) )->bleedMicrometres() );
	}

	public function test_the_defaults_are_the_printers_published_figures(): void {
		$settings = PrintSettings::read( null );
		self::assertSame( self::DEFAULTS, $settings->values );
		self::assertSame( self::DEFAULTS, PrintSettings::read( array() )->values );
		self::assertSame( self::DEFAULTS, PrintSettings::read( 'nothing' )->values );
	}

	public function test_the_ranges_and_choices(): void {
		self::assertSame(
			array(
				'graphic_print_dpi' => array( 150, 600, 300 ),
				'graphic_least_dpi' => array( 50, 200, 100 ),
				'graphic_lead_days' => array( 0, 120, 21 ),
			),
			PrintSettings::WHOLE
		);
		self::assertSame(
			array(
				'graphic_white'      => array( 'wood', 'white' ),
				'graphic_print_type' => array( 'png', 'jpeg' ),
			),
			PrintSettings::CHOICES
		);
		self::assertSame( array( 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals' ), PrintSettings::keys() );
		self::assertSame( 500, PrintSettings::BLEED_MOST );
		self::assertSame( 10, PrintSettings::REASONS_MOST );
		self::assertSame( 200, PrintSettings::REASON_LONGEST );
	}

	public function test_each_stored_right_is_kept_and_each_stored_wrong_reads_as_its_default(): void {
		$kept = PrintSettings::read(
			array(
				'graphic_print_dpi'    => 600,
				'graphic_least_dpi'    => 150,
				'graphic_lead_days'    => 0,
				'graphic_white'        => 'white',
				'graphic_print_type'   => 'jpeg',
				'graphic_print_colour' => 'cmyk',
				'graphic_print_bleed'  => '.5',
				'graphic_refusals'     => "One\nTwo",
			)
		);
		// sRGB only (D-2491, D-2503): a colour stored before it was taken out is not read.
		self::assertSame(
			array(
				'graphic_print_dpi'   => 600,
				'graphic_least_dpi'   => 150,
				'graphic_lead_days'   => 0,
				'graphic_white'       => 'white',
				'graphic_print_type'  => 'jpeg',
				'graphic_print_bleed' => '.5',
				'graphic_refusals'    => "One\nTwo",
			),
			$kept->values
		);
		$wrong = PrintSettings::read(
			array(
				'graphic_print_dpi'    => 149,
				'graphic_least_dpi'    => 201,
				'graphic_lead_days'    => '5',
				'graphic_white'        => 'grey',
				'graphic_print_type'   => 1,
				'graphic_print_colour' => 'CMYK',
				'graphic_print_bleed'  => 0.125,
				'graphic_refusals'     => array( 'One' ),
			)
		);
		self::assertSame( self::DEFAULTS, $wrong->values );
		self::assertFalse( method_exists( PrintSettings::class, 'cmyk' ), 'sRGB only (D-2503)' );
		self::assertFalse( defined( PrintSettings::class . '::COLOUR_KEY' ) );
		self::assertSame( 21, PrintSettings::read( array( 'graphic_lead_days' => 121 ) )->values['graphic_lead_days'], 'past the most is the default' );
		self::assertSame( '0.125', PrintSettings::read( array( 'graphic_print_bleed' => '0.6' ) )->values['graphic_print_bleed'] );
		self::assertSame( '', PrintSettings::read( array( 'graphic_refusals' => str_repeat( "x\n", 11 ) ) )->values['graphic_refusals'] );
	}

	/**
	 * @return array<string, array{string, bool}>
	 */
	public static function bleeds(): array {
		return array(
			'1/8 in'          => array( '0.125', true ),
			'no leading zero' => array( '.125', true ),
			'none'            => array( '0', true ),
			'one decimal'     => array( '0.2', true ),
			'two decimals'    => array( '0.25', true ),
			'a thousandth'    => array( '0.001', true ),
			'the most'        => array( '0.5', true ),
			'past the most'   => array( '0.501', false ),
			'tenths past'     => array( '0.6', false ),
			'a whole inch'    => array( '1', false ),
			'four decimals'   => array( '0.1250', false ),
			'empty'           => array( '', false ),
			'a point alone'   => array( '.', false ),
			'two digits'      => array( '00.1', false ),
			'a fraction'      => array( '1/8', false ),
			'a unit'          => array( '0.125in', false ),
			'a sign'          => array( '-0.1', false ),
		);
	}

	#[DataProvider( 'bleeds' )]
	public function test_the_bleed_is_inches_to_three_decimals_up_to_half_an_inch( string $typed, bool $taken ): void {
		$sent = PrintSettings::sent( array( 'graphic_print_bleed' => $typed ), PrintSettings::read( null ) );
		self::assertSame( $taken, PrintSettings::read( array( 'graphic_print_bleed' => $typed ) )->values['graphic_print_bleed'] === $typed, 'read as stored' );
		if ( ! $taken ) {
			self::assertNull( $sent['settings'] );
			self::assertSame( array( 'graphic_print_bleed' => 'graphic_print_bleed_invalid' ), $sent['wrong'] );
			return;
		}
		self::assertSame( array(), $sent['wrong'] );
		self::assertSame( $typed, $sent['settings']?->values['graphic_print_bleed'] );
	}

	public function test_a_comma_is_a_decimal_point_and_spaces_round_it_go(): void {
		$sent = PrintSettings::sent( array( 'graphic_print_bleed' => ' 0,25 ' ), PrintSettings::read( null ) );
		self::assertSame( '0.25', $sent['settings']?->values['graphic_print_bleed'] );
	}

	public function test_what_is_sent_right_is_taken_and_what_is_not_sent_keeps_the_stored(): void {
		$stored = PrintSettings::read( array( 'graphic_print_dpi' => 600 ) );
		$sent   = PrintSettings::sent(
			array(
				'graphic_lead_days'    => '0',
				'graphic_white'        => 'white',
				'graphic_print_type'   => 'jpeg',
				'graphic_print_colour' => 'cmyk',
				'graphic_refusals'     => "\r\n  It uses a logo you don't own.\r\n\r\nIt is too soft.  \n",
			),
			$stored
		);
		self::assertSame( array(), $sent['wrong'] );
		$settings = $sent['settings'];
		self::assertNotNull( $settings );
		self::assertSame( 600, $settings->values['graphic_print_dpi'], 'not sent, kept' );
		self::assertSame( 0, $settings->values['graphic_lead_days'] );
		self::assertSame( 'white', $settings->values['graphic_white'] );
		self::assertSame( "It uses a logo you don't own.\nIt is too soft.", $settings->values['graphic_refusals'], 'one a line, the blank line between not kept (ALL-R-9, D-3025)' );
		self::assertArrayNotHasKey( 'graphic_print_colour', $settings->values, 'sRGB only: a colour sent is no setting (D-2503)' );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function wrongs(): array {
		return array(
			'dpi under the least'  => array( 'graphic_print_dpi', '149' ),
			'dpi over the most'    => array( 'graphic_print_dpi', '601' ),
			'dpi not digits'       => array( 'graphic_print_dpi', '300 dpi' ),
			'dpi too many digits'  => array( 'graphic_print_dpi', '000300' ),
			'dpi a decimal'        => array( 'graphic_print_dpi', '300.5' ),
			'days over the most'   => array( 'graphic_lead_days', '121' ),
			'days empty'           => array( 'graphic_lead_days', '' ),
			'a white not offered'  => array( 'graphic_white', 'clear' ),
			'a type not offered'   => array( 'graphic_print_type', 'tiff' ),
			'eleven reasons'       => array( 'graphic_refusals', implode( "\n", array_fill( 0, 11, 'A reason' ) ) ),
			'a reason too long'    => array( 'graphic_refusals', str_repeat( 'é', 201 ) ),
		);
	}

	#[DataProvider( 'wrongs' )]
	public function test_one_sent_wrong_is_named_and_nothing_is_taken( string $key, string $typed ): void {
		// A setting sent right beside it is not taken either.
		$sent = PrintSettings::sent( array( $key => $typed ) + array( 'graphic_lead_days' => '3' ), PrintSettings::read( null ) );
		self::assertNull( $sent['settings'] );
		self::assertSame( array( $key => $key . '_invalid' ), $sent['wrong'] );
	}

	public function test_the_limits_themselves_are_taken(): void {
		$sent = PrintSettings::sent(
			array(
				'graphic_print_dpi' => '150',
				'graphic_lead_days' => '120',
				'graphic_refusals'  => implode( "\n", array_fill( 0, 10, str_repeat( 'é', 200 ) ) ),
			),
			PrintSettings::read( null )
		);
		self::assertSame( array(), $sent['wrong'] );
		self::assertSame( 150, $sent['settings']?->values['graphic_print_dpi'] );
		self::assertSame( 120, $sent['settings']?->values['graphic_lead_days'] );
		self::assertSame( 600, PrintSettings::sent( array( 'graphic_print_dpi' => '00600' ), PrintSettings::read( null ) )['settings']?->values['graphic_print_dpi'] );
	}

	public function test_blank_lines_and_the_spaces_round_a_reason_do_not_count(): void {
		$padded = PrintSettings::sent( array( 'graphic_refusals' => "First\n   " . str_repeat( 'é', 200 ) . "\t\nLast" ), PrintSettings::read( null ) );
		self::assertSame( array(), $padded['wrong'], 'a reason is measured without the spaces round it' );
		$spaced = PrintSettings::sent( array( 'graphic_refusals' => implode( "\n\n", array_fill( 0, 10, 'A reason' ) ) ), PrintSettings::read( null ) );
		self::assertSame( array(), $spaced['wrong'], 'ten reasons with blank lines between are ten' );
	}

	// The release audit's ALL-R-3 and ALL-R-9 (D-3025): what is stored is the reasons one a line, so its length is at
	// most the most lines, each the longest, and the breaks between them, which the schema's `maxLength` is.
	public function test_the_reasons_are_stored_one_a_line_without_blank_lines_or_the_spaces_round_them(): void {
		$stored = static fn( string $typed ): mixed => PrintSettings::sent( array( 'graphic_refusals' => $typed ), PrintSettings::read( null ) )['settings']?->values['graphic_refusals'];
		self::assertSame( "First\nSecond\nLast", $stored( "  First \r\n\r\n\t Second\n\n\n  Last\n\n" ) );
		self::assertSame( 'Too soft', $stored( "Too\r soft" ), 'a carriage return inside a line is taken out, as before the lines were joined' );
		self::assertSame( '', $stored( " \n\t\n" ) );
		$reason  = str_repeat( 'é', PrintSettings::REASON_LONGEST );
		$longest = $stored( implode( "\n \n", array_fill( 0, PrintSettings::REASONS_MOST, ' ' . $reason . ' ' ) ) );
		self::assertSame( PrintSettings::REASONS_MOST * PrintSettings::REASON_LONGEST + PrintSettings::REASONS_MOST - 1, mb_strlen( (string) $longest ) );
		self::assertSame( array_fill( 0, PrintSettings::REASONS_MOST, $reason ), PrintSettings::read( array( 'graphic_refusals' => $longest ) )->reasons() );
	}

	public function test_a_key_of_another_setting_is_left_alone(): void {
		$sent = PrintSettings::sent( array( 'graphic_megabytes' => '5' ), PrintSettings::read( null ) );
		self::assertSame( self::DEFAULTS, $sent['settings']?->values );
	}

	public function test_each_setting_read_as_the_print_file_and_the_proof_use_it(): void {
		$defaults = PrintSettings::read( null );
		self::assertSame(
			array( 300, 125, 'png', array(), false, 21 ),
			array( $defaults->dpi(), $defaults->bleed(), $defaults->type(), $defaults->reasons(), $defaults->whitePrints(), $defaults->leadDays() )
		);
		$set = PrintSettings::read(
			array(
				'graphic_print_dpi'    => 600,
				'graphic_print_bleed'  => '.5',
				'graphic_print_type'   => 'jpeg',
				'graphic_print_colour' => 'cmyk',
				'graphic_refusals'     => "One\n\n  Two  ",
				'graphic_white'        => 'white',
				'graphic_lead_days'    => 0,
			)
		);
		self::assertSame(
			array( 600, 500, 'jpeg', array( 'One', 'Two' ), true, 0 ),
			array( $set->dpi(), $set->bleed(), $set->type(), $set->reasons(), $set->whitePrints(), $set->leadDays() )
		);
		self::assertSame( 0, PrintSettings::read( array( 'graphic_print_bleed' => '0' ) )->bleed() );
		self::assertSame( 20, PrintSettings::read( array( 'graphic_print_bleed' => '.02' ) )->bleed(), 'two decimals are hundredths' );
	}

	public function test_blank_lines_alone_are_no_reasons(): void {
		$sent = PrintSettings::sent( array( 'graphic_refusals' => " \n " ), PrintSettings::read( array( 'graphic_refusals' => 'Old' ) ) );
		self::assertSame( '', $sent['settings']?->values['graphic_refusals'] );
	}

	/**
	 * The 1.13.0 release audit's DOM-10 (D-3877): a reason is counted as the domain counts text, by a pattern
	 * (`Spec\TextLength`), so text that is not UTF-8 is never short enough, as a kit's or a chart's is not. mbstring
	 * counted each stray byte as a character and took it.
	 */
	public function test_a_reason_that_is_not_utf_8_is_refused_sent_or_stored(): void {
		$broken = "Too dark \xff\xfe to print";
		self::assertSame( array( 'graphic_refusals' => 'graphic_refusals_invalid' ), PrintSettings::sent( array( 'graphic_refusals' => $broken ), PrintSettings::read( null ) )['wrong'] );
		self::assertSame( array(), PrintSettings::read( array( 'graphic_refusals' => $broken ) )->reasons(), 'stored, it reads as the plugin\'s own' );
		self::assertSame( array(), PrintSettings::sent( array( 'graphic_refusals' => str_repeat( 'é', PrintSettings::REASON_LONGEST ) ), PrintSettings::read( null ) )['wrong'], 'the longest in characters, not bytes' );
		self::assertSame( array( 'graphic_refusals' => 'graphic_refusals_invalid' ), PrintSettings::sent( array( 'graphic_refusals' => str_repeat( 'é', PrintSettings::REASON_LONGEST + 1 ) ), PrintSettings::read( null ) )['wrong'], 'one more is too long' );
	}
}
