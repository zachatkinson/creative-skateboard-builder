<?php
/**
 * The board as the picture draws it (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The board as the picture draws it.
 *
 * Its layers with their sources and sizes, its top, and the deck's image a card or a row shows small.
 *
 * @since 1.7.0
 */
final class BoardPicture {

	public const int BOARD_TALL = 960;

	/**
	 * The board's height in the picture: at most this many CSS pixels (36rem), from a window this tall, and below
	 * that this share of the window's height, in vh. The stylesheet's `--cbuild-board-size` is the same.
	 */
	public const int BOARD_MOST = 576;

	public const int BOARD_SHARE = 60;

	/**
	 * A deck's height on its compact card, in CSS pixels: the stylesheet's 7rem (F14, #99).
	 */
	public const int CARD_DECK = 112;

	/**
	 * A grip's image at most this share as wide as it is long is a 1-inch swatch from 1.0.x, repeated nose to tail; a
	 * whole sheet is about 9 to 33 (F18, #103).
	 */
	public const int SWATCH = 8;

	/**
	 * The board in the page (spec: The picture; D-195): its layers from the bottom, each placed as a share of the
	 * board, so the stylesheet sets one size and the layers keep to scale. The layout's numbers are millimetres, so a
	 * layer's share of the board's height says how wide it shows, which is its `sizes`. The board is drawn at most
	 * 36rem tall, and 60 % of the window's height below that (the stylesheet's `--cbuild-board-size`); in the bar, at
	 * the bar's own size. The deck, the board's largest paint, is fetched first.
	 *
	 * @param array<string, mixed> $picture The answer's picture.
	 * @param int                  $kit     The kit product's ID.
	 * @param int|null             $fixed   The board's height in CSS pixels, or null for the picture's own.
	 * @return array{shown: bool, style: string, layers: list<array<string, mixed>>}
	 */
	public static function board( array $picture, int $kit, ?int $fixed ): array {
		$width  = Cast::int( $picture['width'] ?? null );
		$height = Cast::int( $picture['height'] ?? null );
		$layers = array();
		$seen   = array();
		foreach ( $height > 0 && $width > 0 ? Cast::items( $picture['layers'] ?? null ) : array() as $layer ) {
			$layer         = Cast::map( $layer );
			$slot          = Cast::str( $layer['slot'] ?? null );
			$image         = Cast::map( $layer['image'] ?? null );
			$share         = Cast::int( $layer['width'] ?? null ) / $height;
			$sizes         = self::sizes( $share, $fixed );
			$seen[ $slot ] = ( $seen[ $slot ] ?? 0 ) + 1;
			$layers[]      = self::layer( $slot, $seen[ $slot ], $kit, $layer ) + array(
				'style'    => self::placed( $layer, $width, $height ),
				'src'      => Cast::str( $image['src'] ?? null ),
				'width'    => Cast::int( $image['width'] ?? null ),
				'height'   => Cast::int( $image['height'] ?? null ),
				'sizes'    => $sizes,
				'sources'  => array_map(
					static fn( mixed $source ): array => array(
						'type'   => Cast::str( Cast::map( $source )['type'] ?? null ),
						'srcset' => Cast::str( Cast::map( $source )['srcset'] ?? null ),
						'sizes'  => $sizes,
					),
					Cast::items( $image['sources'] ?? null )
				),
				'priority' => SlotKey::DECK === $slot && null === $fixed ? 'high' : 'auto',
			);
		}
		return self::framed( $layers, $width, $height );
	}

	/**
	 * A layer's `sizes`: in the picture, its share of the board's height at most BOARD_MOST pixels or BOARD_SHARE of
	 * the window's height; in the bar, of its fixed height.
	 *
	 * @param float    $share The layer's width over the board's height.
	 * @param int|null $fixed The board's height in the bar, or null for the picture.
	 */
	public static function sizes( float $share, ?int $fixed ): string {
		return null === $fixed
			? sprintf( '(min-height: %1$dpx) %2$dpx, %3$svh', self::BOARD_TALL, (int) ceil( self::BOARD_MOST * $share ), self::decimal( self::BOARD_SHARE * $share ) )
			: ceil( $fixed * $share ) . 'px';
	}

	/**
	 * What the store fetches for a deck's card as the shopper points at it (D-308): the files and sizes the picture
	 * will draw the deck's board with once it is picked, each type's `srcset`, so the store asks for the one the
	 * browser will choose. Nothing shown for a deck with no layer image, or a card on another step.
	 *
	 * @param array<string, mixed> $board The board the deck would draw alone, from the answer.
	 * @return array{shown: bool, src: string, avif: string, webp: string, sizes: string}
	 */
	public static function preload( array $board ): array {
		$height = Cast::int( $board['height'] ?? null );
		$layer  = Cast::map( Cast::items( $board['layers'] ?? null )[0] ?? null );
		$image  = Cast::map( $layer['image'] ?? null );
		$src    = Cast::str( $image['src'] ?? null );
		if ( $height <= 0 || '' === $src ) {
			return array(
				'shown' => false,
				'src'   => '',
				'avif'  => '',
				'webp'  => '',
				'sizes' => '',
			);
		}
		$sets = self::sets( $image );
		return array(
			'shown' => true,
			'src'   => $src,
			'avif'  => Cast::str( $sets['image/avif'] ?? null ),
			'webp'  => Cast::str( $sets['image/webp'] ?? null ),
			'sizes' => self::sizes( Cast::int( $layer['width'] ?? null ) / $height, null ),
		);
	}

