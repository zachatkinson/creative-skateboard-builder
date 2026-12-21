<?php
/**
 * Deck-alone mode: the builder opened from a deck's page to put artwork on that deck and buy it on its own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck's page's Add artwork to this board opens the kit's deck step in deck-alone mode (#374, D-3812): the deck
 * step alone, and once a graphic is placed, the choice of the deck on its own or a complete built with it. The mode is
 * the link's `cbuild[_alone]=1`, which every link made from the page keeps and Build a complete with it leaves behind.
 * Its key is here, as the classes that shipped before it gain no constant (D-1351).
 *
 * @since 1.13.0
 */
final class AloneMode {

	/**
	 * The link's key for the mode, `1` where it is on.
	 *
	 * @since 1.13.0
	 */
	public const string KEY = '_alone';

	/**
	 * An address with the mode on: the deck page's button and each of its variations' links. Added to the address, not
	 * made into a link, as a request begun on the previous release holds a `BuildLink` that takes no `alone` (D-3807).
	 *
	 * @since 1.13.0
	 *
	 * @param string $url The builder's address.
	 */
	public static function onto( string $url ): string {
		return add_query_arg( BuildLink::PARAM . '[' . self::KEY . ']', '1', $url );
	}

	/**
	 * Where the upload's plain form sends the shopper back: at the editor (D-2257), or, for a graphic placed in the
	 * mode, at the top of the address, where the choice's heading takes the page's autofocus, which a browser skips
	 * on an address with a fragment (D-3813).
	 *
	 * @since 1.13.0
	 *
	 * @param string $back   The address the form came from, with what it said where it was refused.
	 * @param string $at     The editor's ID.
	 * @param bool   $upload Whether the form sent an upload.
	 */
	public static function back( string $back, string $at, bool $upload ): string {
		$back = (string) strtok( $back, '#' );
		// Read as written, not parsed: FormFields alone parses an address for a form's fields (ALL-K4-10).
		$query  = '&' . urldecode( explode( '?', $back, 2 )[1] ?? '' ) . '&';
		$placed = $upload && ! str_contains( $query, '&' . GraphicView::SAID . '=' ) && str_contains( $query, '&' . BuildLink::PARAM . '[' . self::KEY . ']=1&' );
		return $placed ? $back : $back . '#' . $at;
	}
}
