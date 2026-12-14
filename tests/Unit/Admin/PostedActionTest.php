<?php
/**
 * The admin's forms read what they were sent one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B-6 (D-2346): the import, the Catalogue check and the size charts each read the action
 * a form sent, checked who sent it and their nonce, and named the capability, the check comparing the raw post. The
 * code is read: `PostedAction` and `Capability` hold only WordPress's calls, and the screens' integration tests prove
 * them (D-2141).
 */
final class PostedActionTest extends TestCase {

	/**
	 * Each PHP file under `src/Admin`, by its path there, with its comments left out.
	 *
	 * @return array<string, string>
	 */
	private static function code(): array {
		$files = array();
		foreach ( SourceCode::files( 'src/Admin' ) as $file ) {
			$files[ substr( $file, strlen( 'src/Admin/' ) ) ] = SourceCode::code( $file );
		}
		return $files;
	}

	public function test_one_class_reads_the_action_a_form_sent(): void {
		$readers = array();
		foreach ( self::code() as $path => $code ) {
			if ( str_contains( $code, "\$_POST['cbuild_action']" ) || str_contains( $code, "'cbuild_action'" ) ) {
				$readers[] = $path;
			}
		}
		sort( $readers );
		self::assertSame( array( 'PostedAction.php' ), $readers );
		$actions = self::code();
		foreach ( array( 'Import/ImportActions.php', 'Check/CheckActions.php', 'SpecTables/ChartActions.php' ) as $path ) {
			self::assertStringContainsString( 'PostedAction::of(', $actions[ $path ] ?? '', $path );
		}
	}

	public function test_the_screens_ask_one_capability(): void {
		$naming = array();
		foreach ( self::code() as $path => $code ) {
			if ( str_contains( $code, "'manage_woocommerce'" ) ) {
				$naming[] = $path;
			}
		}
		sort( $naming );
		// The menu's own argument stays written out: Plugin Check reads the capability a page is added with. The
		// capability asked is written once, in `Support\StaffCapability`, which `Capability::held()` asks (ALL-G-7).
		self::assertSame( array( 'BuilderHooks.php' ), $naming );
		self::assertSame( 1, substr_count( self::code()['BuilderHooks.php'], "'manage_woocommerce'" ) );
	}
}
