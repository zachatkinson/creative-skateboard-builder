<?php
/**
 * Every kit setting is named where HOOKS.md and PRIVACY.md list the kit's settings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's DOCS-8 (D-2313): the three lists stopped at 1.8.0, without 1.9.0's `own_graphic`, and the
 * `_cbuild_settings` row without 1.6.0's `ar`. Each property of `schema/kit-settings.json` but `schema_version`, which
 * every kit document carries and HOOKS.md says so once, is named in backticks in each.
 */
final class KitSettingsDocsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function rows(): array {
		return array(
			'HOOKS.md, the schema'           => array( 'docs/HOOKS.md', '| `schema/kit-settings.json` |' ),
			'HOOKS.md, the meta'             => array( 'docs/HOOKS.md', '| `_cbuild_settings` |' ),
			'PRIVACY.md, the product meta'   => array( 'docs/PRIVACY.md', '| Product meta | `_cbuild_slots`' ),
		);
	}

	#[DataProvider( 'rows' )]
	public function test_the_row_names_every_kit_setting( string $doc, string $start ): void {
		$schema = json_decode( (string) file_get_contents( self::ROOT . 'schema/kit-settings.json' ), true );
		self::assertIsArray( $schema );
		self::assertIsArray( $schema['properties'] );
		$row = '';
		foreach ( explode( "\n", (string) file_get_contents( self::ROOT . $doc ) ) as $line ) {
			if ( str_starts_with( $line, $start ) ) {
				$row = $line;
				break;
			}
		}
		self::assertNotSame( '', $row, "the row in {$doc}" );
		$missing = array();
		foreach ( array_keys( $schema['properties'] ) as $key ) {
			if ( 'schema_version' !== $key && ! str_contains( $row, '`' . $key . '`' ) ) {
				$missing[] = $key;
			}
		}
		self::assertSame( array(), $missing );
	}
}
