<?php
/**
 * What the graphic form asks, read once, and the unavailable code, named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\GraphicAsk;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Front\GraphicFormAnswer;
use CreativeBranding\SkateboardBuilder\Rest\UnavailableCode;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's FRT-102 and FRT-103. The hook read only `upload` as an upload, for the address back, while
 * the answer uploaded on any ask but `remove`; and `cbuild_unavailable` was written in the form's answer and the
 * routes'. The tests cover the reading and where the words are spelt; the redirect itself is the integration suite's.
 */
#[CoversClass( GraphicAsk::class )]
final class GraphicAskTest extends TestCase {

	protected function tearDown(): void {
		unset( $_POST[ GraphicForm::ASK ] );
		parent::tearDown();
	}

	public function test_remove_is_a_removal_and_every_other_ask_an_upload(): void {
		$_POST[ GraphicForm::ASK ] = 'remove';
		self::assertSame( GraphicAsk::Remove, GraphicAsk::sent() );
		$_POST[ GraphicForm::ASK ] = 'upload';
		self::assertSame( GraphicAsk::Upload, GraphicAsk::sent() );
		$_POST[ GraphicForm::ASK ] = 'something-else';
		self::assertSame( GraphicAsk::Upload, GraphicAsk::sent(), 'as the answer uploads it, the address is an upload\'s' );
	}

	public function test_the_hook_the_answer_and_the_template_read_the_ask_from_one_home(): void {
		foreach ( array( 'src/Front/GraphicForm.php', 'src/Front/GraphicFormAnswer.php' ) as $file ) {
			self::assertDoesNotMatchRegularExpression( "/'(upload|remove)'/", SourceCode::code( $file ), $file );
		}
		$template = (string) file_get_contents( dirname( __DIR__, 3 ) . '/templates/builder/graphic.php' );
		self::assertSame( 0, preg_match_all( '/value="(upload|remove)"/', $template ), 'each value written from GraphicAsk' );
		self::assertStringContainsString( 'GraphicAsk::Remove->value', $template );
		self::assertStringContainsString( 'GraphicAsk::Upload->value', $template );
	}

	public function test_the_unavailable_code_is_spelt_once(): void {
		self::assertSame( 'cbuild_unavailable', UnavailableCode::CODE );
		self::assertSame( UnavailableCode::CODE, GraphicFormAnswer::UNAVAILABLE );
		self::assertSame( array( 'Rest/UnavailableCode.php' ), SourceCode::holding( "'cbuild_unavailable'" ) );
	}
}
