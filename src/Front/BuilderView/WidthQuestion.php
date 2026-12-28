<?php
/**
 * The deck step's width question, with its guide by shoe size (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Service\AllWidths;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use CreativeBranding\SkateboardBuilder\Words\SizingWords;
use CreativeBranding\SkateboardBuilder\Words\WidthHelpWords;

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
	 * first; the spec reviewer's M10 minor M1). From 1.13.0 the width's stage stands alone (#381): each width with its
	 * count in words, one with none in stock not pressable, then All widths, and a link to search every width's decks.
	 *
	 * @param array<string, mixed> $shelf  The answer's shelf.
	 * @param int                  $kit    The kit product's ID, for the width guide's filter.
	 * @param SizeGuide|null       $sizes  The kit's width guide.
	 * @param string               $asked  The width the link asks, `all` for All widths, or empty.
	 * @param string               $search The address of every width's decks at the search, or empty where the step has
	 *                                     no search.
	 * @param bool                 $helped Until 1.14.0, whether the width guide opens for a first board or a gift (#380,
	 *                                     D-3803); a caller from 1.13.0 may still pass it (D-208). From 1.14.0 the guide
	 *                                     opens only where asked (#420, D-4124).
	 * @param HelpAsked|null       $help   What the request asks of "Help me pick a width" (#381, D-3885).
	 * @return array{0: array<string, mixed>, 1: bool} The question, and whether it is asking.
	 */
	public static function question( array $shelf, int $kit, ?SizeGuide $sizes, string $asked = '', string $search = '', bool $helped = false, ?HelpAsked $help = null ): array {
		$help ??= new HelpAsked();
		$widths = array();
		foreach ( Cast::items( $shelf['widths'] ?? null ) as $width ) {
			$width    = Cast::map( $width );
			$stock    = Cast::int( $width['in_stock'] ?? null );
			$text     = Cast::str( $width['text'] ?? null );
			$widths[] = array(
				'value'    => Cast::str( $width['value'] ?? null ),
				'text'     => $text,
				'count'    => self::count( $stock ),
				// The button's name, as words (the auditor's M10 review, 13).
				'said'     => self::said( $text, $stock ),
				'pressed'  => Cast::bool( $width['selected'] ?? null ) ? 'true' : 'false',
				// A width with nothing in stock leads to an empty list, so it is not offered (Baymard; #381, D-3801).
				'disabled' => 0 === $stock,
			);
		}
		$held   = self::shown( $shelf, 'text' );
		$every  = AllWidths::VALUE === $asked && '' === $held;
		$asking = '' === $held && ! $every && array() !== $widths;
		// A width listed with none in stock, as a link reaches it: the nearest widths that have decks, as the width help
		// answers for one (#414, D-4092).
		$nearest = NearestWidths::of( self::shown( $shelf ), $shelf, $widths );
		if ( array() !== $widths ) {
			$widths[] = self::every( $every );
		}
		return array(
			array(
				'shown'   => array() !== $widths,
				'asking'  => $asking,
				'legend'  => $asking ? WidthHelpWords::question() : __( 'Width', 'creative-skateboard-builder' ),
				'chosen'  => $every ? __( 'All widths', 'creative-skateboard-builder' ) : $held,
				'change'  => __( 'Change', 'creative-skateboard-builder' ),
				'name'    => LinkKeys::field( LinkKeys::WIDTH ),
				'options' => $widths,
				'search'  => array(
					'shown' => $asking && '' !== $search,
					'text'  => __( 'Know the deck you want?', 'creative-skateboard-builder' ),
					'link'  => __( 'Search decks', 'creative-skateboard-builder' ),
					'url'   => $asking ? $search : '',
				),
				// Open once "I don't know" is followed, or the help asked, for its answer (#381, D-3885; D-4000), and only
				// while the width is asked: a width chosen closes it (#420, D-4124).
				'nearest' => $nearest,
				'guide'   => self::guide( array() === $widths ? array() : WidthGuide::rows( $kit, $sizes ), $sizes, $asking && ( $helped || '' !== $help->fit ), $help, static fn(): array => WidthHelpView::help( $help, $kit, $sizes, $shelf, $widths ) ),
			),
			$asking,
		);
	}

	/**
	 * A width's count, as its button shows it: "12 decks", or "None in stock".
	 *
	 * @param int $stock How many decks of the width are in stock.
	 */
	private static function count( int $stock ): string {
		if ( 0 === $stock ) {
			return __( 'None in stock', 'creative-skateboard-builder' );
		}
		/* translators: %s: how many decks of a width are in stock. */
		return sprintf( _n( '%s deck', '%s decks', $stock, 'creative-skateboard-builder' ), PlainNumber::of( $stock ) );
	}

	/**
	 * A width's button said as words: "8.25″, 12 decks", or "8.25″, none in stock".
	 *
	 * @param string $text  The width, such as 8.25″.
	 * @param int    $stock How many decks of the width are in stock.
	 */
	private static function said( string $text, int $stock ): string {
		if ( 0 === $stock ) {
			/* translators: %s: a deck width, such as 8.25″. */
			return sprintf( __( '%s, none in stock', 'creative-skateboard-builder' ), $text );
		}
		// The visible words, so the name holds what is seen (WCAG 2.5.3): "8.25″, 12 decks".
		/* translators: 1: a deck width, such as 8.25″. 2: how many decks of that width are in stock, such as 12 decks. */
		return sprintf( _x( '%1$s, %2$s', 'a deck width and how many are in stock', 'creative-skateboard-builder' ), $text, self::count( $stock ) );
	}

	/**
	 * All widths, the last button: every width's decks, with the widths above them as a filter, so an expert who knows
	 * the deck is not made to choose a width first (Baymard's promoted filters; #381, D-3800).
	 *
	 * @param bool $pressed Whether All widths is asked.
	 * @return array<string, mixed>
	 */
	private static function every( bool $pressed ): array {
		$text = __( 'All widths', 'creative-skateboard-builder' );
		return array(
			'value'    => AllWidths::VALUE,
			'text'     => $text,
			'count'    => '',
			'said'     => $text,
			'pressed'  => $pressed ? 'true' : 'false',
			'disabled' => false,
		);
	}

	/**
	 * "I don't know" beside the widths, asked only where there is a question (spec: The deck's width), and the sizing
	 * chart it opens. From 1.2.0 as the kit sets it (#114): its own rows, or none where it hides the guide. A guide with
	 * no rows is gone from the view, words and all, so the page draws an empty, hidden box and the state route's answer
	 * carries nothing of it. From 1.13.0 its table and help are drawn only open (D-4000): closed, "I don't know" is a
	 * link to it open, which the store follows in place and a page without the script loads, so a shopper who never
	 * opens it is not sent them. From 1.14.0 it opens as a modal dialog with a heading and Close, which goes to the step
	 * with it closed, and the link stays beside the widths while it is open, for the focus to come back to (#420,
	 * D-4124).
	 *
	 * @param list<array<string, string>>     $rows  The guide's rows.
	 * @param SizeGuide|null                  $sizes The kit's width guide.
	 * @param bool                            $open  Whether the guide is open.
	 * @param HelpAsked                       $asked The addresses of the guide open and closed.
	 * @param Closure(): array<string, mixed> $help  From 1.13.0, "Help me pick a width", asked only where the guide is
	 *                                               open.
	 * @return array<string, mixed>
	 */
	private static function guide( array $rows, ?SizeGuide $sizes, bool $open, HelpAsked $asked, Closure $help ): array {
		$shown = array() !== $rows;
		$open  = $shown && $open;
		$shoe  = UsSizes::of( $sizes ) ? __( 'Shoe size (US)', 'creative-skateboard-builder' ) : __( 'Shoe size', 'creative-skateboard-builder' );
		return array(
			'open'    => $open,
			'shown'   => $shown,
			'ask'     => array(
				'shown' => $shown,
				'url'   => $shown ? $asked->open : '',
			),
			'summary' => $shown ? WidthHelpWords::summary() : '',
			'heading' => $open ? SizingWords::heading() : '',
			'close'   => array(
				'text' => $open ? SizingWords::close() : '',
				'url'  => $open ? $asked->close : '',
			),
			'caption' => $open ? __( 'Deck width by shoe size', 'creative-skateboard-builder' ) : '',
			'shoe'    => $open ? $shoe : '',
			'width'   => $open ? __( 'Deck width', 'creative-skateboard-builder' ) : '',
			'rows'    => $open ? $rows : array(),
			'help'    => $open ? $help() : WidthHelpView::none(),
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
