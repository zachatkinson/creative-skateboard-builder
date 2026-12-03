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
