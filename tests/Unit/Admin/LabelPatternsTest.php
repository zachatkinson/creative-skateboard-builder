<?php
/**
 * A label with its unit, and a label with why it was refused, each written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-5 (D-2348): the size charts' field wrote "%1$s (%2$s)" beside `UnitLabel`, and
 * their refusals "%1$s: %2$s" beside `Labelled`, so a change to one would have left the other saying it the old way.
 */
final class LabelPatternsTest extends TestCase {

	public function test_each_pattern_is_written_by_its_own_class_alone(): void {
		$root  = dirname( __DIR__, 3 ) . '/src/';
		$found = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}
			$code = (string) file_get_contents( $file->getPathname() );
			foreach ( array( "'the label of a field, with its unit'", "'a label and why it was refused'" ) as $context ) {
				if ( str_contains( $code, $context ) ) {
					$found[ $context ][] = substr( $file->getPathname(), strlen( $root ) );
				}
			}
		}
		ksort( $found );
		self::assertSame(
			array(
				"'a label and why it was refused'"      => array( 'Admin/Form/Labelled.php' ),
				"'the label of a field, with its unit'" => array( 'Admin/UnitLabel.php' ),
			),
			$found
		);
	}
}
