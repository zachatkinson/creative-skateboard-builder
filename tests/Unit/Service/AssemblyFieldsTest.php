<?php
/**
 * The assembly fields, read the one way for the shop and for a kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Service\AssemblyFields;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * S2-6 (the 1.6.0 audit, D-1174): the shop's assembly default and a kit's own are the same fields, and the two
 * editors read them through one reader, so they cannot drift in how they read an amount.
 */
final class AssemblyFieldsTest extends TestCase {

	/**
	 * The shop's other terms, with nothing wrong, so the settings save when the assembly fields read.
	 */
	private const array OTHER_TERMS = array(
		'discount' => '',
		'coupons'  => 'parts',
		'rate'     => '60',
	);

	/**
	 * The fields as typed, the separator, and the document they make.
	 *
	 * @return iterable<string, array{array<string, mixed>, string, array<string, mixed>}>
	 */
	public static function typed(): iterable {
		$document = static fn( bool $on, string $fee, string $lead = '', string $notice = '' ): array => array(
			'schema_version' => 1,
			'default_on'     => $on,
			'fee'            => $fee,
			'lead_time'      => $lead,
			'returns_notice' => $notice,
		);
		yield 'a comma decimal' => array( array( 'fee' => ' 15,50 ', 'default_on' => '1' ), ',', $document( true, '15.50' ) );
		yield 'a point decimal' => array( array( 'fee' => '7.5' ), '.', $document( false, '7.5' ) );
		yield 'no fee' => array( array( 'fee' => '' ), ',', $document( false, '0' ) );
		yield 'no separator' => array( array( 'fee' => '3,25' ), '', $document( false, '3,25' ) );
		yield 'not a number' => array( array( 'fee' => 'free' ), '.', $document( false, 'free' ) );
		yield 'not text' => array( array( 'fee' => array( '5' ), 'default_on' => array( '1' ) ), '.', $document( false, '0' ) );
		yield 'the words, trimmed' => array( array( 'lead_time' => ' Two days ', 'returns_notice' => ' Not returnable. ' ), '.', $document( false, '0', 'Two days', 'Not returnable.' ) );
	}

	/**
	 * The reader makes the document both editors save.
	 *
	 * @param array<string, mixed> $sent      The fields.
	 * @param string               $separator The decimal separator.
	 * @param array<string, mixed> $expected  The document.
	 */
	#[DataProvider( 'typed' )]
	public function test_the_fields_make_one_assembly_document( array $sent, string $separator, array $expected ): void {
		self::assertSame( $expected, AssemblyFields::document( $sent, $separator ) );
	}

	/**
	 * Through both editors: what a kit's Build tab saves reads as the shop's default the settings save, and an amount
	 * one refuses the other refuses.
	 *
	 * @param array<string, mixed> $sent      The fields.
	 * @param string               $separator The decimal separator.
	 * @param array<string, mixed> $document  The document the reader makes.
	 */
	#[DataProvider( 'typed' )]
	public function test_the_shop_and_a_kit_read_the_fields_alike( array $sent, string $separator, array $document ): void {
		$schemas = new class() implements DocumentSchemas {
			public function refusal( string $key, mixed $document ): ?string {
				return null;
			}
		};
		$kit     = ( new KitEditor( new InMemoryKits(), $schemas, new ShopFit() ) )->draft( array( 'assembly' => $sent ), array(), $separator );
		$shop    = ( new SettingsEditor( new InMemoryShopSettings() ) )->submit( array(), array( 'table', 'field', 'attribute' ), $sent + self::OTHER_TERMS, $separator );

		self::assertSame( $document, $kit->documents[ Codes::ASSEMBLY ] ?? $kit->refused[ Codes::ASSEMBLY ] ?? null, 'the kit\'s document is the reader\'s' );
		$kitRefused  = isset( $kit->refused[ Codes::ASSEMBLY ] );
		$shopRefused = in_array( SettingsEditor::FEE_INVALID, array_column( $shop->problems, 'code' ), true );
		self::assertSame( $kitRefused, $shopRefused, 'refused by both or neither' );
		if ( ! $kitRefused ) {
			self::assertNotNull( $shop->terms );
			self::assertSame( $shop->terms->assembly, BuildTerms::read( array( BuildTerms::KIT_DEFAULTS => array( 'assembly' => $kit->documents[ Codes::ASSEMBLY ] ) ) )->assembly );
		}
	}

	public function test_a_decimal_typed_with_the_shops_separator_is_written_with_a_point(): void {
		self::assertSame( '0', AssemblyFields::decimal( '', ',' ) );
		self::assertSame( '1.5', AssemblyFields::decimal( '1,5', ',' ) );
		self::assertSame( '1,5', AssemblyFields::decimal( '1,5', '' ) );
	}
}
