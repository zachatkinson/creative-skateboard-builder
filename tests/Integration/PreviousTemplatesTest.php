<?php
/**
 * This release's templates, included with only the variables the previous release's code set.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * D-1611: a request that began on 1.6.0 runs 1.6.0's screen and, once the files are replaced, includes this release's
 * template. `PreviousTemplateScopesTest` holds the variables by their names and types; the Catalogue check and the Spec
 * tables render here with 1.6.0's int `$offered` and charts (D-1762). My builds, the Build box and the builder read
 * what 1.7.0's callers set, with no default for 1.6.0's (D-1956).
 */
final class PreviousTemplatesTest extends IntegrationTestCase {

	public function test_the_check_from_the_previous_releases_screen_says_what_it_offered_and_nothing_when_none(): void {
		$none = self::render( 'templates/admin/check.php', self::checkScope( '' ) );
		self::assertStringNotContainsString( 'notice-success', $none, '1.7.0 gives an empty sentence when nothing was offered: no empty notice' );

		$said = \CreativeBranding\SkateboardBuilder\Admin\Check\OfferedWords::said( 3, 2, 100 );
		$some = self::render( 'templates/admin/check.php', self::checkScope( $said ) );
		self::assertStringContainsString( '3 parts are offered in the builder again.', $some, 'the sentence 1.7.0 made' );
		self::assertStringContainsString( '2 more parts picked were left for the next press: one press offers 100 at most.', $some );
	}

	public function test_the_spec_tables_from_the_previous_releases_screen_show_each_charts_read_on(): void {
		$html = self::render(
			'templates/admin/spec-tables.php',
			array(
				'charts'  => array(
					array(
						'id'       => 7,
						'name'     => 'Independent',
						'sizes'    => 4,
						'parts'    => 2,
						'read_on'  => 'December 1, 2026',
						'url'      => 'https://example.com/chart/7',
						'delete'   => 'https://example.com/chart/7/delete',
						'question' => 'Delete it?',
						'lose'     => '',
					),
				),
				'list'    => array(),
				'adding'  => \CreativeBranding\SkateboardBuilder\Admin\Form\Form::of( 'cbuild-add', array(), array() ),
				'notice'  => '',
				'failed'  => false,
				'name'    => '',
				'problem' => '',
				'nonce'   => 'cbuild_tables',
				'back'    => 'https://example.com/tables',
				'tabs'    => array(),
				'tables'  => array(),
				'id'      => 0,
				'asking'  => false,
			)
		);
		self::assertStringContainsString( '<td>December 1, 2026</td>', $html, '1.6.0 gives read_on, not read (DIFF-2)' );
	}

	/**
	 * What 1.7.0's `CheckScreen::render()` gives the template, the previous release's: its lists from
	 * `Findings::listed()`, which 1.7.0 has without the packs (D-1903), and what was offered as its sentence.
	 *
	 * @param string $offered The sentence `OfferedWords::said()` made, or ''.
	 * @return array<string, mixed>
	 */
	private static function checkScope( string $offered ): array {
		$list = array(
			'rows' => array(),
			'more' => 0,
		);
		return array(
			'ran'       => false,
			'all'       => array(),
			'kits'      => array(),
			'lists'     => array(
				'fixes'  => $list,
				'layers' => $list,
				'scenes' => $list,
				'looks'  => $list,
				'out'    => $list,
			),
			'count'     => 0,
			'unlaid'    => 0,
			'table'     => null,
			'others'    => 0,
			'tabs'      => array(),
			'nonce'     => 'cbuild_check',
			'back'      => 'https://example.com/check',
			'none'      => false,
			'asked'     => false,
			'when'      => '',
			'stale'     => false,
			'offered'   => $offered,
			'offer'     => 'cbuild-offer',
			'elsewhere' => '',
		);
	}

	/**
	 * A template rendered with these variables alone, failing on any warning or notice it raises.
	 *
	 * @param string               $template  The template, from the plugin's folder.
	 * @param array<string, mixed> $variables What the caller set.
	 */
	private static function render( string $template, array $variables ): string {
		$raised = array();
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- The test's own catch.
		set_error_handler(
			static function ( int $level, string $message ) use ( &$raised ): bool {
				$raised[] = $message;
				return true;
			}
		);
		try {
			$html = ( static function ( string $cbuild_file, array $cbuild_vars ): string {
				extract( $cbuild_vars ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- the caller's variables, as its scope held them.
				ob_start();
				require $cbuild_file;
				return (string) ob_get_clean();
			} )( CBUILD_PATH . $template, $variables );
		} finally {
			restore_error_handler();
		}
		self::assertSame( array(), $raised, $template . ' raises nothing with the previous release\'s variables' );
		return $html;
	}
}
