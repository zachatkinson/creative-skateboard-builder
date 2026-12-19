<?php
/**
 * The deck step's width question, with its guide by shoe size (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck step's width question, with its guide by shoe size.
 *
 * @since 1.7.0
 */
final class WidthQuestion {

	/**
	 * The deck's width question, asked only where there is a question: a step with no widths lists its cards. Once
	 * chosen, the width is the step's first line, with Change, which opens the widths again (spec: The deck's width
	 * first; the spec reviewer's M10 minor M1).
	 *
	 * @param array<string, mixed> $shelf The answer's shelf.
	 * @param int                  $kit   The kit product's ID, for the width guide's filter.
	 * @param SizeGuide|null       $sizes The kit's width guide.
	 * @return array{0: array<string, mixed>, 1: bool} The question, and whether it is asking.
	 */
	public static function question( array $shelf, int $kit, ?SizeGuide $sizes ): array {
		$widths = array();
		$none   = array();
		foreach ( Cast::items( $shelf['widths'] ?? null ) as $width ) {
			$width    = Cast::map( $width );
			$stock    = Cast::int( $width['in_stock'] ?? null );
			$text     = Cast::str( $width['text'] ?? null );
			$widths[] = array(
				'value'   => Cast::str( $width['value'] ?? null ),
				'text'    => $text,
				'count'   => PlainNumber::of( $stock ),
				// The button's name, as words: "8.25″, 12 in stock" (the auditor's M10 review, 13).
				/* translators: 1: a deck width, such as 8.25″. 2: how many decks of that width are in stock. */
				'said'    => sprintf( _n( '%1$s, %2$s in stock', '%1$s, %2$s in stock', $stock, 'creative-skateboard-builder' ), $text, PlainNumber::of( $stock ) ),
				'pressed' => Cast::bool( $width['selected'] ?? null ) ? 'true' : 'false',
				'dimmed'  => 0 === $stock,
			);
			if ( 0 === $stock ) {
				$none[] = $text;
			}
		}
		$chosen = self::shown( $shelf, 'text' );
		$asking = '' === self::shown( $shelf ) && array() !== $widths;
		return array(
			array(
				'shown'   => array() !== $widths,
				'asking'  => $asking,
				'legend'  => $asking ? __( 'What width do you ride?', 'creative-skateboard-builder' ) : __( 'Width', 'creative-skateboard-builder' ),
				'chosen'  => $chosen,
				'change'  => __( 'Change', 'creative-skateboard-builder' ),
				'name'    => LinkKeys::field( LinkKeys::WIDTH ),
				'options' => $widths,
				'hasNone' => array() !== $none,
				/* translators: %s: widths, such as 7.75″, 8.125″ or 9″. */
				'none'    => array() === $none ? '' : sprintf( __( 'Nothing in %s is in stock right now.', 'creative-skateboard-builder' ), ListWords::either( $none ) ),
				'guide'   => self::guide( array() === $widths ? array() : WidthGuide::rows( $kit, $sizes ), $sizes ),
			),
			$asking,
		);
	}

	/**
	 * "Not sure of your width?" under the question, asked only where there is a question (spec: The deck's width).
	 * From 1.2.0 as the kit sets it (#114): its own rows, or none where it hides the guide. A guide with no rows is gone
	 * from the view, words and all, so the page draws an empty, hidden box and the state route's answer carries nothing
	 * of it.
	 *
	 * @param list<array<string, string>> $rows  The guide's rows.
	 * @param SizeGuide|null              $sizes The kit's width guide.
	 * @return array<string, mixed>
	 */
	private static function guide( array $rows, ?SizeGuide $sizes ): array {
		$shown = array() !== $rows;
		// The plugin's rows are US sizes; a shop's own say which sizes they are in their own words.
		$shoe = null === $sizes?->rows ? __( 'Shoe size (US)', 'creative-skateboard-builder' ) : __( 'Shoe size', 'creative-skateboard-builder' );
		return array(
			'shown'   => $shown,
			'summary' => $shown ? __( 'Not sure of your width?', 'creative-skateboard-builder' ) : '',
			'caption' => $shown ? __( 'Deck width by shoe size', 'creative-skateboard-builder' ) : '',
			'shoe'    => $shown ? $shoe : '',
			'width'   => $shown ? __( 'Deck width', 'creative-skateboard-builder' ) : '',
			'rows'    => $rows,
		);
	}

	/**
	 * The width the deck step's shelf lists, as the `width` argument names it, or empty: the one asked, or the one
	 * of the deck the build holds. Its `text` field is the width as its button says it (F36).
	 *
	 * @param array<string, mixed> $shelf The answer's shelf.
	 * @param string               $field `value`, as the argument names it, or `text`, as its button says it.
	 */
	public static function shown( array $shelf, string $field = 'value' ): string {
		foreach ( Cast::items( $shelf['widths'] ?? null ) as $width ) {
			$width = Cast::map( $width );
			if ( Cast::bool( $width['selected'] ?? null ) ) {
				return Cast::str( $width[ $field ] ?? null );
			}
		}
		return '';
	}
}
