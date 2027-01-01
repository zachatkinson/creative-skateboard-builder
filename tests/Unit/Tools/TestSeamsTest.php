<?php
/**
 * The tests' seams list names members the plugin declares, each with its decision.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * D-4282. `tools/test-seams-allowed.txt` keeps a public method only the tests call from the dead-code detector. A line
 * whose member is gone would keep nothing and hide that the list has shrunk; one with no decision would keep a member
 * no one decided on.
 */
final class TestSeamsTest extends TestCase {

	public function test_each_seam_is_a_member_the_plugin_declares_with_its_decision(): void {
		$root  = dirname( __DIR__, 3 );
		$wrong = array();
		foreach ( (array) file( $root . '/tools/test-seams-allowed.txt', FILE_IGNORE_NEW_LINES ) as $line ) {
			$line = (string) $line;
			if ( '' === $line || str_starts_with( $line, '#' ) ) {
				continue;
			}
			if ( 1 !== preg_match( '/^([A-Za-z_0-9\\\\]+)::([A-Za-z_0-9]+) (D-\d+) \S/', $line, $m ) ) {
				$wrong[] = $line . ': not `<class>::<method> D-<n> <reason>`';
				continue;
			}
			$class = 'CreativeBranding\\SkateboardBuilder\\' . $m[1];
			if ( ! class_exists( $class ) || ! in_array( $m[2], get_class_methods( $class ), true ) ) {
				// get_class_methods() names, from outside the class, only its public methods.
				$wrong[] = $line . ': the plugin declares no public ' . $m[1] . '::' . $m[2] . '()';
			}
			if ( ! is_file( sprintf( '%s/docs/decisions/%s.md', $root, $m[3] ) ) ) {
				$wrong[] = $line . ': no decision ' . $m[3];
			}
		}
		self::assertSame( array(), $wrong );
	}
}
