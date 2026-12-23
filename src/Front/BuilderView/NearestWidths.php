<?php
/**
 * The nearest widths that have decks, for a width with none in stock.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Suggested;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WidthSuggestion;
use CreativeBranding\SkateboardBuilder\Domain\Look\Width;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\WidthHelpWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The width help's answer for a width with none in stock (#381, D-3888): the line above the nearest widths that have
 * decks, and those widths as the width question's own buttons, with their counts. From 1.14.0 a width reached by a link
 * with none in stock is answered the same, from the same code (#414, D-4092). A class of its own, as `WidthHelpView`
 * and `WidthQuestion` shipped before it and gain no member (D-1351). The domain decides the widths; this class words
 * them.
 *
 * @since 1.14.0
 */
final class NearestWidths {

	/**
	 * The width the deck step lists, where none of it is in stock: the nearest widths that have decks, as buttons. Nothing
	 * where the width has decks, or no width is listed.
	 *
	 * @since 1.14.0
	 *
	 * @param string                     $width   The width the step lists, as a size is named, or empty.
	 * @param array<string, mixed>       $shelf   The answer's shelf.
	 * @param list<array<string, mixed>> $options The width question's buttons, by their `value`.
	 * @return array{shown: bool, nearest: string, widths: list<array<string, mixed>>}
	 */
	public static function of( string $width, array $shelf, array $options ): array {
		$size      = SizeName::read( $width );
		$suggested = null === $size ? null : WidthSuggestion::of( new Span( $size, $size ), self::widths( $shelf ) );
		if ( null === $suggested || Suggested::InStock === $suggested->code ) {
			return array(
				'shown'   => false,
				'nearest' => '',
				'widths'  => array(),
			);
		}
		return array(
			'shown'   => true,
			'nearest' => self::line( $suggested ),
			'widths'  => self::buttons( $suggested, $options ),
		);
	}

	/**
	 * The line above the widths: none where the width suggested is in stock, the nearest widths', or that no deck is in
	 * stock in any width.
	 *
	 * @since 1.14.0
	 *
	 * @param WidthSuggestion $suggested What the domain suggests.
	 */
	public static function line( WidthSuggestion $suggested ): string {
		return match ( $suggested->code ) {
			Suggested::InStock => '',
			Suggested::Nearest => WidthHelpWords::nearest(),
			Suggested::None    => WidthHelpWords::none(),
		};
	}

	/**
	 * The widths to press, as the width question's own buttons: the width suggested, or the nearest that have decks.
	 *
	 * @since 1.14.0
	 *
	 * @param WidthSuggestion            $suggested What the domain suggests.
	 * @param list<array<string, mixed>> $options   The width question's buttons, by their `value`.
	 * @return list<array<string, mixed>>
	 */
	public static function buttons( WidthSuggestion $suggested, array $options ): array {
		$buttons = array();
		foreach ( null === $suggested->width ? $suggested->nearest : array( $suggested->width ) as $width ) {
			foreach ( $options as $option ) {
				if ( SizeName::of( $width->width ) === ( $option['value'] ?? null ) ) {
					$buttons[] = $option;
				}
			}
		}
		return $buttons;
	}

	/**
	 * The widths the kit's decks come in, with how many of each are in stock, from the answer's shelf.
	 *
	 * @since 1.14.0
	 *
	 * @param array<string, mixed> $shelf The answer's shelf.
	 * @return list<Width>
	 */
	public static function widths( array $shelf ): array {
		$widths = array();
		foreach ( Cast::items( $shelf['widths'] ?? null ) as $width ) {
			$width = Cast::map( $width );
			$size  = SizeName::read( Cast::str( $width['value'] ?? null ) );
			if ( null !== $size ) {
				$widths[] = new Width( $size, Cast::int( $width['in_stock'] ?? null ) );
			}
		}
		return $widths;
	}
}
