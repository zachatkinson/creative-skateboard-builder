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
 * D-1611: a request that began on 1.6.0 runs 1.6.0's `SavedBuildHooks::page()`, `BuildBox` or `BuilderPage::render()`
 * and, once the files are replaced, includes this release's template. `PreviousTemplateScopesTest` holds the variables
 * by their names; these render the templates with 1.6.0's variables alone, as 1.6.0's callers set them (its source at
 * v1.6.0: `SavedBuildHooks.php:280`, `BuildBox.php:105`, `BuilderPage.php:215`).
 */
final class PreviousTemplatesTest extends IntegrationTestCase {

	public function test_my_builds_from_the_previous_releases_page_shows_no_compare_beside_one_build_and_no_warning(): void {
		$html = self::render(
			'templates/account/my-builds.php',
			array(
				'rows'    => array(
					array(
						'uuid'    => '0b6f5a52-3c1e-4d8b-9f3a-2a1e6c7d8e9f',
						'name'    => 'Street',
						'picture' => null,
						'photo'   => '',
						'total'   => '$120.00',
						'ready'   => true,
						'saved'   => 'December 3, 2026',
						'open'    => 'https://example.com/builder/',
					),
				),
				'action'  => 'https://example.com/my-account/builds/',
				'undo'    => null,
				// 1.6.0 passes the compare's form whatever the count: its template counted the rows.
				'compare' => array(
					'action' => 'https://example.com/my-account/builds/',
					'fields' => array(),
				),
				'said'    => null,
			)
		);
		self::assertStringContainsString( 'Street', $html );
		self::assertStringNotContainsString( 'cbuild-compare', $html, 'no Compare beside a single build (S6-18)' );
	}

	public function test_my_builds_from_the_previous_releases_page_with_nothing_saved_links_nowhere(): void {
		$html = self::render(
			'templates/account/my-builds.php',
			array(
				'rows'    => array(),
				'action'  => 'https://example.com/my-account/builds/',
				'undo'    => null,
				'compare' => null,
				'said'    => null,
			)
		);
		self::assertStringContainsString( 'cbuild-my-builds__none', $html );
		self::assertStringNotContainsString( 'Start a build', $html, '1.6.0 sets no start, as its empty state had no link' );
	}

	public function test_the_order_box_from_the_previous_releases_build_box_gathers_the_problems_itself(): void {
		$html = self::render(
			'templates/admin/order-build.php',
			array(
				'view'   => array(
					'order'     => 1,
					'number'    => '1',
					'customer'  => '',
					'note'      => '',
					'problems'  => array( 'The order\'s own problem.' ),
					'builds'    => array(),
					'assembles' => false,
				),
				'print'  => '',
				'refund' => '',
			)
		);
		self::assertStringContainsString( 'The order&#039;s own problem.', $html, 'the order\'s problems, as 1.6.0\'s template gathered them' );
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
