<?php
/**
 * The Spec tables pages' forms, as the admin kit describes them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the two forms of the Spec tables pages for the admin kit, each with what was refused on its fields: the
 * one that adds a chart, its name alone under the page's heading, and a chart's own, its name and its sizes (D-641).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `SpecTablesScreen::adding()`, `chartForm()` and `name()`.
 */
final class ChartForms {

	/**
	 * The form that adds a chart.
	 *
	 * @since 1.7.0
	 *
	 * @param Refusal|null $refused The add refused, or null.
	 */
	public static function adding( ?Refusal $refused ): Form {
		$errors = null === $refused ? Errors::none() : Errors::none()->with( 'name', $refused->first() );
		return Form::of(
			'cbuild-chart-add',
			array( self::name( $refused->name ?? '' ) ),
			// No card: the page's own heading, Add a chart, is the form's.
			array()
		)->failed( $errors );
	}

	/**
	 * A chart's form: its name, and its sizes as a list whose columns are the server's.
	 *
	 * @since 1.7.0
	 *
	 * @param string                                                                                   $name    The maker's name.
	 * @param list<array{size: string, source: string, read_on: string, specs: array<string, string>}> $rows    The rows, the blank ones among them.
	 * @param Refusal|null                                                                             $refused The save refused, or null.
	 */
	public static function chart( string $name, array $rows, ?Refusal $refused ): Form {
		$sizes = SizesField::of( $rows );
		return Form::of(
			'cbuild-chart',
			array( self::name( $name ), $sizes['field'] ),
			array(
				Card::of( 'chart', __( 'Chart', 'creative-skateboard-builder' ), array( 'name' ) )->alwaysOpen(),
				Card::of( 'sizes', __( 'Sizes', 'creative-skateboard-builder' ), array( 'sizes' ) )->alwaysOpen()
					->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'A row a size, from the maker\'s chart. Leave a figure blank where the maker gives none.', 'creative-skateboard-builder' ) ),
			)
		)->failed( null === $refused ? Errors::none() : $refused->errors( $sizes['sent'] ) );
	}

	/**
	 * The maker's name, as the server's form names its input.
	 *
	 * @param string $name The name.
	 */
	private static function name( string $name ): Field {
		return Field::of( 'name', 'cbuild_name', __( 'Maker\'s name', 'creative-skateboard-builder' ), 'text' )
			->rules( required: true, maxLength: SpecTableEditor::MAX_NAME )
			->value( $name )
			->at( 'cbuild-name' );
	}
}
