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
 * D-1352: a class exempt as never loaded fails loudly once a request loads it; a class the fixture lacks is a note.
 */
final class LoadedCheckTest extends TestCase {

	private const FIELD = 'CreativeBranding\SkateboardBuilder\Admin\Form\Field';

	public function test_a_whole_measure_without_an_exempt_class_holds(): void {
		self::assertSame( array(), cbuild_loaded_problems( array( 'admin' => array( 'A' ) ), array(), array( self::FIELD => 'why' ) ) );
	}

	public function test_an_exempt_class_a_request_loaded_is_named_with_the_request(): void {
		$problems = cbuild_loaded_problems( array( 'queue' => array( 'A', self::FIELD ) ), array(), array( self::FIELD => 'why' ) );
		self::assertSame( array( self::FIELD . ' is loaded in the queue request, so its never-loaded exemption does not hold: its new methods go on a class of their own (D-1352)' ), $problems );
	}

	public function test_a_kind_that_recorded_nothing_is_named(): void {
		self::assertSame( array( 'the update request recorded no class' ), cbuild_loaded_problems( array( 'rest' => array( 'A', 'B' ) ), array( 'update' ), array() ) );
	}

	// CI's run 47162605155: CI's requests loaded two 1.6.0 classes a lane's did not (Domain\Spec\IndexedSpec and
	// Domain\Spec\Reading), as timing and the jobs that run differ. So a class the fixture lacks is a note to top it up
	// from the run's own list, never a failure; only a never-loaded class that was loaded fails.
	public function test_a_shipped_class_the_fixture_lacks_is_a_note_and_not_a_problem(): void {
		$kinds = array( 'queue' => array( 'A', 'B', self::FIELD ) );
		self::assertSame( array( self::FIELD . ' is loaded in the queue request, so its never-loaded exemption does not hold: its new methods go on a class of their own (D-1352)' ), cbuild_loaded_problems( $kinds, array(), array( self::FIELD => 'why' ) ), 'the exemption still fails' );
		self::assertSame( array( 'B is loaded and the fixture\'s loaded.json does not list it: add it from the loaded classes this run printed' ), cbuild_loaded_notes( array( 'queue' => array( 'A', 'B' ) ), array( 'A' ), array( 'A', 'B' ) ) );
	}

	// CI's run 47152979296: a request the recorder heard after the swap held a class new in this release, which the
	// previous release never shipped, so the fixture cannot list it and it says nothing of the previous release.
	public function test_a_class_the_previous_release_never_shipped_is_not_held_against_the_fixture(): void {
		$new = 'CreativeBranding\\SkateboardBuilder\\Service\\ShopDecimals';
		self::assertSame( array(), cbuild_loaded_notes( array( 'queue' => array( 'A', $new ) ), array( 'A' ), array( 'A', 'B' ) ) );
		self::assertSame( array(), cbuild_loaded_notes( array( 'queue' => array( 'A', $new ) ), null, array( 'A', 'B' ) ), 'and no fixture, no note' );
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
