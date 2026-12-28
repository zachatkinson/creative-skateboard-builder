<?php
/**
 * The editor's anchor, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-301: D-3970 said the editor's anchor is written once (F5-23), yet `GraphicForm::AT` held it
 * again for the plain form's redirect, and the builder's script named it twice more. The server writes it in
 * `BuilderAnchors` alone; the script finds the editor by its block's class, which only the editor's section carries.
 * It covers the plugin's PHP and the builder's script; the generated types' comments are not code.
 */
final class GraphicAnchorTest extends TestCase {

	public function test_the_editor_s_anchor_is_written_once(): void {
		$found = array();
		foreach ( array_merge( SourceCode::files( 'src' ), SourceCode::files( 'assets/src/builder', array( 'ts' ) ) ) as $file ) {
			if ( 1 === preg_match( '/[\'"#]cbuild-graphic(?![\w-])/', SourceCode::code( $file ) ) ) {
				$found[] = $file;
			}
		}
		self::assertSame( array( 'src/Front/BuilderView/BuilderAnchors.php' ), $found );
		self::assertSame( 'cbuild-graphic', BuilderAnchors::GRAPHIC );
	}
}
