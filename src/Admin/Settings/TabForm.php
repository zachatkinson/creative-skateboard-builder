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
use CreativeBranding\SkateboardBuilder\Admin\Form\RowEdits;
use CreativeBranding\SkateboardBuilder\Admin\Form\Rows;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsField;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\SettingsFields;
use CreativeBranding\SkateboardBuilder\Words\CountWords;
use CreativeBranding\SkateboardBuilder\Words\NoGraphicDeckWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce > Settings > Builder in the admin kit's seven cards (D-608, D-2396): Where specs come from and Builds
 * open, New kits, Kit features (1.10.0, D-2492), Shoppers' own graphics, Proofs, approval and printing (1.10.0,
 * D-2200) and Advanced: visitor requests shut with a summary. Each field is at the control the page with no script drew for it, by the IDs the page's own helpers give (S3-1, S6-6, D-1175), its cards
 * as `Cards` describes them (D-1181).
 *
 * @since 1.7.0
 */
final class TabForm {

	/**
	 * The read-only line of how many graphics the site keeps (#297, D-2732).
	 */
	private const string KEPT = 'graphics_kept';

	/**
	 * The read-only line of the plugin's own reasons to refuse a graphic, quoted to copy (#363).
	 */
	private const string REASONS_OWN = 'graphic_refusals_own';

	/**
	 * The tab's form.
	 *
	 * @since 1.7.0
	 * @since 1.9.0 The site's upload limit, `$cap`.
	 *
	 * @param array<string, string>                                      $terms  What each of the terms shows.
	 * @param list<array{attribute: string, spec: string, unit: string}> $lines  The mapping's lines to show.
	 * @param list<string>                                               $order  The sources, first wins.
	 * @param Errors                                                     $errors What was refused, by field.
	 * @param UploadCap|null                                             $cap    The site's upload limit, said on the Largest file where it holds it (D-2486); null for none.
	 * @param SiteCount|null                                             $kept   From 1.10.0, how many graphics no order holds the site keeps, said after Graphics the site keeps (#297, D-2732); null for none.
	 * @param bool                                                       $unused From 1.10.0, whether no deck takes a shopper's graphic and none is stored: the graphics' cards then say so in their summaries (D-2770).
	 */
	public static function of( array $terms, array $lines, array $order, Errors $errors, ?UploadCap $cap = null, ?SiteCount $kept = null, bool $unused = false ): Form {
		$cards     = Cards::all();
		$fields    = array( self::mapping( $lines ), self::order( $order ) );
		$described = Terms::described();
		foreach ( $cards as $card ) {
			foreach ( $card['terms'] as $name ) {
				// Each from the terms described once, not described again a field (the 1.11.0 audit's ALL-A-8, D-3316).
				$fields[] = TermField::of( $name, $described[ $name ], $terms[ $name ] ?? '', $cap );
			}
		}
		// What a shut card says it holds, in words with their units (the walkthrough of M15, finding 10).
		$fields[] = Field::says( 'kits_said', $cards[ Cards::KITS ]['title'], CardSummaries::kits( $terms['fee'] ?? '', $terms['default_on'] ?? '' ) );
		$fields[] = Field::says( 'switches_said', $cards[ SwitchTermFields::CARD ]['title'], SwitchTermFields::summary( $terms ) );
		$fields[] = Field::says( 'graphics_said', $cards[ GraphicTermFields::CARD ]['title'], $unused ? NoGraphicDeckWords::line() : GraphicTermFields::summary( $terms ) );
		$fields[] = Field::says( 'printing_said', $cards[ PrintTermFields::CARD ]['title'], $unused ? NoGraphicDeckWords::line() : PrintTermFields::summary( $terms ) );
		$fields[] = Field::says( 'requests_said', $cards[ Cards::REQUESTS ]['title'], CardSummaries::requests( $terms[ SettingsFields::RATE ] ?? '' ) );
		$graphics = $cards[ GraphicTermFields::CARD ]['terms'];
		if ( null !== $kept ) {
			// Read-only, after the field it counts against (#297, D-2732).
			$fields[] = Field::says( self::KEPT, __( 'Kept now', 'creative-skateboard-builder' ), CountWords::kept( $kept ) );
			$at       = (int) array_search( UploadLimits::SITE_KEY, $graphics, true );
			array_splice( $graphics, $at + 1, 0, array( self::KEPT ) );
		}
		// The plugin's three, quoted to copy under the field, as the page's note quotes them: too long for a help (#363).
		$fields[]   = Field::says( self::REASONS_OWN, __( 'The plugin\'s own reasons', 'creative-skateboard-builder' ), PluginReasons::quoted() );
		$printing   = $cards[ PrintTermFields::CARD ]['terms'];
		$printing[] = self::REASONS_OWN;
		return Form::of(
			'cbuild-settings',
			$fields,
			array(
				self::card( $cards, Cards::SPECS, array( 'mapping', 'order' ) )->alwaysOpen(),
				self::card( $cards, Cards::PRICING, $cards[ Cards::PRICING ]['terms'] )->alwaysOpen(),
				self::card( $cards, Cards::KITS, $cards[ Cards::KITS ]['terms'] )->closed( 'kits_said' ),
				self::card( $cards, SwitchTermFields::CARD, $cards[ SwitchTermFields::CARD ]['terms'] )->closed( 'switches_said' ),
				self::card( $cards, GraphicTermFields::CARD, $graphics )->closed( 'graphics_said' ),
				self::card( $cards, PrintTermFields::CARD, $printing )->closed( 'printing_said' ),
				self::card( $cards, Cards::REQUESTS, $cards[ Cards::REQUESTS ]['terms'] )->closed( 'requests_said' ),
			)
		)->failed( $errors )->leftToHost();
	}

