<?php
/**
 * BoardSheets.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\BoardSheets;
use CreativeBranding\SkateboardBuilder\Support\Sheets;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 audit's W4-18 (D-3917): the Build box and the assembly ticket draw the order's board with the layers'
 * placement first, then the board's own rules (D-3340), from one pair. The unit suite's plugin folder has nothing built
 * in it, so the test writes the two built sheets, as `InlineTest` does, and removes them, with the folders it made.
 */
final class BoardSheetsTest extends TestCase {

	/**
	 * The built sheets this test wrote, then the folders it made, innermost first.
	 *
	 * @var list<string>
	 */
	private array $left = array();

	protected function tearDown(): void {
		foreach ( $this->left as $path ) {
			// A folder goes only when it is empty: another process's test may still have a file in it.
			is_dir( $path ) ? @rmdir( $path ) : @unlink( $path );
		}
		$this->left = array();
		parent::tearDown();
	}

	public function test_the_boards_sheets_are_the_placement_then_the_boards_own(): void {
		$made = array_values( array_filter( array( CBUILD_PATH . 'build/inline', CBUILD_PATH . 'build', rtrim( CBUILD_PATH, '/' ) ), static fn( string $folder ): bool => ! is_dir( $folder ) ) );
		if ( ! is_dir( CBUILD_PATH . 'build/inline' ) ) {
			mkdir( CBUILD_PATH . 'build/inline', 0777, true );
		}
		foreach ( array( Sheets::BOARD_LAYER => '.layer{}', Sheets::ORDER_BOARD => '.board{}' ) as $sheet => $rules ) {
			$this->left[] = CBUILD_PATH . 'build/inline/' . $sheet . '.php';
			file_put_contents( CBUILD_PATH . 'build/inline/' . $sheet . '.php', "<?php\nreturn '" . $rules . "';\n" );
		}
		$this->left = array_merge( $this->left, $made );

		self::assertSame( '.layer{}.board{}', BoardSheets::text() );
	}
}
