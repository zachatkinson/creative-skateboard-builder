<?php
/**
 * The attribute mapping's help and its whole problem are tied to the lines' controls.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's ADMIN-10 (D-1637): the mapping's help (`cbuild-mapping-help`) and the problem with the whole
 * mapping (`cbuild-mapping-problem`) had ids nothing referenced. Each line's Attribute, its first control, is described
 * by them, after the line's own problem.
 */
final class MappingWordsTest extends TestCase {

	/**
	 * The mapping drawn.
	 *
	 * @param array<int, list<string>> $problems What is wrong, by line from 1; 0 is the whole mapping.
	 */
	private static function drawn( array $problems ): string {
		$lines      = array(
			array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ),
			array( 'attribute' => '', 'spec' => '', 'unit' => '' ),
		);
		$units_at   = array();
		$attributes = array( 'pa_width' => 'Width' );
		$specs      = array( 'deck_width' => 'Deck width' );
		$units      = array( 'in' => 'Inches' );
		$max        = 32;
		ob_start();
		require __DIR__ . '/../../../templates/admin/settings-mapping.php';
		return (string) ob_get_clean();
	}

	/**
	 * Each control's `aria-describedby`, by its id.
	 *
	 * @return array<string, string>
	 */
	private static function described( string $html ): array {
		preg_match_all( '/id="(cbuild-mapping-\d+-\w+)"([^>]*)>/', $html, $found, PREG_SET_ORDER );
		$described = array();
		foreach ( $found as $control ) {
			$described[ $control[1] ] = 1 === preg_match( '/aria-describedby="([^"]*)"/', $control[2], $words ) ? $words[1] : '';
		}
		return $described;
	}

	public function test_each_lines_attribute_is_described_by_the_help(): void {
		$described = self::described( self::drawn( array() ) );
		self::assertSame( 'cbuild-mapping-help', $described['cbuild-mapping-1-attribute'] ?? null );
		self::assertSame( 'cbuild-mapping-help', $described['cbuild-mapping-2-attribute'] ?? null );
		self::assertSame( '', $described['cbuild-mapping-1-spec'] ?? null, 'once a line' );
	}

	public function test_the_whole_mappings_problem_comes_after_the_lines_own(): void {
		$described = self::described( self::drawn( array( 0 => array( 'Two lines feed the same spec.' ), 2 => array( 'Choose a spec.' ) ) ) );
		self::assertSame( 'cbuild-mapping-problem cbuild-mapping-help', $described['cbuild-mapping-1-attribute'] ?? null );
		self::assertSame( 'cbuild-mapping-problem-2 cbuild-mapping-problem cbuild-mapping-help', $described['cbuild-mapping-2-attribute'] ?? null );
		self::assertSame( 'cbuild-mapping-problem-2', $described['cbuild-mapping-2-spec'] ?? null );
	}
}