	/**
	 * A deck's small picture on its compact card (F14, #99): its board's layer image, cut out, upright and
	 * CARD_DECK pixels tall, so its `sizes` is that height times the image's shape. Its `srcset` is the WebP
	 * renditions made for the picture, which every browser WordPress supports reads; the smallest is already more than
	 * a sharp screen needs. Null where the deck has no layer image, or none made smaller than the shop's own file, which
	 * would be too large to list: the card shows the photo.
	 *
	 * @param array<string, mixed> $board The board the deck would draw alone, from the answer.
	 * @return array{hasImage: bool, drawn: bool, src: string, srcset: string, sizes: string, width: int, height: int}|null
	 */
	public static function drawn( array $board ): ?array {
		$image  = Cast::map( Cast::map( Cast::items( $board['layers'] ?? null )[0] ?? null )['image'] ?? null );
		$width  = Cast::int( $image['width'] ?? null );
		$height = Cast::int( $image['height'] ?? null );
		$sets   = self::sets( $image );
		$srcset = Cast::str( $sets['image/webp'] ?? null );
		if ( '' === $srcset || $width <= 0 || $height <= 0 ) {
			return null;
		}
		return array(
			'hasImage' => true,
			'drawn'    => true,
			'src'      => Cast::str( $image['src'] ?? null ),
			'srcset'   => $srcset,
			'sizes'    => self::sizes( $width / $height, self::CARD_DECK ),
			'width'    => $width,
			'height'   => $height,
		);
	}

	/**
	 * The board's top (#46), placed as the underside is, each layer an element the stylesheet paints from its style:
	 * the deck maple in its own outline, the deck's image as a mask; the grip's image repeated across the same
	 * outline, nose to tail; and each wheel and bolt head its own image. Each is one file, not a `srcset`: a style takes
	 * one address. It is the largest WebP rendition made, or else AVIF's, or else the image's own file, so the outline
	 * is as sharp as the underside's deck. The bar draws the same top at its size, from the same files.
	 *
	 * @param array<string, mixed> $picture The answer's picture.
	 * @param int                  $kit     The kit product's ID.
	 * @return array{shown: bool, style: string, layers: list<array{key: string, classes: string, style: string}>}
	 */
	public static function top( array $picture, int $kit ): array {
		$width  = Cast::int( $picture['width'] ?? null );
		$height = Cast::int( $picture['height'] ?? null );
		$top    = $height > 0 && $width > 0 ? Cast::items( $picture['top'] ?? null ) : array();
		$mask   = '';
		$deck   = array();
		foreach ( $top as $layer ) {
			$layer = Cast::map( $layer );
			if ( SlotKey::DECK === Cast::str( $layer['slot'] ?? null ) ) {
				$mask = self::url( self::address( Cast::map( $layer['image'] ?? null ) ) );
				$deck = $layer;
				break;
			}
		}
		$layers = array();
		$seen   = array();
		foreach ( '' === $mask ? array() : $top as $layer ) {
			$layer = Cast::map( $layer );
			$slot  = Cast::str( $layer['slot'] ?? null );
			// The grip takes the deck's box and outline, so it is cut where the deck is; its sheet is sized against them.
			$style         = array( self::placed( SlotKey::GRIP === $slot ? $deck : $layer, $width, $height ) );
			$style[]       = in_array( $slot, array( SlotKey::DECK, SlotKey::GRIP ), true ) ? '--cbuild-mask:' . $mask : '';
			$style[]       = SlotKey::DECK === $slot ? '' : '--cbuild-image:' . self::url( self::address( Cast::map( $layer['image'] ?? null ) ) );
			$style[]       = SlotKey::GRIP === $slot ? self::sheet( $layer, $deck ) : '';
			$seen[ $slot ] = ( $seen[ $slot ] ?? 0 ) + 1;
			$layers[]      = self::layer( $slot, $seen[ $slot ], $kit, $layer ) + array(
				'style' => implode( ';', array_filter( $style, static fn( string $part ): bool => '' !== $part ) ),
			);
		}
		return self::framed( $layers, $width, $height );
	}

