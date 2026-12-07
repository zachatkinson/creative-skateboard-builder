<?php
/**
 * A shared build's card as the page's own tags and as Yoast's.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What ShareHooks says of a build's card (D-215): the Open Graph and Twitter tags printed where no SEO plugin prints
 * them, and Yoast's title, description, URL and image where Yoast does. ShareHooks finds the card through WordPress's
 * query and hooks, so this is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `ShareHooks::tags()`, `::title()`, `::description()`, `::url()` and
 * `::presentation()`.
 *
 * @phpstan-type Card array{title: string, description: string, url: string, image: array{src: string, width: int, height: int, type: string}|null, waiting: bool}
 */
final class ShareTags {

	/**
	 * The card's tags, each on its own line, with every empty one left out.
	 *
	 * @since 1.9.0
	 *
	 * @param Card   $card The build's card.
	 * @param string $site The site's name, as plain text.
	 */
	public static function of( array $card, string $site ): string {
		$image = $card['image'];
		$tags  = array(
			array( 'property', 'og:type', 'website' ),
			array( 'property', 'og:site_name', $site ),
			array( 'property', 'og:title', $card['title'] ),
			array( 'property', 'og:description', $card['description'] ),
			array( 'property', 'og:url', $card['url'] ),
		);
		if ( null !== $image ) {
			$tags[] = array( 'property', 'og:image', $image['src'] );
			$tags[] = array( 'property', 'og:image:width', $image['width'] > 0 ? (string) $image['width'] : '' );
			$tags[] = array( 'property', 'og:image:height', $image['height'] > 0 ? (string) $image['height'] : '' );
			$tags[] = array( 'property', 'og:image:type', $image['type'] );
		}
		$tags[] = array( 'name', 'twitter:card', null === $image ? 'summary' : 'summary_large_image' );
		$tags[] = array( 'name', 'twitter:title', $card['title'] );
		$tags[] = array( 'name', 'twitter:description', $card['description'] );
		$tags[] = array( 'name', 'twitter:image', $image['src'] ?? '' );
		$html   = '';
		foreach ( $tags as [ $attribute, $name, $content ] ) {
			if ( '' !== $content ) {
				$escaped = 'og:url' === $name || str_ends_with( $name, ':image' ) ? esc_url( $content ) : esc_attr( $content );
				$html   .= sprintf( '<meta %1$s="%2$s" content="%3$s" />' . "\n", $attribute, $name, $escaped );
			}
		}
		return $html;
	}

	/**
	 * Yoast's Open Graph title: the card's, where there is one.
	 *
	 * @since 1.9.0
	 *
	 * @param Card|null $card  The build's card, or null.
	 * @param mixed     $title Yoast's.
	 */
	public static function title( ?array $card, mixed $title ): mixed {
		return $card['title'] ?? $title;
	}

	/**
	 * Yoast's Open Graph description: the card's, where it says one.
	 *
	 * @since 1.9.0
	 *
	 * @param Card|null $card        The build's card, or null.
	 * @param mixed     $description Yoast's.
	 */
	public static function description( ?array $card, mixed $description ): mixed {
		return null === $card || '' === $card['description'] ? $description : $card['description'];
	}

	/**
	 * Yoast's `og:url`: the build link, with each `%` and `+` written as Yoast's urldecode() reads them back, so what
	 * it prints is the link itself (D-215).
	 *
	 * @since 1.9.0
	 *
	 * @param Card|null $card The build's card, or null.
	 * @param mixed     $url  Yoast's, the clean page.
	 */
	public static function url( ?array $card, mixed $url ): mixed {
		return null === $card ? $url : strtr(
			$card['url'],
			array(
				'%' => '%25',
				'+' => '%2B',
			)
		);
	}

	/**
	 * Yoast's presentation, with the card's image as its one Open Graph image.
	 *
	 * @since 1.9.0
	 *
	 * @param Card|null $card         The build's card, or null.
	 * @param mixed     $presentation Yoast's presentation of the page.
	 */
	public static function presentation( ?array $card, mixed $presentation ): mixed {
		$image = $card['image'] ?? null;
		// Yoast's presentation says it has the property through its magic __isset(), before it is worked out.
		if ( null === $image || ! is_object( $presentation ) || ! isset( $presentation->open_graph_images ) ) {
			return $presentation;
		}
		$presentation->open_graph_images = array(
			$image['src'] => array(
				'url'    => $image['src'],
				'width'  => $image['width'],
				'height' => $image['height'],
				'type'   => $image['type'],
			),
		);
		return $presentation;
	}
}
