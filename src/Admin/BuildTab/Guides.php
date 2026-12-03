<?php
/**
 * The Build tab's Width guide and Wheel guide cards.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\{Card, Field, RowEdits, Rows};
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WheelGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Front\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The two guides kept in the settings document: the width guide's shoe sizes and deck widths (1.2.0, #114, D-350), and
 * the wheel guide's sizes a riding style (1.3.0, #134), each with the builder's own where the kit has none.
 *
 * @since 1.6.0
 */
final class Guides {

	/**
	 * The width guide's first field, which a notice of its section leads to (C-92).
	 */
	public const WIDTH_FIRST = 'guide_shown';

	/**
	 * The width guide's list of rows, which a refused row is summed up on.
	 */
	public const WIDTH_ROWS = 'guide_rows';

	/**
	 * The wheel guide's first field, which a notice of its section leads to (C-92).
	 */
	public const WHEELS_FIRST = 'wheels_' . RidingStyle::Street->value . '_from';

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The Width guide section's fields (1.2.0, #114, D-350): whether the guide is shown, whether it has the builder's
	 * rows, and a group for each row, twelve at most. A kit with the builder's rows shows them in the rows, to start
	 * the shop's own from. The rows it has, and one empty one, are shown; the rest wait, hidden, for Add a row.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden?: bool, remove?: string}>
	 */
	public function width( array $document ): array {
		$id      = Cards::IDS . '-' . Cards::GUIDE;
		$name    = Cards::FIELD . '[settings][width_guide]';
		$guide   = is_array( $document['width_guide'] ?? null ) ? $document['width_guide'] : array();
		$plugins = ! isset( $guide['rows'] );
		$rows    = $plugins ? self::pluginRows() : Cards::rows( $guide, 'rows' );
		$groups  = array(
			Cards::group(
				$id . '-fields',
				array(
					$this->fields->field(
						$id . '-shown',
						$name . '[shown]',
						self::label( 'width_guide.shown' ),
						'checkbox',
						Switches::on( $guide, 'shown' ),
						array( 'note' => self::shownHelp() )
					),
					$this->fields->field(
						$id . '-plugins',
						$name . '[plugins]',
						self::label( 'width_guide.plugins' ),
						'checkbox',
						$plugins ? '1' : '',
						array( 'note' => __( 'The builder\'s rows go by US shoe size and are shown in the shopper\'s language. Ticked, the rows below are not saved: untick it to save your own. With no rows, the guide has the builder\'s.', 'creative-skateboard-builder' ) )
					),
				)
			),
		);
		for ( $at = 0; $at < SizeGuide::MAX_ROWS; ++$at ) {
			$groups[] = $this->row( $at, $rows[ $at ] ?? array(), $at >= count( $rows ) + 1 );
		}
		return $groups;
	}

