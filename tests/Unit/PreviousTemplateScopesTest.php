<?php
/**
 * The templates, held to the variables the previous release's code gives them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\PreviousReaches;
use CreativeBranding\SkateboardBuilder\Tests\Support\TemplateScopes;
use CreativeBranding\SkateboardBuilder\Tests\Support\TemplateTypes;
use PHPUnit\Framework\TestCase;

/**
 * D-1611: a request that began on the previous release runs that release's render and, once the files are replaced,
 * includes this release's template, with only the variables the old code set (D-1482). 1.7.0's `builder.php` read
 * `$root`, which 1.6.0's `BuilderPage::render()` never set: the root lost its `cbuild` class, with a warning.
 *
 * `reaches.json` holds each place the previous release includes a template, with the variables in scope there
 * (`tests/Support/TemplateScopes`). Each of this release's templates, and the ones it includes, must read no other
 * variable without a default.
 */
final class PreviousTemplateScopesTest extends TestCase {

	public function test_a_template_reads_no_variable_the_previous_releases_caller_does_not_set_without_a_default(): void {
		$fixture = json_decode( (string) file_get_contents( PreviousReaches::FIXTURE ), true );
		self::assertIsArray( $fixture );
		$sites = (array) $fixture['templates'];
		self::assertGreaterThan( 20, count( $sites ), 'the previous release\'s includes' );
		$unset = array();
		foreach ( $sites as $site ) {
			$site = (array) $site;
			foreach ( TemplateScopes::unset( dirname( __DIR__, 2 ), (string) $site['template'], (array) $site['variables'] ) as $read ) {
				$unset[] = $read . ', included from ' . (string) $site['from'];
			}
		}
		self::assertSame( array(), array_values( array_unique( $unset ) ), 'A template gives a default (`$x ?? …`, `isset()`) to each variable the previous release\'s caller does not set, as that caller may include it in the request that replaces the files (D-1611, D-208).' );
	}

	public function test_a_template_takes_each_variable_with_the_type_and_keys_the_previous_release_passes(): void {
		$fixture = json_decode( (string) file_get_contents( PreviousReaches::FIXTURE ), true );
		self::assertIsArray( $fixture );
		/** @var array<string, array<string, string>> $types */
		$types = (array) ( $fixture['types'] ?? array() );
		self::assertGreaterThan( 10, count( $types ), 'the previous release\'s templates\' types' );
		self::assertSame( array(), TemplateTypes::narrowed( dirname( __DIR__, 2 ), $types ), 'A template says (`@var`) it takes each variable as the previous release\'s caller passes it, every member of its type and every key of its array shape, a key the old caller lacks optional (`key?:`) and read with a default, as that caller may include it in the request that replaces the files (D-1762, D-1611).' );
	}

	public function test_a_type_is_taken_by_a_wider_one_and_a_shape_by_one_whose_new_keys_are_optional(): void {
		$takes = static fn( string $new, string $old ): bool => TemplateTypes::takes( TemplateTypes::parse( $new ), TemplateTypes::parse( $old ) );
		self::assertTrue( $takes( 'string|int|null', 'int|null' ), 'a wider union' );
		self::assertFalse( $takes( 'string', 'int|null' ), 'a narrower one' );
		self::assertTrue( $takes( '?int', 'int|null' ), 'a nullable is a union with null' );
		self::assertTrue( $takes( 'mixed', 'list<int>' ), 'mixed takes anything' );
		self::assertTrue( $takes( 'list<array{a: int, b?: string}>', 'list<array{a: int}>' ), 'a new key, optional' );
		self::assertFalse( $takes( 'list<array{a: int, b: string}>', 'list<array{a: int}>' ), 'a new key the old caller lacks, required' );
		self::assertFalse( $takes( 'list<array{b: string}>', 'list<array{a: int, b: string}>' ), 'an old key gone' );
		self::assertFalse( $takes( 'array{a: string}', 'array{a: int}' ), 'an old key\'s type narrowed' );
		self::assertFalse( $takes( 'array{a: int}', 'array{a?: int}' ), 'an old optional key made required' );
		self::assertTrue( $takes( 'array{a: array{x: int, y?: int}}', 'array{a: array{x: int}}' ), 'nested shapes' );
		self::assertFalse( $takes( 'array<string, int>', 'array<string, string>' ), 'a generic\'s argument' );
		self::assertSame(
			array(
				'$charts' => 'list<array{id: int, read_on: string}>',
				'$back'   => 'string',
			),
			TemplateTypes::declared( "<?php\n/**\n * Page.\n *\n * @var list<array{id: int, read_on: string}> \$charts The charts.\n * @var string                              \$back   Its address.\n */\n/** @var int \$later */" ),
			'the first docblock\'s @var lines, each type up to its variable'
		);
	}

