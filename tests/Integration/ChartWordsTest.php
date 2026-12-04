<?php
/**
 * What the Spec tables pages say of a chart's limits.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartWords;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S3-26: each limit a sentence names is the constant that holds it, said through a placeholder, so
 * a limit changed in one place is said in every language.
 */
final class ChartWordsTest extends IntegrationTestCase {

	/**
	 * Each code, the limit its sentence says and the constant that holds it.
	 *
	 * @return array<string, array{0: string, 1: string, 2: int}>
	 */
	public static function limits(): array {
		return array(
			"a maker's name" => array( SpecTableEditor::NAME_LONG, "The maker's name is too long. Use %s characters or fewer.", SpecTableEditor::MAX_NAME ),
			'a size'         => array( SpecTableEditor::SIZE_LONG, 'The size is too long. Use %s characters or fewer.', TableRow::MAX_SIZE ),
			'a source'       => array( SpecTableEditor::SOURCE_LONG, 'The source is too long. Use %s characters or fewer.', TableRow::MAX_SOURCE ),
			'a chart'        => array( SpecTableEditor::TOO_MANY, 'A chart holds %s sizes at most. Clear some rows.', SpecTableEditor::MAX_ROWS ),
		);
	}

	/**
	 * @dataProvider limits
	 *
	 * @param string $code    The problem's code.
	 * @param string $pattern The sentence to translate, its plural form: a count goes through `_n()` (UX-5, D-1798).
	 * @param int    $limit   The constant that holds the limit.
	 */
	public function test_a_limit_is_said_from_the_constant_that_holds_it( string $code, string $pattern, int $limit ): void {
		$asked = $this->asked( static fn(): string => ChartWords::problem( $code ) );
		self::assertSame( sprintf( $pattern, number_format_i18n( $limit ) ), $asked['said'] );
		self::assertContains( $pattern, $asked['msgids'], 'the sentence translated holds a placeholder, not the number' );
	}

	public function test_the_imports_size_says_the_same_limit_through_the_same_sentence(): void {
		$asked = $this->asked( static fn(): string => Sentences::rowProblem( SpecWriter::SIZE_LONG, '' ) );
		self::assertSame( sprintf( 'The size is too long. Use %s characters or fewer.', number_format_i18n( TableRow::MAX_SIZE ) ), $asked['said'] );
		self::assertContains( 'The size is too long. Use %s characters or fewer.', $asked['msgids'], "one sentence for a size's limit, the editor's and the import's" );
	}

	/**
	 * What a call says, and the sentences it asked WordPress to translate: a plural's by its plural form.
	 *
	 * @param callable(): string $call The call.
	 * @return array{said: string, msgids: list<string>}
	 */
	private function asked( callable $call ): array {
		$msgids = array();
		$heard  = static function ( string $translated, string $text, string $domain ) use ( &$msgids ): string {
			if ( 'creative-skateboard-builder' === $domain ) {
				$msgids[] = $text;
			}
			return $translated;
		};
		$plural = static function ( string $translated, string $single, string $plural, int $count, string $domain ) use ( &$msgids ): string {
			if ( 'creative-skateboard-builder' === $domain ) {
				$msgids[] = $plural;
			}
			return $translated;
		};
		add_filter( 'gettext', $heard, 10, 3 );
		add_filter( 'ngettext', $plural, 10, 5 );
		try {
			$said = $call();
		} finally {
			remove_filter( 'gettext', $heard, 10 );
			remove_filter( 'ngettext', $plural, 10 );
		}
		return array(
			'said'   => $said,
			'msgids' => $msgids,
		);
	}
}