	/**
	 * The Wheel guide section's fields (1.3.0, #134): a group a riding style, with its smallest and largest wheel. A
	 * style the kit gives no sizes shows empty fields, and its note says the builder's sizes it then has.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function wheels( array $document ): array {
		$id     = Cards::IDS . '-' . Cards::WHEELS;
		$name   = Cards::FIELD . '[settings][wheel_guide]';
		$rows   = self::styles( $document );
		$groups = array();
		foreach ( RidingStyle::cases() as $style ) {
			$row      = $rows[ $style->value ] ?? array();
			$plugins  = WheelGuide::plugins()->span( $style );
			$groups[] = Cards::group(
				$id . '-' . $style->value,
				array(
					$this->fields->field( $id . '-' . $style->value . '-from', $name . '[' . $style->value . '][from]', Labels::labelled( self::label( 'wheel.from' ), Labels::sign( Unit::Millimetre ) ), 'text', Cards::measure( $row['from'] ?? '' ) ),
					$this->fields->field(
						$id . '-' . $style->value . '-to',
						$name . '[' . $style->value . '][to]',
						Labels::labelled( self::label( 'wheel.to' ), Labels::sign( Unit::Millimetre ) ),
						'text',
						Cards::measure( $row['to'] ?? '' ),
						/* translators: 1: the smallest wheel size the builder recommends, such as 50 mm. 2: the largest, such as 54 mm. */
						array( 'note' => sprintf( __( 'Leave both empty for the builder\'s %1$s to %2$s. Leave this one empty for the smallest alone.', 'creative-skateboard-builder' ), Words::measure( $plugins->from ), Words::measure( $plugins->to ?? $plugins->from ) ) )
					),
				),
				Words::style( $style )
			);
		}
		return $groups;
	}

	/**
	 * The Width guide card: the shop's own rows shown while the builder's are not chosen.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function widthForm( array $settings ): array {
		$guide   = is_array( $settings['width_guide'] ?? null ) ? $settings['width_guide'] : array();
		$plugins = ! isset( $guide['rows'] );
		$shownOn = '1' === Switches::on( $guide, 'shown' );
		$rows    = $plugins ? self::pluginRows() : Cards::rows( $guide, 'rows' );
		$fields  = array(
			Cards::toggle( 'guide_shown', 'settings.width_guide.shown', self::label( 'width_guide.shown' ), $shownOn ? '1' : '' )
				->help( self::shownHelp() ),
			Cards::toggle( 'guide_plugins', 'settings.width_guide.plugins', self::label( 'width_guide.plugins' ), $plugins ? '1' : '' )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'By US shoe size, in the shopper\'s language. Turn it off to show and save rows of your own.', 'creative-skateboard-builder' ) ),
			self::rowsField( $rows ),
			Field::says(
				'guide_said',
				self::title( Cards::GUIDE ),
				match ( true ) {
					! $shownOn => __( 'Hidden', 'creative-skateboard-builder' ),
					$plugins   => __( 'The builder\'s rows', 'creative-skateboard-builder' ),
					/* translators: %d: how many rows of its own the width guide has. */
					default    => sprintf( _n( '%d row of your own', '%d rows of your own', count( $rows ), 'creative-skateboard-builder' ), count( $rows ) ),
				}
			),
		);
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'guide_card', self::title( Cards::GUIDE ), array( 'guide_shown', 'guide_plugins', 'guide_rows' ) )->closed( 'guide_said' ),
		);
	}

	/**
	 * The Wheel guide card: a pair of sizes a riding style, the builder's as placeholders.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function wheelsForm( array $settings ): array {
		$millimetres = Labels::sign( Unit::Millimetre );
		$kept        = self::styles( $settings );
		$fields      = array();
		$styles      = array();
		$own         = 0;
		foreach ( RidingStyle::cases() as $style ) {
			$row      = $kept[ $style->value ] ?? array();
			$span     = WheelGuide::plugins()->span( $style );
			$own     += array() === $row ? 0 : 1;
			$label    = Words::style( $style );
			$path     = 'settings.wheel_guide.' . $style->value;
			$fields[] = Cards::typed( 'wheels_' . $style->value . '_from', $path . '.from', sprintf( /* translators: %s: a riding style, such as Street. */ __( '%s, smallest wheel', 'creative-skateboard-builder' ), $label ), $row['from'] ?? '' )
				->suffix( $millimetres )
				->placeholder( Labels::typed( $span->from->decimal() ) );
			$fields[] = Cards::typed( 'wheels_' . $style->value . '_to', $path . '.to', sprintf( /* translators: %s: a riding style, such as Street. */ __( '%s, largest wheel', 'creative-skateboard-builder' ), $label ), $row['to'] ?? '' )
				->suffix( $millimetres )
				->placeholder( Labels::typed( ( $span->to ?? $span->from )->decimal() ) );
			$styles[] = 'wheels_' . $style->value . '_from';
			$styles[] = 'wheels_' . $style->value . '_to';
		}
		$fields[] = Field::says(
			'wheels_said',
			self::title( Cards::WHEELS ),
			0 === $own
				? __( 'The builder\'s sizes', 'creative-skateboard-builder' )
				/* translators: %d: how many riding styles have wheel sizes of the kit's own. */
				: sprintf( _n( 'Your own sizes for %d style', 'Your own sizes for %d styles', $own, 'creative-skateboard-builder' ), $own )
		);
		$card = Card::of( 'wheels_card', self::title( Cards::WHEELS ), $styles )
			->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'Leave a style empty for the builder\'s sizes, from published wheel guides.', 'creative-skateboard-builder' ) )
			->closed( 'wheels_said' );
		return array(
			'fields' => $fields,
			'card'   => $card,
		);
	}

	/**
	 * Whether the width guide's rows were typed in while "Use the builder's rows" was ticked, so they are not saved. The
	 * script unticks the box as a row is typed in; without it, the rows come back as typed, and are held to the plugin's
	 * rows as the editor drew them. A row left empty is no row.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $sent The tab's fields.
	 */
	public static function typedOver( array $sent ): bool {
		$settings = is_array( $sent['settings'] ?? null ) ? $sent['settings'] : array();
		$guide    = is_array( $settings['width_guide'] ?? null ) ? $settings['width_guide'] : array();
		if ( '' === Cards::text( $guide, 'plugins' ) || ! is_array( $guide['rows'] ?? null ) ) {
			return false;
		}
		$typed = array();
		foreach ( $guide['rows'] as $row ) {
			$row    = is_array( $row ) ? $row : array();
			$fields = array( Cards::text( $row, 'shoe' ), Cards::text( $row, 'from' ), Cards::text( $row, 'to' ) );
			if ( array( '', '', '' ) !== $fields ) {
				$typed[] = $fields;
			}
		}
		$drawn = array_map( static fn( array $row ): array => array( $row['shoe'], Cards::measure( $row['from'] ), Cards::measure( $row['to'] ) ), self::pluginRows() );
		return $typed !== $drawn;
	}

	/**
	 * A row of the width guide with no script, hidden till Add a row where it is past the rows the kit has and one.
	 *
	 * @param int          $at     The row's place.
	 * @param array<mixed> $row    The row.
	 * @param bool         $hidden Whether it waits, hidden, for Add a row.
	 * @return array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden: bool, remove: string}
	 */
	private function row( int $at, array $row, bool $hidden ): array {
		$id   = Cards::IDS . '-' . Cards::GUIDE . '-rows-' . $at;
		$name = Cards::FIELD . '[settings][width_guide][rows][' . $at . ']';
		/* translators: %d: the row's number in the chart. */
		$legend = sprintf( __( 'Row %d', 'creative-skateboard-builder' ), $at + 1 );
		return Cards::group(
			$id,
			array(
				$this->fields->field( $id . '-shoe', $name . '[shoe]', self::label( 'shoe' ), 'text', Cards::text( $row, 'shoe' ), array( 'max' => SizeGuide::MAX_SHOE ) ),
				$this->fields->field( $id . '-from', $name . '[from]', Labels::labelled( self::label( 'from' ), Labels::sign( Unit::Inch ) ), 'text', Cards::measure( $row['from'] ?? '' ) ),
				$this->fields->field(
					$id . '-to',
					$name . '[to]',
					Labels::labelled( self::label( 'to' ), Labels::sign( Unit::Inch ) ),
					'text',
					Cards::measure( $row['to'] ?? '' ),
					array( 'note' => __( 'Leave it empty for that width and wider.', 'creative-skateboard-builder' ) )
				),
			),
			$legend
		) + array(
			'hidden' => $hidden,
			'remove' => __( 'Remove', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The width guide's rows in the admin kit's form, a list of the shop's own.
	 *
	 * @param list<array<mixed>> $rows The rows to show.
	 */
	private static function rowsField( array $rows ): Field {
		$inches = Labels::sign( Unit::Inch );
		$list   = Rows::of(
			'guide_rows',
			array(
				Field::of( 'shoe', '[shoe]', self::label( 'shoe' ), 'text' )->rules( required: true, maxLength: SizeGuide::MAX_SHOE ),
				Field::of( 'from', '[from]', self::label( 'from' ), 'text' )->suffix( $inches )->rules( required: true ),
				Field::of( 'to', '[to]', self::label( 'to' ), 'text' )->suffix( $inches )->help( /* translators: A field's help, 140 characters at most. */ __( 'Leave it empty for that width and wider.', 'creative-skateboard-builder' ) ),
			),
			SizeGuide::MAX_ROWS
		)
			->editedBy(
				RowEdits::of()
					->words(
						__( 'Add a row', 'creative-skateboard-builder' ),
						__( 'Edit the row', 'creative-skateboard-builder' ),
						__( 'The guide has no rows of your own yet. Add a row for each shoe size, the smallest first.', 'creative-skateboard-builder' ),
						/* translators: %d: the most rows the width guide takes, 12. */
						sprintf( __( 'The guide holds %d rows at most.', 'creative-skateboard-builder' ), SizeGuide::MAX_ROWS )
					)
					/* translators: 1: a US shoe size, such as 9. 2: the row's new place in the guide. 3: how many rows the guide has. */
					->ordered( __( 'Shoe size %1$s is now row %2$d of %3$d.', 'creative-skateboard-builder' ) )
			)
			->listed(
				array_map(
					static fn( array $row ): array => array(
						'shoe' => Cards::text( $row, 'shoe' ),
						'from' => Cards::measure( $row['from'] ?? '' ),
						'to'   => Cards::measure( $row['to'] ?? '' ),
					),
					$rows
				)
			);
		return Field::rows( $list, Cards::name( 'settings.width_guide.rows' ), __( 'Your rows', 'creative-skateboard-builder' ) )
			->visibleWhen( 'guide_plugins', array( 'false' ) )
			->at( Cards::IDS . '-' . Cards::GUIDE . '-rows-0-shoe' );
	}

	/**
	 * The wheel guide's rows the kit has, by riding style.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array<string, array<mixed>>
	 */
	private static function styles( array $settings ): array {
		$rows = array();
		foreach ( Cards::rows( is_array( $settings['wheel_guide'] ?? null ) ? $settings['wheel_guide'] : array(), 'rows' ) as $row ) {
			$rows[ Cards::text( $row, 'style' ) ] = $row;
		}
		return $rows;
	}

	/**
	 * The plugin's rows of the width guide, as the editor starts from them.
	 *
	 * @return list<array{shoe: string, from: string, to: string}>
	 */
	private static function pluginRows(): array {
		return array_map(
			static fn( array $row ): array => array(
				'shoe' => $row['shoe'],
				'from' => $row['from']->decimal(),
				'to'   => null === $row['to'] ? '' : $row['to']->decimal(),
			),
			WidthGuide::defaults()
		);
	}

	/**
	 * A guide field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88,
	 * D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key: `width_guide.shown` or `.plugins`, a width row's `shoe`, `from` or `to`, or a
	 *                    wheel row's `wheel.from` or `wheel.to`.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'width_guide.shown'   => __( 'Show the width guide', 'creative-skateboard-builder' ),
			'width_guide.plugins' => __( 'Use the builder\'s rows', 'creative-skateboard-builder' ),
			'shoe'                => __( 'Shoe size', 'creative-skateboard-builder' ),
			'from'                => __( 'Deck width from', 'creative-skateboard-builder' ),
			'to'                  => __( 'Deck width to', 'creative-skateboard-builder' ),
			'wheel.from'          => __( 'Smallest wheel', 'creative-skateboard-builder' ),
			default               => __( 'Largest wheel', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * A guide card's title, said once for its section, its card and a save's notices (the cohesion review's C-88 and
	 * C-91, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $card `Cards::GUIDE` or `Cards::WHEELS`.
	 */
	public static function title( string $card ): string {
		return Cards::WHEELS === $card ? __( 'Wheel guide', 'creative-skateboard-builder' ) : __( 'Width guide', 'creative-skateboard-builder' );
	}

	/**
	 * What Show the width guide does, the same beside the box with no script and under the admin kit's switch.
	 */
	private static function shownHelp(): string {
		return /* translators: A field's help, 140 characters at most. */ __( 'Off, the guide is left out of the page, and its rows are kept.', 'creative-skateboard-builder' );
	}
}
