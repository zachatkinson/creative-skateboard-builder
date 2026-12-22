<?php
/**
 * The state route's published schema, read strictly.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * For an integration test that holds a state route answer to `schema/state.json`: `StateRouteCase`'s, and a test of a
 * view the route answers that needs its own fixture, such as deck-alone mode's (the 1.13.0 audit's TST-5).
 */
trait StateSchema {

	/**
	 * The schema, with each reference written out.
	 *
	 * @var array<string, mixed>|null
	 */
	protected static ?array $schema = null;

	/**
	 * `schema/state.json` with each `$ref` written out, which WordPress's validator needs, and made strict: the
	 * published schema lets a field it does not describe through, since the answer gains fields, and here every
	 * object takes its own properties alone, so a field the schema does not describe fails the test.
	 *
	 * @return array<string, mixed>
	 */
	protected static function schema(): array {
		if ( null === self::$schema ) {
			$schema = json_decode( (string) file_get_contents( CBUILD_PATH . 'schema/state.json' ), true );
			self::assertIsArray( $schema );
			$definitions = $schema['definitions'];
			$resolve     = static function ( mixed $node ) use ( &$resolve, $definitions ): mixed {
				if ( ! is_array( $node ) ) {
					return $node;
				}
				if ( isset( $node['$ref'] ) ) {
					$name = substr( $node['$ref'], strlen( '#/definitions/' ) );
					self::assertArrayHasKey( $name, $definitions, 'A reference to a definition the schema lacks.' );
					$rest = $node;
					unset( $rest['$ref'] );
					return $resolve( $rest + $definitions[ $name ] );
				}
				$node = array_map( $resolve, $node );
				if ( isset( $node['properties'] ) && is_array( $node['properties'] ) && isset( $node['type'] ) ) {
					self::assertNotFalse( $node['additionalProperties'] ?? null, 'The published schema closes no object.' );
					// Closed here, so an answer with a field the schema does not describe fails; but for the view, which
					// says it is open: what the store reads and the templates bind is described (S9, D-2350), and more may come.
					if ( true !== ( $node['additionalProperties'] ?? null ) ) {
						$node['additionalProperties'] = false;
					}
				}
				return $node;
			};
			unset( $schema['definitions'] );
			self::$schema = $resolve( $schema );
		}
		return self::$schema;
	}
}
