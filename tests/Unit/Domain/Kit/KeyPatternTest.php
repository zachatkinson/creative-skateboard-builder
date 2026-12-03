<?php
/**
 * A slot's key, by one pattern.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KeyPattern;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 release audit's COH-8: the kit's own check of a slot's key, the state route's and the abilities' schema,
 * and `schema/kit-slots.json` all read a key by `KeyPattern`, and none writes the pattern again.
 */
final class KeyPatternTest extends TestCase {

	/**
	 * @return iterable<string, array{string, bool}>
	 */
	public static function keys(): iterable {
		yield 'a word' => array( 'deck', true );
		yield 'one letter' => array( 'a', true );
		yield 'digits and an underscore' => array( 'wheel_2', true );
		yield 'thirty-two characters' => array( str_repeat( 'a', 32 ), true );
		yield 'thirty-three characters' => array( str_repeat( 'a', 33 ), false );
		yield 'a digit first' => array( '2wheels', false );
		yield 'an underscore first' => array( '_deck', false );
		yield 'a capital' => array( 'Deck', false );
		yield 'a hyphen' => array( 'grip-tape', false );
		yield 'a trailing newline' => array( "deck\n", false );
		yield 'nothing' => array( '', false );
	}

	#[DataProvider( 'keys' )]
	public function test_the_kit_and_the_schema_take_and_refuse_the_same_keys( string $key, bool $taken ): void {
		self::assertSame( $taken, Fields::isKey( $key ), 'Fields::isKey' );
		self::assertSame( $taken, 1 === preg_match( '/' . BuildArguments::KEY . '/', $key ), 'BuildArguments::KEY' );
	}

	public function test_the_rest_arguments_and_the_kits_schema_hold_the_domains_pattern(): void {
		self::assertSame( KeyPattern::SCHEMA, BuildArguments::KEY );
		$schema = json_decode( (string) file_get_contents( dirname( __DIR__, 4 ) . '/schema/kit-slots.json' ), true, 512, JSON_THROW_ON_ERROR );
		self::assertSame( KeyPattern::SCHEMA, $schema['properties']['slots']['items']['properties']['key']['pattern'] ?? null );
	}

	public function test_no_class_but_the_pattern_writes_the_rule(): void {
		$found = array();
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__, 4 ) . '/src', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			$path = (string) $file;
			if ( str_ends_with( $path, '.php' ) && ! str_ends_with( $path, '/Domain/Kit/KeyPattern.php' ) && str_contains( (string) file_get_contents( $path ), '[a-z][a-z0-9_]{0,31}' ) ) {
				$found[] = substr( $path, strlen( dirname( __DIR__, 4 ) ) + 1 );
			}
		}
		sort( $found );
		self::assertSame( array(), $found );
	}
}
