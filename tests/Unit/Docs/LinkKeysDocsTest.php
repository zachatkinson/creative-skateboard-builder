<?php
/**
 * Every key of the builder's own forms is listed where docs/HOOKS.md says they are no part of a shared link.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The M23 audit's F5 (D-4014): HOOKS.md's list of the keys that start with an underscore lacked 1.13.0's `_for`,
 * `_choose` and `_fit`. Each of `Front\LinkKeys`' keys, and each `KEY` a class under `src/Front` names with an
 * underscore, is named in backticks in the list.
 */
final class LinkKeysDocsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_the_list_names_every_key_that_starts_with_an_underscore(): void {
		$hooks = (string) file_get_contents( self::ROOT . 'docs/HOOKS.md' );
		$from  = strpos( $hooks, 'Keys that start with an underscore' );
		$to    = strpos( $hooks, "A slot's key starts with a letter" );
		self::assertIsInt( $from, "the list's start in docs/HOOKS.md" );
		self::assertIsInt( $to, "the list's end" );
		$list    = substr( $hooks, $from, $to - $from );
		$missing = array();
		foreach ( self::keys() as $key ) {
			if ( ! str_contains( $list, '`' . $key . '`' ) && ! str_contains( $list, '`' . $key . '[' ) ) {
				$missing[] = $key;
			}
		}
		self::assertSame( array(), $missing );
	}

	/**
	 * The keys: `LinkKeys`' constants and each class's own `KEY` under `src/Front`, where it starts with an underscore.
	 *
	 * @return list<string>
	 */
	private static function keys(): array {
		$keys = array();
		foreach ( ( new ReflectionClass( LinkKeys::class ) )->getConstants() as $value ) {
			if ( is_string( $value ) && str_starts_with( $value, '_' ) ) {
				$keys[] = $value;
			}
		}
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src/Front', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( preg_match_all( "/const string KEY = '(_[a-z]+)';/", (string) file_get_contents( (string) $file ), $found ) > 0 ) {
				array_push( $keys, ...$found[1] );
			}
		}
		self::assertContains( '_for', $keys, 'the keys are read' );
		return array_values( array_unique( $keys ) );
	}
}
