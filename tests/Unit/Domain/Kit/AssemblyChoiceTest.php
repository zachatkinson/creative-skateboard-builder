<?php
/**
 * AssemblyChoice, and a kit's assembly as it decides it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\TestCase;

/**
 * The options audit's B6 (D-651): who decides assembly. The shopper, as every kit before 1.5.0, from the kit's
 * default; or the kit, every build assembled or none, whatever a request asks.
 */
final class AssemblyChoiceTest extends TestCase {

	public function test_the_shopper_decides_from_the_kits_default_and_the_kit_decides_whatever_is_asked(): void {
		foreach ( array(
			'shopper' => array( array( null, false, false ), array( null, true, true ), array( true, false, true ), array( false, true, false ) ),
			'always'  => array( array( null, false, true ), array( null, true, true ), array( true, false, true ), array( false, true, true ) ),
			'never'   => array( array( null, false, false ), array( null, true, false ), array( true, false, false ), array( false, true, false ) ),
		) as $choice => $cases ) {
			foreach ( $cases as [ $asked, $default, $expected ] ) {
				self::assertSame( $expected, AssemblyChoice::from( $choice )->decides( $asked, $default ), $choice . ', asked ' . var_export( $asked, true ) . ', default ' . var_export( $default, true ) );
			}
		}
		self::assertSame( array( true, false, false ), array( AssemblyChoice::Shopper->shopperChooses(), AssemblyChoice::Always->shopperChooses(), AssemblyChoice::Never->shopperChooses() ) );
	}

	// Cowork's 1.5.0 review, F5 (#204): a build's line in the cart and on the order says nothing of assembly for a kit
	// that never assembles, as the review does; for any other kit, not added, free or a fee.
	public function test_a_line_says_nothing_of_assembly_for_a_kit_that_never_assembles(): void {
		foreach ( array(
			'shopper' => array( 'none', 'none', 'free', 'fee' ),
			'always'  => array( 'none', 'none', 'free', 'fee' ),
			'never'   => array( 'unsaid', 'unsaid', 'unsaid', 'unsaid' ),
		) as $choice => $expected ) {
			$said = AssemblyChoice::from( $choice );
			self::assertSame( $expected, array( $said->said( false, false ), $said->said( false, true ), $said->said( true, true ), $said->said( true, false ) ), $choice );
		}
	}

	public function test_a_kit_saved_before_leaves_it_to_the_shopper_and_one_that_says_decides_it(): void {
		self::assertSame( AssemblyChoice::Shopper, KitSettings::fromDocument( null )->assembly, 'a kit with no settings' );
		self::assertSame( AssemblyChoice::Shopper, KitSettings::fromDocument( array( 'schema_version' => 1, 'save_build' => false ) )->assembly, 'settings saved before 1.5.0' );
		foreach ( AssemblyChoice::cases() as $choice ) {
			$read = KitSettings::fromDocument( array( 'schema_version' => 1, 'assembly' => $choice->value ) );
			self::assertSame( $choice, $read->assembly );
			self::assertSame( array( true, true, true ), array( $read->saves, $read->shares, $read->swaps ), $choice->value . ', and nothing else changes' );
		}
		foreach ( array(
			'shopper' => array( false, true ),
			'always'  => array( true, true ),
			'never'   => array( false, false ),
		) as $choice => [ $unasked, $asked ] ) {
			$kit = Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), KitDocuments::presets(), array( 'default_on' => false ) + KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'assembly' => $choice ) );
			self::assertFalse( $kit->assembly->defaultOn, 'the kit starts with it off' );
			self::assertSame( array( $unasked, $asked ), array( $kit->assembled( null ), $kit->assembled( true ) ), $choice );
		}
	}

	public function test_a_choice_it_does_not_know_is_refused_at_its_field(): void {
		foreach ( array(
			'sometimes'  => array( 'sometimes', 'document_out_of_range' ),
			'upper case' => array( 'Always', 'document_out_of_range' ),
			'a boolean'  => array( true, 'document_wrong_type' ),
		) as $case => [ $value, $code ] ) {
			try {
				KitSettings::fromDocument( array( 'schema_version' => 1, 'assembly' => $value ) );
				self::fail( $case . ': refused' );
			} catch ( InvalidDocument $refused ) {
				self::assertSame( array( $code, 'assembly' ), array( $refused->reason->value, $refused->path ), $case );
			}
		}
	}
}
