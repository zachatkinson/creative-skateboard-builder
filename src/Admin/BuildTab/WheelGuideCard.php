<?php
/**
 * The Build tab's Wheel guide card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\{Card, Field};
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\UnitLabel;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WheelGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Words\GuideWords;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws the wheel guide kept in the settings document, its sizes a riding style (1.3.0, #134), the builder's own where
 * the kit gives a style none (the cohesion review's C-93, D-1233).
 *
 * @since 1.7.0 From `Guides` (1.6.0).
 */
final class WheelGuideCard {

	/**
	 * The card's first field, which a notice of its section leads to (C-92).
	 */
	public const string FIRST = 'wheels_' . RidingStyle::Street->value . '_from';

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The Wheel guide section's fields (1.3.0, #134): a group a riding style, with its smallest and largest wheel. A
	 * style the kit gives no sizes shows empty fields, and its note says the builder's sizes it then has.
	 *
	 * @since 1.7.0 From `Guides` (1.6.0).
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function groups( array $document ): array {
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
					$this->fields->field( $id . '-' . $style->value . '-from', $name . '[' . $style->value . '][from]', UnitLabel::of( self::label( 'from' ), Labels::sign( Unit::Millimetre ) ), 'text', Cards::measure( $row['from'] ?? '' ) ),
					$this->fields->field(
						$id . '-' . $style->value . '-to',
						$name . '[' . $style->value . '][to]',
						UnitLabel::of( self::label( 'to' ), Labels::sign( Unit::Millimetre ) ),
						'text',
						Cards::measure( $row['to'] ?? '' ),
						/* translators: 1: the smallest wheel size the builder recommends, such as 50 mm. 2: the largest, such as 54 mm. */
						array( 'note' => sprintf( __( 'Leave both empty for the builder\'s %1$s to %2$s. Leave this one empty for the smallest alone.', 'creative-skateboard-builder' ), MeasureWords::measure( $plugins->from ), MeasureWords::measure( $plugins->to ?? $plugins->from ) ) )
					),
				),
				GuideWords::style( $style )
			);
		}
		return $groups;
	}

	/**
	 * The Wheel guide card: a pair of sizes a riding style, the builder's as placeholders.
	 *
	 * @since 1.7.0 From `Guides` (1.6.0).
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( array $settings ): array {
		$millimetres = Labels::sign( Unit::Millimetre );
		$kept        = self::styles( $settings );
		$fields      = array();
		$styles      = array();
		$own         = 0;
		foreach ( RidingStyle::cases() as $style ) {
			$row   = $kept[ $style->value ] ?? array();
			$span  = WheelGuide::plugins()->span( $style );
			$own  += array() === $row ? 0 : 1;
			$label = GuideWords::style( $style );
			$path  = 'settings.wheel_guide.' . $style->value;
			// Each end's field named once (the 1.14.0 audit's ADM-215), as FIRST names Street's smallest.
			$id       = static fn( string $end ): string => 'wheels_' . $style->value . '_' . $end;
			$fields[] = Cards::typed( $id( 'from' ), $path . '.from', sprintf( /* translators: %s: a riding style, such as Street. */ __( '%s, smallest wheel', 'creative-skateboard-builder' ), $label ), $row['from'] ?? '' )
				->suffix( $millimetres )
				->placeholder( Labels::typed( $span->from->decimal() ) );
			$fields[] = Cards::typed( $id( 'to' ), $path . '.to', sprintf( /* translators: %s: a riding style, such as Street. */ __( '%s, largest wheel', 'creative-skateboard-builder' ), $label ), $row['to'] ?? '' )
				->suffix( $millimetres )
				->placeholder( Labels::typed( ( $span->to ?? $span->from )->decimal() ) );
			$styles[] = $id( 'from' );
			$styles[] = $id( 'to' );
		}
		$fields[] = Field::says(
			'wheels_said',
			self::title(),
			0 === $own
				? __( 'The builder\'s sizes', 'creative-skateboard-builder' )
				: sprintf( /* translators: %s: how many riding styles have wheel sizes of the kit's own. */ _n( 'Your own sizes for %s style', 'Your own sizes for %s styles', $own, 'creative-skateboard-builder' ), number_format_i18n( $own ) )
		);
		$card     = Card::of( 'wheels_card', self::title(), $styles )
			->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'Leave a style empty for the builder\'s sizes, from published wheel guides.', 'creative-skateboard-builder' ) )
			->closed( 'wheels_said' );
		return array(
			'fields' => $fields,
			'card'   => $card,
		);
	}

	/**
	 * A wheel guide field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's
	 * C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key: a style's `from` or `to`.
	 */
	public static function label( string $key ): string {
		return 'from' === $key ? __( 'Smallest wheel', 'creative-skateboard-builder' ) : __( 'Largest wheel', 'creative-skateboard-builder' );
	}

	/**
	 * The card's title, said once for its section, its card and a save's notices (C-88, C-91, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function title(): string {
		return __( 'Wheel guide', 'creative-skateboard-builder' );
	}

	/**
	 * The wheel guide's rows the kit has, by riding style.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array<string, array<mixed>>
	 */
	private static function styles( array $settings ): array {
		$rows = array();
		foreach ( Cards::rows( is_array( $settings[ SettingsDocumentKeys::WHEEL_GUIDE ] ?? null ) ? $settings[ SettingsDocumentKeys::WHEEL_GUIDE ] : array(), 'rows' ) as $row ) {
			$rows[ Cards::text( $row, 'style' ) ] = $row;
		}
		return $rows;
	}
}
