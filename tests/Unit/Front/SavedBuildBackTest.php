<?php
/**
 * Where a refused save goes back to.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildBack;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use PHPUnit\Framework\TestCase;

/**
 * ROT-F-201 (D-4139): a save refused goes back to the kit's review, where My builds opens a build; a build not yet
 * saved without My builds' marker. Held in the hooks until the 1.14.0 re-read's RR-F-5 (D-4218).
 */
final class SavedBuildBackTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_user'] );
	}

	/**
	 * Where a build is sent back to, with what My builds was asked to open.
	 *
	 * @param string|null           $address What My builds answers.
	 * @param array<int, SavedBuild> $asked   What it was asked, filled in.
	 */
	private static function back( ?string $address, array &$asked ): SavedBuildBack {
		return new SavedBuildBack(
			static function ( SavedBuild $build ) use ( $address, &$asked ): ?string {
				$asked[] = $build;
				return $address;
			},
			new FakeClock()
		);
	}

	public function test_a_saved_build_goes_back_as_my_builds_opens_it(): void {
		$GLOBALS['cbuild_test_user'] = 4;
		$asked                       = array();
		$at                          = 'https://shop.test/?p=9&' . MyBuildsView::PARAM . '=u-1';
		self::assertSame( $at, self::back( $at, $asked )->at( 7, array( 'deck' => 103 ), true, 'u-1' ) );
		self::assertCount( 1, $asked );
		self::assertSame( array( 'u-1', 4, 7, array( 'deck' => 103 ), true ), array( $asked[0]->uuid, $asked[0]->user, $asked[0]->kit, $asked[0]->picks, $asked[0]->assembly ) );
	}

	public function test_a_build_not_yet_saved_goes_back_without_my_builds_marker(): void {
		$asked = array();
		self::assertSame( 'https://shop.test/?p=9', self::back( 'https://shop.test/?p=9&' . MyBuildsView::PARAM . '=', $asked )->at( 7, array(), false, '' ) );
	}

	public function test_nowhere_where_my_builds_opens_it_nowhere(): void {
		$asked = array();
		self::assertNull( self::back( null, $asked )->at( 7, array(), false, '' ) );
		self::assertNull( self::back( null, $asked )->at( 7, array(), false, 'u-1' ) );
	}
}
