<?php
/**
 * A chart the editor refused, kept to draw again as it was typed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\TableDraft;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Routes a refused add or save's problems to the fields of its form: the name's to the name, every row's to the
 * sizes, each named by its place in the list (docs/ADMIN-KIT.md, D-641).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `SpecTablesScreen::errors()`, `problems()` and its `$refused`.
 */
final readonly class Refusal {

	/**
	 * A refusal.
	 *
	 * @since 1.7.0
	 *
	 * @param string                                                                                   $name  The name typed.
	 * @param list<array{size: string, source: string, read_on: string, specs: array<string, string>}> $rows  The rows typed.
	 * @param TableDraft                                                                               $draft What the editor found.
	 */
	public function __construct( public string $name, public array $rows, public TableDraft $draft ) {}

	/**
	 * Its first problem, as a sentence: what the form that adds a chart says.
	 *
	 * @since 1.7.0
	 */
	public function first(): string {
		return ChartWords::problem( $this->draft->problems[0]['code'] ?? '' );
	}

	/**
	 * The problems for the chart's form: the name's on its field, the rows' on the sizes, each row by its place in the
	 * list.
	 *
	 * @since 1.7.0
	 *
	 * @param array<int, int> $sent Each row's place in the list, by its place as typed, from 1.
	 */
	public function errors( array $sent ): Errors {
		$errors = Errors::none();
		$sizes  = array();
		foreach ( $this->problems() as $row => $sentences ) {
			foreach ( 0 === $row ? array() : $sentences as $sentence ) {
				/* translators: 1: a row's number in a maker's chart. 2: what is wrong with it. */
				$sizes[] = sprintf( __( 'Row %1$s: %2$s', 'creative-skateboard-builder' ), PlainNumber::of( $sent[ $row ] ?? $row ), $sentence );
			}
		}
		foreach ( $this->draft->problems as $problem ) {
			if ( 0 !== $problem['row'] ) {
				continue;
			}
			if ( SpecTableEditor::TOO_MANY === $problem['code'] ) {
				array_unshift( $sizes, ChartWords::problem( $problem['code'] ) );
			} else {
				$errors = $errors->with( 'name', ChartWords::problem( $problem['code'] ) );
			}
		}
		return array() === $sizes ? $errors : $errors->with( 'sizes', ListWords::sentencesOf( $sizes ) );
	}

	/**
	 * What is wrong, as sentences, by row from 1; 0 is the chart itself.
	 *
	 * @since 1.7.0
	 *
	 * @return array<int, list<string>>
	 */
	public function problems(): array {
		$problems = array();
		foreach ( $this->draft->problems as $problem ) {
			$key                           = SpecKey::tryFrom( $problem['field'] );
			$typed                         = $this->rows[ $problem['row'] - 1 ]['specs'][ $problem['field'] ] ?? '';
			$problems[ $problem['row'] ][] = null === $key
				? ChartWords::problem( $problem['code'] )
				: ChartWords::figure( Labels::spec( $key ), $typed, $problem['code'] );
		}
		return $problems;
	}
}
