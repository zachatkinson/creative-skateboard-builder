<?php
/**
 * The Part specs panel's look, kept only for the previous release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\SpecsForm;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsLayout;
use PHPUnit\Framework\TestCase;

/**
 * C-37: PartSpecsLayout was a methodless class carved out for the size gate. Each constant moves to what reads it, the
 * styles to their stylesheet (D-1313) and the pairs to SpecsForm; the class stays, unread by this release, for 1.6.0's
 * PartSpecsPanel, which reads both in the update's request (D-208, D-1450).
 */
final class PartSpecsLayoutTest extends TestCase {

	public function test_nothing_of_this_release_reads_the_layout(): void {
		$readers = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'PartSpecsLayout.php' !== basename( (string) $file ) && str_contains( (string) file_get_contents( (string) $file ), 'PartSpecsLayout' ) ) {
				$readers[] = basename( (string) $file );
			}
		}
		self::assertSame( array(), $readers );
	}

	public function test_the_previous_releases_pairs_are_the_forms(): void {
		self::assertSame( PartSpecsLayout::PAIRS, SpecsForm::PAIRS );
		self::assertContains( array( 'deck_width', 'deck_length' ), SpecsForm::PAIRS );
	}
}
