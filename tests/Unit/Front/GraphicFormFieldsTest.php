<?php
/**
 * The editor's plain forms name their fields as GraphicForm reads them (the 1.9.0 audit's COH-D-2, D-2255).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use PHPUnit\Framework\TestCase;

/**
 * The template's fields and the handler's are one list, GraphicForm's constants.
 */
final class GraphicFormFieldsTest extends TestCase {

	public function test_the_template_names_every_field_by_the_handler_s_constants(): void {
		$template = (string) file_get_contents( dirname( __DIR__, 3 ) . '/templates/builder/graphic.php' );
		self::assertSame( 0, preg_match_all( '/\bname="[a-z_]/', $template ), 'no field named in the template\'s own words' );
		foreach ( array( 'ASK', 'FILE', 'BACK', 'KIT', 'DECK', 'NONCE' ) as $field ) {
			self::assertStringContainsString( 'name="<?php echo esc_attr( GraphicForm::' . $field . ' ); ?>"', $template, $field );
		}
	}

	public function test_the_handler_reads_each_field_by_its_constant(): void {
		$handler = (string) file_get_contents( dirname( __DIR__, 3 ) . '/src/Front/GraphicForm.php' );
		self::assertSame( 0, preg_match_all( "/(?:posted\\(|_POST\\[|_FILES\\[)\\s*'/", $handler ), 'no field read by its own words' );
		self::assertSame(
			array( 'cbuild_graphic_ask', 'cbuild_graphic_file', 'cbuild_graphic_back', 'cbuild_graphic_kit', 'cbuild_graphic_deck', '_wpnonce' ),
			array( GraphicForm::ASK, GraphicForm::FILE, GraphicForm::BACK, GraphicForm::KIT, GraphicForm::DECK, GraphicForm::NONCE ),
			'the names the forms have always sent'
		);
	}
}
