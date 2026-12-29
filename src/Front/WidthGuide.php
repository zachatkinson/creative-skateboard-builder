<?php
/**
 * The deck width guide by shoe size.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Guide\GuideWidths;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use CreativeBranding\SkateboardBuilder\Words\RangeWords;
use CreativeBranding\SkateboardBuilder\Words\SpanWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rows of the sizing chart "I don't know" opens beside the deck step's widths (spec: The deck's width first): a shoe
 * size and the deck width it usually rides, after Skate Warehouse's deck buying guide, in the plugin's own words.
 * From 1.2.0 a kit's Build tab gives its own rows or hides the guide (#114); a plugin's answer to `cbuild_width_guide`
 * comes last.
 *
 * @since 1.0.0
 */
final class WidthGuide {

	/**
	 * The field a row's shoe size is asked of `cbuild_kit_text` as (1.2.0).
	 *
	 * @since 1.2.0
	 */
	public const string SHOE = 'width_guide_shoe';

	/**
	 * The guide's rows for a kit, as plain text, each with a shoe size and a width. A row without both is left out.
	 * From 1.2.0 the kit's own setting comes first (#114, D-350): the plugin's rows, the shop's own, or none for a
	 * guide the kit hides. `cbuild_width_guide` answers last, over any of them.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 The kit's width guide.
	 *
	 * @param int            $kit   The kit product's ID.
	 * @param SizeGuide|null $guide The kit's width guide; none, as for a kit saved before 1.2.0, is the plugin's rows.
	 * @return list<array{shoe: string, width: string}>
	 */
	public static function rows( int $kit, ?SizeGuide $guide = null ): array {
		$rows = array_map(
			static fn( array $row ): array => array(
				'shoe'  => $row['shoe'],
				'width' => SpanWords::of( $row['from'], $row['to'] ),
			),
			self::structured( $kit, $guide )
		);
		/**
		 * Filters the rows of the deck width guide by shoe size, in the sizing chart "I don't know" opens beside the deck
		 * step's widths (from 1.14.0; "Not sure? Help me pick a width" in 1.13.0). Each row is an array with `shoe` (the
		 * shoe size, as the shop writes it) and `width` (the deck width it rides). Each is shown as plain text; a row without both is left out, and twelve rows are shown at most. An
		 * empty list takes the guide away.
		 *
		 * @since 1.0.0
		 * @since 1.2.0 `$rows` starts as the kit's: the plugin's, the shop's own from its Build tab, or none where the
		 *              kit hides the guide.
		 *
		 * @param list<array{shoe: string, width: string}> $rows The kit's rows: the plugin's, after Skate Warehouse's deck
		 *                                                       buying guide, unless the kit has its own or hides it.
		 * @param int                                      $kit  The kit product's ID.
		 */
		$said = apply_filters( 'cbuild_width_guide', $rows, $kit );
		$kept = array();
		foreach ( Cast::items( $said ) as $row ) {
			$row = is_array( $row ) ? $row : array();
			// wp_strip_all_tags() trims what it leaves, so a row of spaces or of markup alone is empty.
			$shoe  = is_string( $row['shoe'] ?? null ) ? wp_strip_all_tags( $row['shoe'] ) : '';
			$width = is_string( $row['width'] ?? null ) ? wp_strip_all_tags( $row['width'] ) : '';
			if ( '' !== $shoe && '' !== $width ) {
				$kept[] = array(
					'shoe'  => $shoe,
					'width' => $width,
				);
			}
		}
		// The kit's own limit, which the guided start's shoe answer counts to (`GuideAnswers::ROWS`).
		return array_slice( $kept, 0, SizeGuide::MAX_ROWS );
	}

	/**
	 * The kit's rows as widths, before any plugin answers: the plugin's, the shop's own from its Build tab, or none
	 * where the kit hides the guide. The guided start asks its shoe size question from these (#134), since
	 * `cbuild_width_guide` answers in words, not widths.
	 *
	 * @since 1.3.0
	 *
	 * @param int            $kit   The kit product's ID.
	 * @param SizeGuide|null $guide The kit's width guide; none is the plugin's rows.
	 * @return list<array{shoe: string, from: Measure, to: Measure|null}>
	 */
	public static function structured( int $kit, ?SizeGuide $guide = null ): array {
		$guide ??= SizeGuide::plugins();
		if ( ! $guide->shown ) {
			return array();
		}
		if ( null === $guide->rows ) {
			return self::defaults();
		}
		$rows = array();
		foreach ( $guide->rows as $at => $row ) {
			$rows[] = array(
				// The owner's words, which no translation file holds: a translation plugin answers them, as it does the
				// kit's other texts.
				'shoe' => OwnerWords::text( $row->shoe, self::SHOE, $kit, (string) $at ),
				'from' => $row->from,
				'to'   => $row->to,
			);
		}
		return $rows;
	}

	/**
	 * The plugin's rows, after Skate Warehouse's deck buying guide, in its own translatable words: each shoe size as
	 * the shopper's language writes it, and the deck widths it rides, the guide's bands (`GuideWidths`, FRT-209). The Build tab starts a kit's own rows from these.
	 *
	 * @since 1.2.0
	 *
	 * @return list<array{shoe: string, from: Measure, to: Measure|null}>
	 */
	public static function defaults(): array {
		$bands = GuideWidths::bands();
		return array(
			array(
				/* translators: %s: a US shoe size, such as 7. */
				'shoe' => sprintf( __( '%s or smaller', 'creative-skateboard-builder' ), PlainNumber::of( 6.5, 1 ) ),
				'from' => $bands[0]->from,
				'to'   => $bands[0]->to,
			),
			array(
				'shoe' => RangeWords::of( PlainNumber::of( 7 ), PlainNumber::of( 8 ) ),
				'from' => $bands[1]->from,
				'to'   => $bands[1]->to,
			),
			array(
				'shoe' => RangeWords::of( PlainNumber::of( 8.5, 1 ), PlainNumber::of( 9 ) ),
				'from' => $bands[2]->from,
				'to'   => $bands[2]->to,
			),
			array(
				/* translators: %s: a size, such as 59 mm, or a US shoe size, such as 9. */
				'shoe' => sprintf( __( '%s and larger', 'creative-skateboard-builder' ), PlainNumber::of( 9.5, 1 ) ),
				'from' => $bands[3]->from,
				'to'   => $bands[3]->to,
			),
		);
	}
}
