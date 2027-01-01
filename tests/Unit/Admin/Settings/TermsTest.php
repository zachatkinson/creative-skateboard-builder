<?php
/**
 * The shop's terms, described once for the Settings tab's two forms.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyFields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyShown;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\CardSummaries;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TermField;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Admin\Settings\GraphicTermFields;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use PHPUnit\Framework\TestCase;

/**
 * C-39: which card holds which term is said in Cards alone, and Terms describes each term once, in the cards' order.
 * C-41: Terms describes; reading the stored terms back as the fields show them is the page's (SettingsPage::terms()).
 */
final class TermsTest extends TestCase {

	public function test_each_term_is_described_once_in_the_order_its_card_holds_it(): void {
		$held = array_merge( ...array_values( array_map( static fn( array $card ): array => $card['terms'], Cards::all() ) ) );
		self::assertSame( $held, array_keys( Terms::described() ) );
		self::assertSame( array( 'discount', 'coupons', 'recommended', 'default_on', 'fee', 'lead_time', 'returns_notice', 'switch_start_button', 'switch_swaps', 'switch_guide', 'switch_picks', 'switch_ratings', 'switch_board_view', 'switch_tricks', 'switch_view_graphic', 'switch_ar', 'switch_save_build', 'switch_build_link', 'switch_own_graphic', 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_space_margin', 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals', 'rate', 'header' ), $held );
		self::assertSame( 'Build discount (%)', Terms::described()['discount']['label'] );
		self::assertSame( 'Trusted proxy header', Terms::described()['header']['label'] );
		self::assertSame( 'checkbox', Terms::described()['default_on']['type'] );
		self::assertSame( 'textarea', Terms::described()['returns_notice']['type'] );
	}

	public function test_each_graphics_setting_is_a_whole_number_in_its_range_with_its_unit(): void {
		$described = Terms::described();
		self::assertSame(
			array(
				'label' => 'Largest file',
				'type'  => 'text',
				'note'  => 'A file larger than this is refused before it is read. A whole number from 1 to 50.',
				'help'  => 'A file larger than this is refused before it is read.',
				'max'   => 2,
				'min'   => 1,
				'most'  => 50,
				'mode'  => 'numeric',
				'unit'  => 'MB',
			),
			$described['graphic_megabytes']
		);
		self::assertSame( array( 'MP', '', 'days', 'days' ), array( $described['graphic_megapixels']['unit'], $described['graphic_count']['unit'], $described['graphic_unordered_days']['unit'], $described['graphic_ordered_days']['unit'] ) );
		self::assertSame( array( 3, 4 ), array( $described['graphic_unordered_days']['max'], $described['graphic_ordered_days']['max'] ) );
		self::assertSame( 'Days an ordered graphic is kept', $described['graphic_ordered_days']['label'] );
		self::assertStringEndsWith( 'A whole number from 1 to 3,650.', $described['graphic_ordered_days']['note'] );
		// ALL-B-3 (D-2394): a limit over 999 is written as the language writes numbers, 3,650 and 6,000.
		// From 1.14.0 every note says its range after its sentence, from one pattern (the audit's ADM-403).
		self::assertSame( 'An address that asks more often is told to wait until its minute ends. A whole number from 10 to 6,000.', $described['rate']['note'] );
		self::assertSame( 'A file larger than this is refused before it is read. A whole number from 1 to 50.', $described['graphic_megabytes']['note'] );
		// A note that says more than its help keeps its own sentence (ADM-403).
		self::assertStringStartsWith( 'A graphic is refused when the disk would have less free space than this after it, and Site Health warns from twice this.', $described[ SpaceMargin::KEY ]['note'] );
	}

	// The 1.9.0 audit's D-10 (D-2259): DataForm's integer control draws no unit after the number, so the admin kit's help
	// says each whole number's range, and its unit where it has one.
	public function test_each_whole_number_s_help_in_the_admin_kit_says_its_range_and_its_unit(): void {
		$helps = array();
		foreach ( Terms::described() as $name => $term ) {
			if ( isset( $term['most'] ) ) {
				$helps[ $name ] = TermField::of( $name, Terms::described()[ $name ], '' )->toArray()['description'] ?? null;
			}
		}
		self::assertSame(
			array(
				'graphic_megabytes'      => 'A file larger than this is refused before it is read. From 1 to 50 MB.',
				'graphic_megapixels'     => 'An image whose width times height is more than this is refused before it is decoded. From 1 to 100 MP.',
				'graphic_count'          => 'One more upload replaces the oldest that no order holds. From 1 to 20.',
				'graphic_hourly'         => 'More uploads than this from one address in an hour are refused until the hour ends. From 1 to 500.',
				'graphic_site_count'     => 'Once this many graphics no order holds are kept, a new upload is refused until the oldest are deleted. From 10 to 10,000.',
				'graphic_unordered_days' => $helps['graphic_unordered_days'],
				'graphic_ordered_days'   => 'A graphic an order holds is deleted this many days after the order is completed. From 1 to 3,650 days.',
				'graphic_space_margin'   => 'A graphic is refused when the disk would have less free space than this after it. From 20 to 50,000 MB.',
				'graphic_print_dpi'      => 'The pixels an inch of the print file, as the print supplier asks. From 150 to 600 DPI.',
				'graphic_least_dpi'      => 'Under it the cart refuses a graphic; from it to 199 the shopper confirms it may print a little soft. From 50 to 200 DPI.',
				'graphic_lead_days'      => 'Added to the lead time of a build with the shopper\'s own graphic, for approval and printing. From 0 to 120 days.',
				'rate'                   => 'An address that asks more often is told to wait until its minute ends. From 10 to 6,000.',
			),
			$helps
		);
		self::assertStringEndsWith( ' days.', (string) $helps['graphic_unordered_days'] );
		self::assertArrayNotHasKey( 'suffix', TermField::of( 'graphic_megabytes', Terms::described()[ 'graphic_megabytes' ], '' )->toArray(), 'no unit DataForm\'s integer control leaves out' );
		self::assertSame( '%', TermField::of( 'discount', Terms::described()[ 'discount' ], '' )->toArray()['suffix'] ?? null, 'a text field keeps its unit after it' );
	}

