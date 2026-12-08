<?php
/**
 * Whether the user may edit a part, asked once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The 1.9.0 release audit's COH-B2-14 (D-2339): the panel's save and the check's Offer each asked whether the user may
 * edit a part's owner; a change to one (a variation's own post, say) would have let the other drift.
 */
final class PartEditingTest extends TestCase {

	public function test_a_parts_editing_is_asked_in_one_place(): void {
		$found = array();
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 4 ) . '/src', RecursiveDirectoryIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() && str_contains( (string) file_get_contents( $file->getPathname() ), "current_user_can( 'edit_post', Owners::of(" ) ) {
				$found[] = $file->getFilename();
			}
		}
		self::assertSame( array( 'PartEditing.php' ), $found );
	}
}
