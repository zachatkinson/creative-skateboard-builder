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
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Admin\Settings\GraphicTermFields;
use PHPUnit\Framework\TestCase;

/**
 * C-39: which card holds which term is said in Cards alone, and Terms describes each term once, in the cards' order.
 * C-41: Terms describes; reading the stored terms back as the fields show them is the page's (SettingsPage::terms()).
 */
final class TermsTest extends TestCase {

	public function test_each_term_is_described_once_in_the_order_its_card_holds_it(): void {
		$held = array_merge( ...array_values( array_map( static fn( array $card ): array => $card['terms'], Cards::all() ) ) );
		self::assertSame( $held, array_keys( Terms::described() ) );
		self::assertSame( array( 'discount', 'coupons', 'recommended', 'default_on', 'fee', 'lead_time', 'returns_notice', 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphic_unordered_days', 'graphic_ordered_days', 'rate', 'header' ), $held );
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
				'note'  => 'A JPEG or PNG larger than this is refused before it is read. A whole number from 1 to 50.',
				'help'  => 'A JPEG or PNG larger than this is refused before it is read.',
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
		self::assertStringEndsWith( 'A whole number from 1 to 3650.', $described['graphic_ordered_days']['note'] );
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
		self::assertSame( array( 'maxLength' => AssemblyShown::FEE_LENGTH ), Terms::field( 'fee', '' )->toArray()['rules'] ?? null );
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
		self::assertSame( array( 'described', 'rows', 'field' ), array_values( array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), ( new \ReflectionClass( Terms::class ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) ) ) );
	}
}
