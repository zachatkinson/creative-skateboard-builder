<?php
/**
 * The measure of the previous release's classes loaded before the update swaps the files.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../tools/upgrade/loaded-check.php';

/**
 * D-1352: a class exempt as never loaded fails loudly once a request loads it.
 */
final class LoadedCheckTest extends TestCase {

	private const FIELD = 'CreativeBranding\SkateboardBuilder\Admin\Form\Field';

	public function test_a_whole_measure_without_an_exempt_class_holds(): void {
		self::assertSame( array(), cbuild_loaded_problems( array( 'admin' => array( 'A' ) ), array(), array( self::FIELD => 'why' ), array( 'A' ) ) );
	}

	public function test_an_exempt_class_a_request_loaded_is_named_with_the_request(): void {
		$problems = cbuild_loaded_problems( array( 'queue' => array( 'A', self::FIELD ) ), array(), array( self::FIELD => 'why' ), null );
		self::assertSame( array( self::FIELD . ' is loaded in the queue request, so its never-loaded exemption does not hold: its new methods go on a class of their own (D-1352)' ), $problems );
	}

	public function test_a_kind_that_recorded_nothing_and_a_class_the_fixture_lacks_are_named(): void {
		$problems = cbuild_loaded_problems( array( 'rest' => array( 'A', 'B' ) ), array( 'update' ), array(), array( 'A' ) );
		self::assertSame( array( 'the update request recorded no class', 'B is loaded and the fixture\'s loaded.json does not list it: copy tmp/upgrade/loaded.json to tests/Fixtures/previous-release/loaded.json' ), $problems );
	}

	// CI's run 47152979296: a request the recorder heard after the swap held a class new in this release, which the
	// previous release never shipped, so the fixture cannot list it and it says nothing of the previous release.
	public function test_a_class_the_previous_release_never_shipped_is_not_held_against_the_fixture(): void {
		$new = 'CreativeBranding\\SkateboardBuilder\\Service\\ShopDecimals';
		self::assertSame( array(), cbuild_loaded_problems( array( 'queue' => array( 'A', $new ) ), array(), array(), array( 'A' ), array( 'A', 'B' ) ) );
		self::assertSame( array( 'B is loaded and the fixture\'s loaded.json does not list it: copy tmp/upgrade/loaded.json to tests/Fixtures/previous-release/loaded.json' ), cbuild_loaded_problems( array( 'queue' => array( 'A', 'B', $new ) ), array(), array(), array( 'A' ), array( 'A', 'B' ) ), 'one it shipped still is' );
	}

	public function test_each_kind_is_read_from_its_file_and_a_missing_one_is_named(): void {
		$folder = sys_get_temp_dir() . '/cbuild-loaded-' . getmypid();
		is_dir( $folder ) || mkdir( $folder );
		file_put_contents( $folder . '/loaded-admin.json', '["A","B"]' );
		file_put_contents( $folder . '/loaded-cron.json', '[]' );
		[ $kinds, $missing ] = cbuild_loaded_kinds( $folder );
		array_map( 'unlink', (array) glob( $folder . '/*' ) );
		rmdir( $folder );
		self::assertSame( array( 'admin' => array( 'A', 'B' ) ), $kinds );
		self::assertSame( array( 'cron', 'cli', 'update', 'queue', 'rest' ), $missing, 'an empty list is no measure' );
	}
}
