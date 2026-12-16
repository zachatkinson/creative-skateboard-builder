<?php
/**
 * This release's templates, included with only the variables the previous release's code set.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Check\FoundResult;
use CreativeBranding\SkateboardBuilder\Admin\Check\OfferedWords;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * D-1611: a request that began on the previous release runs its screen and, once the files are replaced, includes this
 * release's template. `PreviousTemplateScopesTest` holds the variables by their names and types; the Catalogue check
 * and the Spec tables render here with what 1.11.0's `CheckScreen` and `ChartList` set, the fixture's release, and no
 * default for an earlier one's (D-2110, D-2311).
 */
final class PreviousTemplatesTest extends IntegrationTestCase {

	public function test_the_check_from_the_previous_releases_screen_says_what_it_offered_and_nothing_when_none(): void {
		$none = self::render( 'templates/admin/check.php', self::checkScope( '' ) );
		self::assertStringNotContainsString( 'notice-success', $none, '1.11.0 gives an empty sentence when nothing was offered: no empty notice' );

		$said = OfferedWords::said( 3, 2, 100 );
		$some = self::render( 'templates/admin/check.php', self::checkScope( $said ) );
		self::assertStringContainsString( '3 parts are offered in the builder again.', $some, 'the sentence 1.11.0 made' );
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
						'read_on'  => '2026-12-01',
						'read'     => 'December 1, 2026',
						'url'      => 'https://example.com/chart/7',
						'delete'   => 'https://example.com/chart/7/delete',
						'question' => 'Delete it?',
						'lose'     => '',
					),
				),
				'list'    => array(),
				'adding'  => Form::of( 'cbuild-add', array(), array() ),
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
		self::assertStringContainsString( '<td>December 1, 2026</td>', $html, 'the day as 1.11.0 wrote it for the site (S6-24)' );
	}

	/**
	 * What 1.11.0's `CheckScreen::render()` gives the template, the previous release's: its lists from
	 * `Findings::listed()`, the packs among them (D-1903), what the run found as `FoundResult::of()` said it, and what
	 * was offered as its sentence.
	 *
	 * @param string $offered The sentence `OfferedWords::said()` made, or ''.
	 * @return array<string, mixed>
	 */
	private static function checkScope( string $offered ): array {
		$list  = array(
			'rows' => array(),
			'more' => 0,
		);
		$lists = array(
			'fixes'  => $list,
			'layers' => $list,
			'scenes' => $list,
			'looks'  => $list,
			'out'    => $list,
			'packs'  => $list,
		);
		return array(
			'ran'       => false,
			'all'       => array(),
			'kits'      => array(),
			'lists'     => $lists,
			'count'     => 0,
			'unlaid'    => 0,
			'table'     => null,
			'others'    => 0,
			'result'    => FoundResult::of( 0, 0, $lists ),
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