	/**
	 * One of the cards, titled as `Cards` says, and saying under its heading what the page says under it, in a help's
	 * length (Cowork's 1.11.0 review, #363).
	 *
	 * @param array<string, array{title: string, desc: string, help?: string, terms: list<string>}> $cards The cards, as `Cards::all()` gives them.
	 * @param string                                                                                $key   The card's key.
	 * @param list<string>                                                                          $held  Its fields' ids, in order.
	 */
	private static function card( array $cards, string $key, array $held ): Card {
		$about = $cards[ $key ];
		return Card::of( $key, $about['title'], $held )->help( $about['help'] ?? $about['desc'] );
	}

	/**
	 * The attribute mapping: a list of rows whose unit shows only for a length.
	 *
	 * @param list<array{attribute: string, spec: string, unit: string}> $lines The lines to show.
	 */
	private static function mapping( array $lines ): Field {
		$units = array( '' => __( 'The spec\'s own', 'creative-skateboard-builder' ) ) + Choices::units();
		$rows  = Rows::of(
			'mapping',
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
			->editedBy(
				RowEdits::of()
					->words(
						__( 'Add a mapping', 'creative-skateboard-builder' ),
						__( 'Edit the mapping', 'creative-skateboard-builder' ),
						__( 'No attribute feeds a spec yet. Parts take their specs from their own fields and the makers\' charts. Add a mapping to read a spec, such as the deck\'s width, from an attribute.', 'creative-skateboard-builder' ),
						/* translators: %s: the most lines the mapping holds, such as 50. */
						sprintf( __( 'The mapping holds %s lines at most.', 'creative-skateboard-builder' ), PlainNumber::of( SettingsEditor::MAX_LINES ) )
					)
					->distinct( array( 'attribute', 'spec' ), __( 'This attribute already feeds this spec.', 'creative-skateboard-builder' ) )
			)
			->listed( $lines );
		return RowsField::of( $rows, Controls::MAPPING, __( 'Attribute mapping', 'creative-skateboard-builder' ) )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Read a spec from a product attribute the shop already fills in. A variation with no value of its own takes its parent\'s.', 'creative-skateboard-builder' ) )
			->at( Controls::mapping( 1 ) . '-attribute' );
	}

	/**
	 * Which source wins: a fixed set of the three sources, only moved.
	 *
	 * @param list<string> $order The sources, first wins.
	 */
	private static function order( array $order ): Field {
		$sources = Choices::sources();
		$rows    = Rows::of( 'order', array( Field::of( 'source', '[source]', __( 'Source', 'creative-skateboard-builder' ), 'text' )->control( 'select' )->choices( $sources ) ), count( $sources ) )
			->editedBy(
				RowEdits::of()
					->words( '', '', '', '' )
					->fixed( /* translators: 1: a source of a part's specs, such as The part's own field. 2: its new place in the order. 3: how many sources there are. */ __( '%1$s is now source %2$d of %3$d.', 'creative-skateboard-builder' ) )
			)
			->listed( array_map( static fn( string $name ): array => array( 'source' => $name ), $order ) );
		return RowsField::of( $rows, Controls::ORDER, SourceOrderWords::label() )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Where two sources say different things, the one placed first is used, and the Catalogue check lists the part.', 'creative-skateboard-builder' ) )
			->at( Controls::order( 0 ) );
	}
}