	public function test_the_graphics_card_says_its_largest_file_and_its_days_or_nothing(): void {
		self::assertSame( '10 MB a file, kept 7 days', GraphicTermFields::summary( array( 'graphic_megabytes' => '10', 'graphic_unordered_days' => '7' ) ) );
		self::assertSame( '1 MB a file, kept 1 day', GraphicTermFields::summary( array( 'graphic_megabytes' => '1', 'graphic_unordered_days' => '1' ) ) );
		self::assertSame( '12,345 MB a file, kept 2 days', GraphicTermFields::summary( array( 'graphic_megabytes' => '12345', 'graphic_unordered_days' => '2' ) ) );
		foreach ( array( array(), array( 'graphic_megabytes' => '10' ), array( 'graphic_unordered_days' => '7' ), array( 'graphic_megabytes' => 'ten', 'graphic_unordered_days' => '7' ), array( 'graphic_megabytes' => '10', 'graphic_unordered_days' => '7 ' ), array( 'graphic_megabytes' => '123456', 'graphic_unordered_days' => '7' ), array( 'graphic_megabytes' => '10', 'graphic_unordered_days' => 'x7' ) ) as $terms ) {
			self::assertSame( '', GraphicTermFields::summary( $terms ), (string) json_encode( $terms ) );
		}
		self::assertSame( 'graphics', GraphicTermFields::CARD );
	}

	/**
	 * The 1.9.0 release audit's COH-B2-1 (D-2331): New kits' four assembly terms are the Build tab's Assembly fields,
	 * described once: their label, control, note, help and longest value, the fee's 14 characters on both tabs.
	 */
	public function test_the_new_kits_terms_are_the_build_tabs_assembly_fields(): void {
		$described = Terms::described();
		foreach ( array( 'default_on', 'fee', 'lead_time', 'returns_notice' ) as $name ) {
			$tab = array_diff_key( AssemblyFields::all()[ $name ], array_flip( array( 'path', 'class' ) ) );
			self::assertSame( $tab, $described[ $name ], $name );
		}
		self::assertSame( AssemblyShown::FEE_LENGTH, $described['fee']['max'] ?? null );
		self::assertSame( array( 'maxLength' => AssemblyShown::FEE_LENGTH ), TermField::of( 'fee', Terms::described()[ 'fee' ], '' )->toArray()['rules'] ?? null );
	}

	/**
	 * COH-B-1 (D-2331): New kits' shut card says the fee as the Build tab's Assembly card does.
	 */
	public function test_new_kits_says_its_fee_as_the_build_tabs_assembly_card_does(): void {
		foreach ( array( '12.5', 'free', '' ) as $fee ) {
			self::assertSame( AssemblyShown::summary( $fee, 'shopper', true ), CardSummaries::kits( $fee, '1' ) );
			self::assertSame( AssemblyShown::summary( $fee, 'shopper', false ), CardSummaries::kits( $fee, '' ) );
		}
	}

	public function test_terms_describes_and_reads_nothing_back(): void {
		self::assertSame( array( 'described', 'rows' ), array_values( array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), ( new \ReflectionClass( Terms::class ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) ) ) );
	}

	// The 1.11.0 audit's ALL-A-12 (D-3319): the discount's unit is a word a language may write otherwise, such as with
	// a narrow no-break space before it.
	public function test_the_discounts_unit_is_translated(): void {
		$GLOBALS['cbuild_test_translated'] = array( 'the percent sign, shown after a number' => array( '%' => "\u{202f}%" ) );
		try {
			self::assertSame( "\u{202f}%", Terms::described()['discount']['unit'] ?? null );
		} finally {
			unset( $GLOBALS['cbuild_test_translated'] );
		}
	}

	// The 1.14.0 audit's ADM-403: a note's range is said by WholeNote's one pattern, in no note's own words.
	public function test_a_notes_range_is_said_by_one_pattern(): void {
		self::assertSame( array( 'Admin/Settings/WholeNote.php' ), \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::holding( 'A whole number from' ) );
	}
}
