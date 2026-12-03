<?php
/**
 * A run's findings, sorted into the tab's lists, and each list's rows as far as the page lists them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use PHPUnit\Framework\TestCase;

/**
 * C-59: Findings says each finding's list and each list's shown rows; the table and the screen derive neither again.
 */
final class FindingsTest extends TestCase {

	public function test_each_list_is_named_and_shown_as_far_as_the_page_lists_it(): void {
		$fix    = static fn( int $part ): CheckFinding => new CheckFinding( CatalogueCheck::DISAGREE, $part );
		$found  = Findings::of( array( $fix( 1 ), $fix( 2 ), new CheckFinding( CatalogueCheck::LAYER_MISSING, 3 ), $fix( 4 ), new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ) ) );
		$asked  = array();
		$listed = $found->listed(
			static function ( array $findings ) use ( &$asked ): array {
				$asked[] = array_map( static fn( CheckFinding $finding ): int => $finding->part, $findings );
				return array_map( static fn( CheckFinding $finding ): array => array( 'part' => $finding->part ), $findings );
			},
			2
		);
		self::assertSame( array( Findings::FIXES, Findings::LAYERS, Findings::SCENES, Findings::LOOKS, Findings::OUT ), array_keys( $listed ) );
		self::assertSame(
			array(
				'rows' => array( array( 'part' => 1 ), array( 'part' => 2 ) ),
				'more' => 1,
			),
			$listed[ Findings::FIXES ],
			'the first two, and how many more'
		);
		self::assertSame( 0, $listed[ Findings::LAYERS ]['more'] );
		self::assertSame( array(), $listed[ Findings::SCENES ]['rows'] );
		self::assertSame( array( array( 1, 2 ), array( 3 ), array(), array(), array( 5 ) ), $asked, 'only the rows listed are made' );
		self::assertSame( array( 1, 2, 4 ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found->lists()[ Findings::FIXES ] ) );
		self::assertSame( array( 1, 2, 4, 3, 5 ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found->all() ), 'in the lists\' order' );
	}

	public function test_the_table_and_the_screen_derive_no_list_again(): void {
		$table = (string) file_get_contents( __DIR__ . '/../../../../src/Admin/Check/FindingsTable.php' );
		foreach ( array( 'isSceneOnly', 'LAYER_MISSING', 'LOOK_SHARED', 'NOT_OFFERED' ) as $partition ) {
			self::assertStringNotContainsString( $partition, $table, 'the table names each finding\'s kind by its list' );
		}
		$screen = (string) file_get_contents( __DIR__ . '/../../../../src/Admin/CheckScreen.php' );
		self::assertSame( 1, substr_count( $screen, '$found->listed(' ), 'the screen asks once' );
		self::assertStringNotContainsString( 'array_slice(', $screen );
	}
}
