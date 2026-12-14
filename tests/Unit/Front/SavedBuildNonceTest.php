<?php
/**
 * The nonce action of each My builds form, made once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildNonce;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * COH-D-15 (the 1.9.0 release audit; D-2362): Save build's nonce is the form's alone, and Rename's, Delete's and
 * Undo's each name the build, made by one function that the forms printed and the answer that checks them share.
 */
final class SavedBuildNonceTest extends TestCase {

	public function test_save_names_no_build_and_the_rest_name_theirs(): void {
		self::assertSame(
			array( SavedBuildHooks::SAVE, SavedBuildHooks::RENAME . '_abc', SavedBuildHooks::DELETE . '_abc', SavedBuildHooks::RESTORE . '_abc' ),
			array(
				SavedBuildNonce::action( SavedBuildHooks::SAVE, 'abc' ),
				SavedBuildNonce::action( SavedBuildHooks::RENAME, 'abc' ),
				SavedBuildNonce::action( SavedBuildHooks::DELETE, 'abc' ),
				SavedBuildNonce::action( SavedBuildHooks::RESTORE, 'abc' ),
			)
		);
	}

	public function test_no_form_or_answer_makes_the_action_itself(): void {
		$made = array();
		// Every file of src/ and templates/, read by SourceCode, where a hand list of three was (ALL-K4-10).
		foreach ( array_merge( SourceCode::files(), SourceCode::files( 'templates' ) ) as $file ) {
			$code = SourceCode::code( $file );
			if ( 1 === preg_match( '/(?:wp_create_nonce|wp_verify_nonce)\((?:(?!SavedBuildNonce::action)[^;])*SavedBuildHooks::(?:SAVE|RENAME|DELETE|RESTORE)/', $code, $found ) ) {
				$made[] = $file . ': ' . $found[0];
			}
		}
		self::assertSame( array(), $made );
	}
}