	public function test_a_template_that_drops_an_old_variables_var_is_reported(): void {
		$root = sys_get_temp_dir() . '/cbuild-types-' . getmypid();
		mkdir( $root . '/templates', 0777, true );
		file_put_contents( $root . '/templates/page.php', "<?php\n/**\n * Page.\n *\n * @var string \$back Its address.\n */\n" );
		try {
			self::assertSame(
				array( 'templates/page.php: $kit is no longer declared (@var), where the previous release took int' ),
				TemplateTypes::narrowed(
					$root,
					array(
						'templates/page.php' => array(
							'$back' => 'string',
							'$kit'  => 'int',
						),
						'templates/gone.php' => array( '$row' => 'int' ),
					)
				),
				'a dropped @var is said (ALL-H4-6, D-2438); a template that is gone is D-1611\'s to say'
			);
		} finally {
			unlink( $root . '/templates/page.php' );
			rmdir( $root . '/templates' );
			rmdir( $root );
		}
	}

	public function test_an_include_carries_its_functions_variables_and_its_parent_templates(): void {
		$root = sys_get_temp_dir() . '/cbuild-scopes-' . getmypid();
		mkdir( $root . '/src', 0777, true );
		mkdir( $root . '/templates/part', 0777, true );
		file_put_contents( $root . '/src/Page.php', '<?php final class Page { private function other( $far ): void { $gone = 1; } public function render( $kit ): string { $shown = 1; if ( $kit ) { $late = 2; } $fn = static function ( $inner ) { return $inner; }; require CBUILD_PATH . \'templates/part/page.php\'; $after = 3; return \'\'; } }' );
		file_put_contents( $root . '/templates/part/page.php', '<?php $cbuild_row = $shown; require __DIR__ . \'/row.php\';' );
		try {
			self::assertSame(
				array(
					array(
						'template'  => 'templates/part/page.php',
						'from'      => 'src/Page.php:1',
						'variables' => array( '$fn', '$inner', '$kit', '$late', '$shown', '$this' ),
					),
					array(
						'template'  => 'templates/part/row.php',
						'from'      => 'src/Page.php:1 > templates/part/page.php:1',
						'variables' => array( '$cbuild_row', '$fn', '$inner', '$kit', '$late', '$shown', '$this' ),
					),
				),
				TemplateScopes::of( $root ),
				'the function\'s parameters and every variable it names before the include, not another function\'s or what comes after; a template it includes adds the parent\'s'
			);
		} finally {
			exec( 'rm -rf ' . escapeshellarg( $root ) );
		}
	}

	public function test_a_read_with_a_default_or_after_a_setting_is_not_unset(): void {
		$root = sys_get_temp_dir() . '/cbuild-reads-' . getmypid();
		mkdir( $root . '/templates', 0777, true );
		file_put_contents(
			$root . '/templates/t.php',
			'<?php $cbuild_a = $given; $cbuild_b = $root ?? \'cbuild\'; if ( isset( $start ) ) { echo $start; } $kept ??= 1; foreach ( $given as $cbuild_k => $cbuild_v ) { echo $cbuild_k . $cbuild_v; } $f = static fn( $x ) => $x; echo $cbuild_a . $cbuild_b . $kept . $this->x . $_GET[\'q\']; echo $missing; echo $lists[\'looks\'][\'rows\']; echo $shown[\'view\'] ?? \'\';'
		);
		file_put_contents( $root . '/templates/u.php', '<?php require __DIR__ . \'/t.php\'; echo $own;' );
		try {
			self::assertSame( array( 'templates/t.php: $missing', 'templates/t.php: $lists' ), TemplateScopes::unset( $root, 'templates/t.php', array( '$given' ) ), 'only a read with no default, no setting before it and not in scope' );
			self::assertSame( array( 'templates/t.php: $given', 'templates/t.php: $missing', 'templates/t.php: $lists', 'templates/u.php: $own' ), TemplateScopes::unset( $root, 'templates/u.php', array() ), 'a template it includes is read with its scope' );
			self::assertSame( array( 'templates/gone.php: the template is gone' ), TemplateScopes::unset( $root, 'templates/gone.php', array() ), 'a template this release removed cannot be included' );
		} finally {
			exec( 'rm -rf ' . escapeshellarg( $root ) );
		}
	}
}
