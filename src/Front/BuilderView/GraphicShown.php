<?php
/**
 * The shopper's own graphic where a build is shown: the review's deck line, My builds, the cart, the order and the
 * workshop.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce;
use CreativeBranding\SkateboardBuilder\Rest\GraphicRoute;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Service\OrderGraphics;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a build with the shopper's own graphic is shown as a thumbnail, the thumbnail is the graphic's display copy,
 * not the deck's own picture (#288, D-2502): the review's deck line, beside the review's picture that draws the
 * graphic, and My builds' row of a build that keeps it. The display copy is the one the builder shows everywhere
 * (PERF-3, D-2297); the print file is for print. A class of its own: a release adds no static method to a class the
 * previous one shipped (D-1351).
 *
 * @since 1.10.0
 */
final class GraphicShown {

	/**
	 * The address a graphic is shown from: its display copy, at about the size shown, for its owner or staff (PERF-3,
	 * D-2297). It carries the nonce for reading that graphic alone, never the REST nonce (SEC-10, D-2876).
	 *
	 * @since 1.10.0 Until 1.9.0, `ArtView::shown()`.
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order From 1.10.0, the order whose line holds it, where staff who may see that order ask (D-2832).
	 */
	public static function address( string $token, int $order = 0 ): string {
		return self::read( array( 'size' => GraphicRoute::VIEW ), $token, $order );
	}

	/**
	 * The address the graphic itself is read from, as uploaded: the order's box links it for staff (F12, D-2695).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order whose line holds it, where staff who may see that order ask (D-2832).
	 */
	public static function original( string $token, int $order ): string {
		return self::read( array(), $token, $order );
	}

	/**
	 * A graphic's address on its route, with the nonce for reading it and the order it is asked through.
	 *
	 * @param array<string, string> $query What else the address asks.
	 * @param string                $token The graphic's token.
	 * @param int                   $order The order whose line holds it, or 0.
	 */
	private static function read( array $query, string $token, int $order ): string {
		return add_query_arg(
			$query + array( GraphicReadNonce::PARAM => GraphicReadNonce::of( $token ) ) + ( $order > 0 ? array( OrderGraphics::ORDER => $order ) : array() ),
			rest_url( RestNamespace::NAME . GraphicAnswers::UPLOADS . '/' . $token )
		);
	}

	/**
	 * A picture of a build with the shopper's graphic, wherever it is shown after the review: its display copy whole,
	 * in a box of the size given, never the stock deck (#288, D-2815). The cart's lines, the order's own page, the
	 * emails, the Build box and the assembly ticket each draw it here, from `address()` or, in an email, its inline
	 * part (D-2816). The box keeps its shape by `aspect-ratio`: a theme's `img{height:auto}` drew a deck-shaped graphic
	 * as tall as it is, about 300 by 1150 on the order's page, as wide as the box (the 1.10.0 walkthrough's N1, D-3131).
	 *
	 * @since 1.10.0
	 *
	 * @param string $src     Its address: `address()`'s, or `cid:` and its inline part's name in an email.
	 * @param string $alt     Its alt text, empty where words beside it say what it is.
	 * @param string $classes Its classes.
	 * @param int    $width   The box's width, in CSS pixels.
	 * @param int    $height  The box's height, in CSS pixels.
	 */
	public static function img( string $src, string $alt, string $classes, int $width, int $height ): string {
		return sprintf(
			'<img src="%1$s" width="%2$d" height="%3$d" alt="%4$s" class="%5$s" style="aspect-ratio:%2$d/%3$d;object-fit:contain" loading="lazy" decoding="async" />',
			esc_url( $src, array( 'http', 'https', 'cid' ) ),
			$width,
			$height,
			esc_attr( $alt ),
			esc_attr( $classes )
		);
	}

	/**
	 * The builder's view with the review's deck line showing the placed graphic in place of the deck's picture: its
	 * display copy at its own size, drawn as a photo, not as a layer drawn small. A view with no deck line is left as
	 * it is.
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, mixed> $view The builder's view.
	 * @param array<string, mixed> $art  The placed graphic, as `ArtView::of()` gives it.
	 * @return array<string, mixed>
	 */
	public static function reviewed( array $view, array $art ): array {
		$review = Cast::map( $view['review'] ?? null );
		$items  = Cast::items( $review['items'] ?? null );
		$pixels = Cast::map( $art['pixels'] ?? null );
		foreach ( $items as $at => $item ) {
			$item = Cast::map( $item );
			if ( SlotKey::DECK !== ( $item['key'] ?? null ) ) {
				continue;
			}
			$classes         = array_diff( explode( ' ', Cast::str( $item['photoClasses'] ?? null ) ), array( ThemeClasses::CLASS_REVIEW_DRAWN ) );
			$items[ $at ]    = array(
				'hasImage'     => true,
				'src'          => Cast::str( $art['src'] ?? null ),
				'srcset'       => '',
				'sizes'        => '',
				'width'        => Cast::int( $pixels['width'] ?? null ),
				'height'       => Cast::int( $pixels['height'] ?? null ),
				'photoClasses' => implode( ' ', $classes ),
			) + $item;
			$review['items'] = $items;
			$view['review']  = $review;
		}
		return $view;
	}

	/**
	 * The display copy's address of a saved build's graphic, where the shop still keeps it and the asker may see it,
	 * or null: then the build's own picture, or its deck's photo, stands, as before.
	 *
	 * @since 1.10.0
	 *
	 * @param OwnGraphics|null $graphics The shopper's graphics, or null in a container of an earlier release (D-208).
	 * @param SavedArt|null    $art      The graphic the build keeps, or null.
	 */
	public static function saved( ?OwnGraphics $graphics, ?SavedArt $art ): ?string {
		if ( null === $graphics || null === $art || null === $graphics->find( $art->token ) ) {
			return null;
		}
		return self::address( $art->token );
	}
}
