<?php
/**
 * The build link's own keys, named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The 1.9.0 release audit's COH-B3-9 (D-2344): the link's own keys were spelt in `BuildLink` and again in each form
 * field the step's views write, so a key renamed on one side would have sent a field the link no longer reads.
 */
final class LinkKeysTest extends TestCase {

	public function test_each_key_is_a_field_of_the_link(): void {
		$keys = ( new ReflectionClass( LinkKeys::class ) )->getConstants();
		self::assertNotEmpty( $keys );
		foreach ( $keys as $key ) {
			self::assertIsString( $key );
			self::assertMatchesRegularExpression( '/\A_[a-z]+\z/', $key );
			self::assertSame( BuildLink::PARAM . '[' . $key . ']', LinkKeys::field( $key ) );
		}
		self::assertCount( count( $keys ), array_unique( $keys ) );
	}

	/**
	 * The code alone is read: a comment may name a key as the address shows it.
	 */
	public function test_no_view_or_the_link_spells_a_key_of_its_own(): void {
		$keys  = array_values( ( new ReflectionClass( LinkKeys::class ) )->getConstants() );
		$found = array();
		foreach ( SourceCode::files( 'src/Front' ) as $file ) {
			if ( 'LinkKeys.php' === basename( $file ) ) {
				continue;
			}
			$code = SourceCode::code( $file );
			foreach ( $keys as $key ) {
				if ( str_contains( $code, "'" . $key . "'" ) || str_contains( $code, '[' . $key . ']' ) ) {
					$found[] = basename( $file ) . ': ' . $key;
				}
			}
		}
		self::assertSame( array(), $found );
	}

	// The 1.13.0 whole read's F5-4: a field under the build's parameter is written by LinkKeys::field() alone, in the
	// code and the templates, so its shape has one home.
	public function test_only_link_keys_writes_a_field_under_the_builds_parameter(): void {
		self::assertSame( array( 'Front/LinkKeys.php' ), SourceCode::holding( "PARAM . '['" ) );
		$templates = array_values( array_filter( SourceCode::files( 'templates' ), static fn( string $file ): bool => str_contains( (string) file_get_contents( dirname( __DIR__, 3 ) . '/' . $file ), "PARAM . '['" ) ) );
		self::assertSame( array(), $templates );
	}
}
