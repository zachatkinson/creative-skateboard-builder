<?php
/**
 * The domain's tables keyed by an enum read its values from the enum.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain;

use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Spec\HeightClass;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-B-7 (D-3328): six tables keyed each row by an enum's value written again as a string. A case
 * renamed left an orphan key and a lookup that misses at run time. Each is keyed by `Case->value`, so PHPStan sees
 * the link. A table in a class is typed; one in an enum is not, as PHPCompatibility's ForbiddenNames sniff reads
 * `const array` in an enum as a constant named `array`.
 */
final class EnumTablesTest extends TestCase {

	/**
	 * Each table: its file, its constant and the enum it is keyed by.
	 *
	 * @return iterable<string, array{string, string, class-string<\BackedEnum>}>
	 */
	public static function tables(): iterable {
		yield 'the codes\' values' => array( 'Rule/MessageCode.php', 'VALUES', MessageCode::class );
		yield 'the specs\' units' => array( 'Spec/SpecKey.php', 'UNITS', SpecKey::class );
		yield 'the specs\' kinds' => array( 'Spec/SpecKey.php', 'KINDS', SpecKey::class );
		yield 'the severities\' ranks' => array( 'Rule/Severity.php', 'RANKS', Severity::class );
		yield 'the heights' => array( 'Scene/Scene.php', 'HEIGHTS', HeightClass::class );
		yield 'the wheel guide\'s sizes' => array( 'Guide/WheelGuide.php', 'DEFAULTS', RidingStyle::class );
	}

	/**
	 * @param string                    $file  The file, under src/Domain.
	 * @param string                    $name  The constant.
	 * @param class-string<\BackedEnum> $enum  The enum it is keyed by.
	 */
	#[DataProvider( 'tables' )]
	public function test_each_table_is_keyed_by_its_enums_cases( string $file, string $name, string $enum ): void {
		$source = (string) file_get_contents( __DIR__ . '/../../../src/Domain/' . $file );
		self::assertSame( 1, preg_match( '/const (?:array )?' . $name . ' = array\((.*?)\n\t\);/s', $source, $table ), $name . ' is found' );
		$copies = array();
		foreach ( $enum::cases() as $case ) {
			if ( str_contains( $table[1], "'" . $case->value . "'" ) ) {
				$copies[] = $case->value;
			}
		}
		self::assertSame( array(), $copies, $name . ': key it by the case\'s value' );
	}
}
