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
}
