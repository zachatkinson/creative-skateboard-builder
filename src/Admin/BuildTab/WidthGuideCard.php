<?php
/**
 * The Build tab's Width guide card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\{Card, Field, RowEdits, Rows, RowsField};
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\LimitWords;
use CreativeBranding\SkateboardBuilder\Admin\UnitLabel;
use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use CreativeBranding\SkateboardBuilder\Words\WidthHelpWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws the width guide kept in the settings document, its shoe sizes and deck widths (1.2.0, #114, D-350), with the
 * builder's own rows where the kit has none, and tells a save when rows were typed over the builder's (the cohesion
 * review's C-93, D-1233).
 *
 * @since 1.7.0 From `Guides` (1.6.0).
 */
final class WidthGuideCard {

	/**
	 * The card's first field, which a notice of its section leads to (C-92).
	 */
	public const string FIRST = 'guide_shown';

	/**
	 * The card's list of rows, which a refused row is summed up on.
	 */
	public const string ROWS = 'guide_rows';

	/**
	 * The most common adult width's path among the tab's fields (1.13.0, #381, D-3887).
	 */
	private const string COMMON = 'settings.' . CommonWidth::KEY;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The Width guide section's fields (1.2.0, #114, D-350): whether the guide is shown, whether it has the builder's
	 * rows, and a group for each row, twelve at most. A kit with the builder's rows shows them in the rows, to start
	 * the shop's own from. The rows it has, and one empty one, are shown; the rest wait, hidden, for Add a row.
	 *
	 * @since 1.7.0 From `Guides` (1.6.0).
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden?: bool, remove?: string, removeNamed?: string}>
	 */
	public function groups( array $document ): array {
		$id                             = Cards::IDS . '-' . Cards::GUIDE;
		$name                           = Cards::FIELD . '[settings][width_guide]';
		list( $guide, $plugins, $rows ) = self::kept( $document );
		$groups                         = array(
			Cards::group(
				$id . '-fields',
				array(
					$this->fields->field(
						$id . '-shown',
						$name . '[shown]',
						self::label( 'width_guide.shown' ),
						'checkbox',
						SwitchBox::value( $guide, 'shown' ),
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
					// From 1.13.0, the width "I don't know the size" names (#381, D-3887).
					$this->fields->field(
						Cards::at( self::COMMON ),
						Cards::name( self::COMMON ),
						UnitLabel::of( self::label( CommonWidth::KEY ), Labels::sign( Unit::Inch ) ),
						'text',
						Cards::measure( $document[ CommonWidth::KEY ] ?? '' ),
						array( 'note' => self::commonNote() )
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
	 * The Width guide card: the shop's own rows shown while the builder's are not chosen.
	 *
	 * @since 1.7.0 From `Guides` (1.6.0).
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( array $settings ): array {
		list( $guide, $plugins, $rows ) = self::kept( $settings );
		$shownOn                        = '1' === SwitchBox::value( $guide, 'shown' );
		$fields                         = array(
			Cards::toggle( self::FIRST, 'settings.width_guide.shown', self::label( 'width_guide.shown' ), $shownOn ? '1' : '' )
				->help( self::shownHelp() ),
			Cards::toggle( 'guide_plugins', 'settings.width_guide.plugins', self::label( 'width_guide.plugins' ), $plugins ? '1' : '' )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'By US shoe size, in the shopper\'s language. Turn it off to show and save rows of your own.', 'creative-skateboard-builder' ) ),
			self::rowsField( $rows ),
			Cards::typed( 'guide_common', self::COMMON, self::label( CommonWidth::KEY ), $settings[ CommonWidth::KEY ] ?? '' )
				->suffix( Labels::sign( Unit::Inch ) )
				->help( sprintf( /* translators: 1: the deck widths it takes, such as 5″ to 12″. 2: a deck width, such as 8.25″. A field's help, 140 characters at most. */ __( 'From %1$s. Suggested to a shopper who does not know their size. Leave it empty for %2$s.', 'creative-skateboard-builder' ), self::widths(), self::common() ) ),
			Field::says(
				'guide_said',
				self::title(),
				match ( true ) {
					! $shownOn => __( 'Hidden', 'creative-skateboard-builder' ),
					$plugins   => __( 'The builder\'s rows', 'creative-skateboard-builder' ),
					/* translators: %s: how many rows of its own the width guide has. */
					default    => sprintf( _n( '%s row of your own', '%s rows of your own', count( $rows ), 'creative-skateboard-builder' ), number_format_i18n( count( $rows ) ) ),
				}
			),
		);
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'guide_card', self::title(), array( self::FIRST, 'guide_plugins', self::ROWS, 'guide_common' ) )->closed( 'guide_said' ),
		);
	}

	/**
	 * Whether the width guide's rows were typed in while "Use the builder's rows" was ticked, so they are not saved. The
	 * script unticks the box as a row is typed in; without it, the rows come back as typed, and are held to the plugin's
	 * rows as the editor drew them. A row left empty is no row.
	 *
	 * @since 1.7.0 From `Guides` (1.6.0).
	 *
	 * @param array<mixed> $sent The tab's fields.
	 */
	public static function typedOver( array $sent ): bool {
		$settings = is_array( $sent['settings'] ?? null ) ? $sent['settings'] : array();
		$guide    = is_array( $settings[ SettingsDocumentKeys::WIDTH_GUIDE ] ?? null ) ? $settings[ SettingsDocumentKeys::WIDTH_GUIDE ] : array();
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
	 * A width guide field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's
	 * C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key: `width_guide.shown` or `.plugins`, `common_width` (1.13.0), or a row's `shoe`,
	 *                    `from` or `to`.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'width_guide.shown'   => __( 'Show the width guide', 'creative-skateboard-builder' ),
			'width_guide.plugins' => __( 'Use the builder\'s rows', 'creative-skateboard-builder' ),
			CommonWidth::KEY      => __( 'Most common adult width', 'creative-skateboard-builder' ),
			'shoe'                => __( 'Shoe size', 'creative-skateboard-builder' ),
			'from'                => __( 'Deck width from', 'creative-skateboard-builder' ),
			default               => __( 'Deck width to', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The note under the most common adult width (1.13.0, #381, D-3887).
	 */
	private static function commonNote(): string {
		/* translators: 1: the choice beside the deck step's widths that opens the sizing chart, as the builder labels it: I don't know. 2: the deck widths it takes, such as 5″ to 12″. 3: a deck width, such as 8.25″. */
		return sprintf( __( 'The width the deck step suggests to a shopper who does not know their size, in the sizing chart "%1$s" opens, from %2$s. Leave it empty for %3$s.', 'creative-skateboard-builder' ), WidthHelpWords::summary(), self::widths(), self::common() );
	}

	/**
	 * The widths the most common adult width takes, from the domain's limits, said alike in its note and its help (the
	 * 1.13.0 release audit's ADM-1 and ADM-3, D-3895).
	 */
	private static function widths(): string {
		return LimitWords::range( SizeGuide::NARROWEST, SizeGuide::WIDEST, Unit::Inch );
	}

	/**
	 * The width a kit with none names, as the notes say it.
	 */
	private static function common(): string {
		return MeasureWords::measure( Measure::inches( CommonWidth::DEFAULT ) );
	}

	/**
	 * The card's title, said once for its section, its card and a save's notices (C-88, C-91, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function title(): string {
		return __( 'Width guide', 'creative-skateboard-builder' );
	}

	/**
	 * The width guide as the kit keeps it: its document, whether it has the builder's rows, and the rows to show, read
	 * once for both forms (the cohesion review's C-93, D-1233).
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{0: array<mixed>, 1: bool, 2: list<array<mixed>>}
	 */
	private static function kept( array $settings ): array {
		$guide   = is_array( $settings[ SettingsDocumentKeys::WIDTH_GUIDE ] ?? null ) ? $settings[ SettingsDocumentKeys::WIDTH_GUIDE ] : array();
		$plugins = ! isset( $guide['rows'] );
		return array( $guide, $plugins, $plugins ? self::pluginRows() : Cards::rows( $guide, 'rows' ) );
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
		/* translators: %s: the row's number in the chart. */
		$legend = sprintf( __( 'Row %s', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ) );
		return Cards::group(
			$id,
			array(
				$this->fields->field( $id . '-shoe', $name . '[shoe]', self::label( 'shoe' ), 'text', Cards::text( $row, 'shoe' ), array( 'max' => SizeGuide::MAX_SHOE ) ),
				$this->fields->field( $id . '-from', $name . '[from]', UnitLabel::of( self::label( 'from' ), Labels::sign( Unit::Inch ) ), 'text', Cards::measure( $row['from'] ?? '' ) ),
				$this->fields->field(
					$id . '-to',
					$name . '[to]',
					UnitLabel::of( self::label( 'to' ), Labels::sign( Unit::Inch ) ),
					'text',
					Cards::measure( $row['to'] ?? '' ),
					array( 'note' => self::widest() )
				),
			),
			$legend
		) + array(
			'hidden'      => $hidden,
			'remove'      => __( 'Remove', 'creative-skateboard-builder' ),
			/* translators: %s: the row's name, such as Row 2. Names the row's Remove button. */
			'removeNamed' => sprintf( __( 'Remove %s', 'creative-skateboard-builder' ), $legend ),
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
			self::ROWS,
			array(
				Field::of( 'shoe', '[shoe]', self::label( 'shoe' ), 'text' )->rules( required: true, maxLength: SizeGuide::MAX_SHOE ),
				Field::of( 'from', '[from]', self::label( 'from' ), 'text' )->suffix( $inches )->rules( required: true ),
				Field::of( 'to', '[to]', self::label( 'to' ), 'text' )->suffix( $inches )->help( self::widest() ),
			),
			SizeGuide::MAX_ROWS
		)
			->editedBy(
				RowEdits::of()
					->words(
						__( 'Add a row', 'creative-skateboard-builder' ),
						__( 'Edit the row', 'creative-skateboard-builder' ),
						__( 'The guide has no rows of your own yet. Add a row for each shoe size, the smallest first.', 'creative-skateboard-builder' ),
						/* translators: %s: the most rows the width guide takes, 12. */
						sprintf( _n( 'The guide holds %s row at most.', 'The guide holds %s rows at most.', SizeGuide::MAX_ROWS, 'creative-skateboard-builder' ), number_format_i18n( SizeGuide::MAX_ROWS ) )
					)
					->ordered( /* translators: 1: a US shoe size, such as 9. 2: the row's new place in the guide. 3: how many rows the guide has. */ __( 'Shoe size %1$s is now row %2$s of %3$s.', 'creative-skateboard-builder' ) )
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
		return RowsField::of( $list, Cards::name( 'settings.width_guide.rows' ), __( 'Your rows', 'creative-skateboard-builder' ) )
			->visibleWhen( 'guide_plugins', array( 'false' ) )
			->at( Cards::IDS . '-' . Cards::GUIDE . '-rows-0-shoe' );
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
	 * What Show the width guide does, the same beside the box with no script and under the admin kit's switch.
	 */
	private static function shownHelp(): string {
		return /* translators: A field's help, 140 characters at most. */ __( 'Off, the guide is left out of the page, and its rows are kept.', 'creative-skateboard-builder' );
	}

	/**
	 * What the last row's To field leaves empty, the same beside it with no script and under it in the admin kit (the
	 * 1.11.0 release audit's D-11, D-3565).
	 */
	private static function widest(): string {
		return /* translators: A field's help, 140 characters at most. */ __( 'Leave it empty for that width and wider.', 'creative-skateboard-builder' );
	}
}
