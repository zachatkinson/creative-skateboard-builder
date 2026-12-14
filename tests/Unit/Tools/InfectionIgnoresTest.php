<?php
/**
 * Every mutant Infection is told to pass over names code that is there.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 audit's ALL-H4-2 (D-2436): an ignore whose method or line has gone matches nothing, and stays in the config
 * as an equivalence no one can check; `$blurred = imagescale(` had outlived its line.
 */
final class InfectionIgnoresTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	/**
	 * Each config's ignores.
	 *
	 * @return iterable<string, array{string, string, string}> The config, the kind (method or line) and what it names.
	 */
	public static function ignores(): iterable {
		foreach ( array( 'infection.json5', 'infection-domain.json5' ) as $config ) {
			$read = json5_decode( (string) file_get_contents( self::ROOT . $config ), true );
			self::assertIsArray( $read );
			foreach ( (array) ( $read['mutators'] ?? array() ) as $mutator => $options ) {
				if ( ! is_array( $options ) ) {
					continue;
				}
				foreach ( (array) ( $options['ignore'] ?? array() ) as $method ) {
					yield "{$config} {$mutator} {$method}" => array( $config, 'method', (string) $method );
				}
				foreach ( (array) ( $options['ignoreSourceCodeByRegex'] ?? array() ) as $line ) {
					yield "{$config} {$mutator} /{$line}/" => array( $config, 'line', (string) $line );
				}
			}
		}
	}

	#[DataProvider( 'ignores' )]
	public function test_each_ignore_names_code_that_is_there( string $config, string $kind, string $named ): void {
		if ( 'method' === $kind ) {
			[ $class, $method ] = explode( '::', $named, 2 ) + array( '', '' );
			self::assertTrue( class_exists( $class ) || interface_exists( $class ) || trait_exists( $class ), "{$config}: no class {$class}" );
			self::assertTrue( method_exists( $class, $method ), "{$config}: {$class} has no method {$method}()" );
			return;
		}
		self::assertTrue( self::anyLine( '/' . str_replace( '/', '\\/', $named ) . '/' ), "{$config}: no line of src/ matches {$named}" );
	}

	/**
	 * Whether a line of src/ matches.
	 *
	 * @param string $pattern The pattern.
	 */
	private static function anyLine( string $pattern ): bool {
		// Code alone, read by SourceCode: a comment that names the line is not the line (the 1.11.0 release audit's
		// ALL-K5-3).
		foreach ( SourceCode::files() as $file ) {
			foreach ( explode( "\n", SourceCode::code( $file ) ) as $line ) {
				if ( 1 === preg_match( $pattern, trim( $line ) ) ) {
					return true;
				}
			}
		}
		return false;
	}
}
