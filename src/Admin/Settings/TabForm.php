<?php
/**
 * The Settings tab's form, as the admin kit describes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce > Settings > Builder in the admin kit's four cards (D-608): Where specs come from and Builds open, New
 * kits and Advanced: visitor requests shut with a summary. Each field is at the control the page with no script drew
 * for it, by the IDs the page's own helpers give (S3-1, S6-6, D-1175).
 *
 * @since 1.7.0
 */
final class TabForm {

	/**
	 * The terms in the Builds card, in its order.
	 */
	private const BUILDS = array( 'discount', 'coupons', 'recommended' );

	/**
	 * The terms in the New kits card, in its order.
	 */
	private const KITS = array( 'default_on', 'fee', 'lead_time', 'returns_notice' );

	/**
	 * The terms in the Advanced: visitor requests card, in its order.
	 */
	private const REQUESTS = array( 'rate', 'header' );

	/**
	 * The tab's form.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, string>                                      $terms  What each of the terms shows.
	 * @param list<array{attribute: string, spec: string, unit: string}> $lines  The mapping's lines to show.
	 * @param list<string>                                               $order  The sources, first wins.
	 * @param Errors                                                     $errors What was refused, by field.
	 */
	public static function of( array $terms, array $lines, array $order, Errors $errors ): Form {
		$fields = array( self::mapping( $lines ), self::order( $order ) );
		foreach ( array( ...self::BUILDS, ...self::KITS, ...self::REQUESTS ) as $name ) {
			$fields[] = Terms::field( $name, $terms[ $name ] ?? '' );
		}
		// What a shut card says it holds, in words with their units (the walkthrough of M15, finding 10).
		$fields[] = Field::says( 'kits_said', __( 'New kits', 'creative-skateboard-builder' ), Said::kits( $terms['fee'] ?? '', $terms['default_on'] ?? '' ) );
		$fields[] = Field::says( 'requests_said', __( 'Advanced: visitor requests', 'creative-skateboard-builder' ), Said::requests( $terms['rate'] ?? '' ) );
		return Form::of(
			'cbuild-settings',
			$fields,
			array(
				Card::of( 'specs', __( 'Where specs come from', 'creative-skateboard-builder' ), array( 'mapping', 'order' ) )->alwaysOpen(),
				Card::of( 'builds', __( 'Builds', 'creative-skateboard-builder' ), self::BUILDS )->alwaysOpen(),
				Card::of( 'kits', __( 'New kits', 'creative-skateboard-builder' ), self::KITS )->closed( 'kits_said' ),
				Card::of( 'requests', __( 'Advanced: visitor requests', 'creative-skateboard-builder' ), self::REQUESTS )->closed( 'requests_said' ),
			)
		)->failed( $errors )->leftToHost();
	}

	/**
	 * The attribute mapping: a list of rows whose unit shows only for a length.
	 *
	 * @param list<array{attribute: string, spec: string, unit: string}> $lines The lines to show.
	 */
	private static function mapping( array $lines ): Field {
		$units = array( '' => __( 'The spec\'s own', 'creative-skateboard-builder' ) ) + Choices::units();
		return Field::rows(
			'mapping',
			'cbuild_mapping',
			__( 'Attribute mapping', 'creative-skateboard-builder' ),
			array(
				Field::of( 'attribute', '[attribute]', __( 'Attribute', 'creative-skateboard-builder' ), 'text' )
					->rules( required: true, maxLength: AttributeMap::MAX_NAME )
					->help( /* translators: A field's help, 140 characters at most. */ __( 'One of the shop\'s attributes, such as pa_width, or the name of an attribute a product has of its own.', 'creative-skateboard-builder' ) ),
				Field::of( 'spec', '[spec]', __( 'Spec', 'creative-skateboard-builder' ), 'text' )
					->control( 'select' )
					->choices( Choices::specs() )
					->rules( required: true ),
				Field::of( 'unit', '[unit]', __( 'Unit', 'creative-skateboard-builder' ), 'text' )
					->control( 'select' )
					->choices( $units )
					->help( /* translators: A field's help, 140 characters at most. */ __( 'What a value with no unit of its own is in.', 'creative-skateboard-builder' ) )
					->visibleWhen( 'spec', Choices::lengths() ),
			),
			SettingsEditor::MAX_LINES
		)
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Read a spec from a product attribute the shop already fills in. A variation with no value of its own takes its parent\'s.', 'creative-skateboard-builder' ) )
			->words(
				__( 'Add a mapping', 'creative-skateboard-builder' ),
				__( 'Edit the mapping', 'creative-skateboard-builder' ),
				__( 'No attribute feeds a spec yet. Parts take their specs from their own fields and the makers\' charts. Add a mapping to read a spec, such as the deck\'s width, from an attribute.', 'creative-skateboard-builder' ),
				__( 'The mapping holds 50 lines at most.', 'creative-skateboard-builder' )
			)
			->distinct( array( 'attribute', 'spec' ), __( 'This attribute already feeds this spec.', 'creative-skateboard-builder' ) )
			->listed( $lines )
			->at( Ids::mapping( 1 ) . '-attribute' );
	}

	/**
	 * Which source wins: a fixed set of the three sources, only moved.
	 *
	 * @param list<string> $order The sources, first wins.
	 */
	private static function order( array $order ): Field {
		$sources = Choices::sources();
		return Field::rows(
			'order',
			'cbuild_order',
			__( 'Which source wins', 'creative-skateboard-builder' ),
			array( Field::of( 'source', '[source]', __( 'Source', 'creative-skateboard-builder' ), 'text' )->control( 'select' )->choices( $sources ) ),
			count( $sources )
		)
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Where two sources say different things, the one placed first is used, and the Catalogue check lists the part.', 'creative-skateboard-builder' ) )
			->words( '', '', '', '' )
			/* translators: 1: a source of a part's specs, such as The part's own field. 2: its new place in the order. 3: how many sources there are. */
			->fixed( __( '%1$s is now source %2$d of %3$d.', 'creative-skateboard-builder' ) )
			->listed( array_map( static fn( string $name ): array => array( 'source' => $name ), $order ) )
			->at( Ids::order( 0 ) );
	}
}