	/**
	 * A grip's whole sheet against the deck it covers, as the background's size (F18, #103): drawn once, centred, at
	 * the sheet's size, as shares of the deck's box. An image at most an eighth as wide as it is long is a 1-inch
	 * swatch, as 1.0.x asked for, and has none: the stylesheet repeats it nose to tail, as before.
	 *
	 * @param array<string, mixed> $grip The grip's layer, its box the sheet.
	 * @param array<string, mixed> $deck The deck's layer.
	 */
	public static function sheet( array $grip, array $deck ): string {
		$image  = Cast::map( $grip['image'] ?? null );
		$across = Cast::int( $deck['width'] ?? null );
		$along  = Cast::int( $deck['height'] ?? null );
		if ( $across <= 0 || $along <= 0 || Cast::int( $image['width'] ?? null ) * self::SWATCH <= Cast::int( $image['height'] ?? null ) ) {
			return '';
		}
		return sprintf(
			'--cbuild-grip-size:%1$s%% %2$s%%',
			self::decimal( 100 * Cast::int( $grip['width'] ?? null ) / $across ),
			self::decimal( 100 * Cast::int( $grip['height'] ?? null ) / $along )
		);
	}

	/**
	 * A layer's place on the board, as shares of it.
	 *
	 * @param array<string, mixed> $layer  The layer.
	 * @param int                  $width  The board across.
	 * @param int                  $height The board along.
	 */
	public static function placed( array $layer, int $width, int $height ): string {
		return sprintf(
			'--cbuild-layer-x:%1$s%%;--cbuild-layer-y:%2$s%%;--cbuild-layer-width:%3$s%%;--cbuild-layer-height:%4$s%%',
			self::decimal( 100 * Cast::int( $layer['x'] ?? null ) / $width ),
			self::decimal( 100 * Cast::int( $layer['y'] ?? null ) / $height ),
			self::decimal( 100 * Cast::int( $layer['width'] ?? null ) / $width ),
			self::decimal( 100 * Cast::int( $layer['height'] ?? null ) / $height )
		);
	}

	/**
	 * One file of a layer image for a style: the largest WebP rendition made, or else AVIF's, or else its own file.
	 * A `srcset` lists its files smallest first.
	 *
	 * @param array<string, mixed> $image The layer's image.
	 */
	public static function address( array $image ): string {
		$sets = self::sets( $image );
		foreach ( array( 'image/webp', 'image/avif' ) as $type ) {
			$files = explode( ', ', Cast::str( $sets[ $type ] ?? '' ) );
			$last  = explode( ' ', (string) end( $files ) )[0];
			if ( '' !== $last ) {
				return $last;
			}
		}
		return Cast::str( $image['src'] ?? null );
	}

	/**
	 * An address as a style's `url()`: quoted, with every character a URL does not need written as its escape, so
	 * no quote, backslash, space or line in it can end the string or the declaration.
	 *
	 * @param string $address The address.
	 */
	public static function url( string $address ): string {
		return 'url("' . preg_replace_callback( '/[^A-Za-z0-9\-._~:\/?#\[\]@!$&\'()*+,;=%]/', static fn( array $found ): string => rawurlencode( $found[0] ), $address ) . '")';
	}

	/**
	 * A number with at most four decimals, a point whatever the locale, for a style or a size.
	 *
	 * @param float $number The number.
	 */
	public static function decimal( float $number ): string {
		return rtrim( rtrim( sprintf( '%.4F', $number ), '0' ), '.' );
	}

	/**
	 * A board's layers in their frame, at the picture's ratio, or nothing shown where there are none.
	 *
	 * @template T of array<string, mixed>
	 * @param list<T> $layers The layers.
	 * @param int     $width  The picture's width.
	 * @param int     $height The picture's height.
	 * @return array{shown: bool, style: string, layers: list<T>}
	 */
	private static function framed( array $layers, int $width, int $height ): array {
		return array(
			'shown'  => array() !== $layers,
			'style'  => array() === $layers ? '' : '--cbuild-board-ratio:' . $width . ' / ' . $height,
			'layers' => $layers,
		);
	}

	/**
	 * A layer's key, its slot with how many of the slot came before it, and its classes, with what another plugin adds
	 * for its part.
	 *
	 * @param string               $slot  The layer's slot.
	 * @param int                  $times Which of the slot's layers it is, from 1.
	 * @param int                  $kit   The kit product's ID.
	 * @param array<string, mixed> $layer The layer, as the picture has it.
	 * @return array{key: string, classes: string}
	 */
	private static function layer( string $slot, int $times, int $kit, array $layer ): array {
		return array(
			'key'     => $slot . '-' . $times,
			'classes' => PartClasses::flagged( array( ThemeClasses::CLASS_LAYER, ThemeClasses::CLASS_LAYER . '--' . $slot ), $kit, $slot, Cast::int( $layer['part'] ?? null ) ),
		);
	}

	/**
	 * An image's sources, each srcset by its type.
	 *
	 * @param array<string, mixed> $image The image, as the answer has it.
	 * @return array<array-key, mixed>
	 */
	private static function sets( array $image ): array {
		return array_column( array_map( static fn( mixed $source ): array => Cast::map( $source ), Cast::items( $image['sources'] ?? null ) ), 'srcset', 'type' );
	}
}
