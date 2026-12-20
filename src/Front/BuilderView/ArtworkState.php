<?php
/**
 * The deck step's artwork state: the picked deck as a summary, and the editor on the stage.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #375 (D-3804, amends D-2736): once a deck that takes a graphic is picked, the deck step shows that deck as a summary
 * with Choose a different deck, and the cards, the width and the shelf's tools give way; the editor takes the stage.
 * Choose a different deck is a link to the step's cards (`cbuild[_choose]=1`), so it works with no script.
 *
 * @since 1.12.0
 */
final class ArtworkState {

	/**
	 * The link's key for the cards, asked with a graphic deck picked.
	 *
	 * @since 1.12.0
	 */
	public const string KEY = '_choose';

	/**
	 * The step's fields of the state, where there is none: the review, a step that is not the deck's, a kit with no
	 * graphic.
	 *
	 * @since 1.12.0
	 *
	 * @param bool $asking Whether the step asks the deck's width, so its cards are away.
	 * @return array{artwork: bool, away: bool, deck: array{name: string, text: string, choose: string, url: string}}
	 */
	public static function none( bool $asking ): array {
		return array(
			'artwork' => false,
			'away'    => $asking,
			'deck'    => array(
				'name'   => '',
				'text'   => '',
				'choose' => '',
				'url'    => '',
			),
		);
	}

	/**
	 * The step with its cards away where its width is asked, as the cards' fieldset binds it; `onto()` puts them away
	 * in the artwork state too.
	 *
	 * @since 1.12.0
	 *
	 * @param array<string, mixed> $step The step's view.
	 * @return array<string, mixed>
	 */
	public static function away( array $step ): array {
		$step['away'] = true === ( Cast::map( Cast::map( $step['shelf'] ?? null )['width'] ?? null )['asking'] ?? null );
		return $step;
	}

	/**
	 * The step with its artwork state: on where the editor is shown, the link does not ask for the cards and a card
	 * that takes a graphic is the one picked.
	 *
	 * @since 1.12.0
	 *
	 * @param array<string, mixed>        $step   The step's view.
	 * @param bool                        $editor Whether the editor is shown: the deck step, with a deck that takes one.
	 * @param BuildLink                   $link   The address.
	 * @param callable(BuildLink): string $url    Makes an address.
	 * @return array<string, mixed>
	 */
	public static function onto( array $step, bool $editor, BuildLink $link, callable $url ): array {
		$picked = null;
		foreach ( Cast::items( $step['options'] ?? null ) as $card ) {
			$card = Cast::map( $card );
			if ( true === ( $card['checked'] ?? null ) && '' !== Cast::str( $card['graphic'] ?? null ) ) {
				$picked = $card;
			}
		}
		if ( ! $editor || $link->choose || null === $picked ) {
			return $step;
		}
		$shelf = Cast::map( $step['shelf'] ?? null );
		$step  = array(
			'artwork' => true,
			'away'    => true,
			'deck'    => array(
				'name'   => Cast::str( $picked['name'] ?? null ),
				'text'   => self::text( Cast::str( Cast::map( $shelf['width'] ?? null )['chosen'] ?? null ), Cast::str( $picked['price'] ?? null ) ),
				'choose' => __( 'Choose a different deck', 'creative-skateboard-builder' ),
				'url'    => $url( self::cards( $link ) ) . '#' . Cast::str( $picked['input'] ?? null ),
			),
		) + $step;
		return self::quiet( $step );
	}

	/**
	 * The deck's size and price, as the summary says them.
	 *
	 * @param string $width The deck's width, such as 8.25″, or empty.
	 * @param string $price Its price, as the shop writes it.
	 */
	private static function text( string $width, string $price ): string {
		if ( '' === $width ) {
			return $price;
		}
		/* translators: 1: a deck's width, such as 8.25″. 2: its price, such as $64.00. */
		return sprintf( _x( '%1$s, %2$s', 'a deck width and its price', 'creative-skateboard-builder' ), $width, $price );
	}

	/**
	 * The shelf's tools away while the deck is a summary: the width, the search, the chips and Sort.
	 *
	 * @param array<string, mixed> $step The step's view.
	 * @return array<string, mixed>
	 */
	private static function quiet( array $step ): array {
		$shelf = Cast::map( $step['shelf'] ?? null );
		foreach ( array( 'width', 'search', 'chips', 'sort' ) as $tool ) {
			if ( isset( $shelf[ $tool ] ) ) {
				$shelf[ $tool ] = array( 'shown' => false ) + Cast::map( $shelf[ $tool ] );
			}
		}
		$step['shelf'] = $shelf;
		return $step;
	}

	/**
	 * The link Choose a different deck goes to: the deck step's cards at the deck's width, every pick kept. Made here,
	 * as `BuildLink` shipped before it and gains no method (D-1351).
	 *
	 * @param BuildLink $link The address.
	 */
	private static function cards( BuildLink $link ): BuildLink {
		return new BuildLink( $link->picks, null, SlotKey::DECK, $link->assembly, $link->preset, '', '', 0, $link->replace, $link->none, new ShelfQuery( $link->shelf->width ), boardFor: $link->boardFor, choose: true );
	}
}
