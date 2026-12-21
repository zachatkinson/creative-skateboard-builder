<?php
/**
 * The deck step's artwork state: the picked deck as a summary, and the editor on the stage (D-3880).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #375 (D-3804, amends D-2736): once a deck that takes a graphic is picked, its card stays where it is as the step's
 * summary, with Choose a different deck in the line its upload link kept (#295), and the other cards, the width and the
 * shelf's tools give way; the editor is the step's task. The styles hide the same from the press, before the
 * answer (`_filters.scss`, `_cards.scss`), so the answer moves nothing. Choose a different deck is a link to the step's
 * cards (`cbuild[_choose]` with the picked deck's ID), so it works with no script; the cards' form carries it, so a
 * filter or another deck picked there keeps the cards in place, and the summary is back once the shopper leaves the
 * step. From the same release the editor is drawn in the stage, in the picture's place, while the state holds (D-3880).
 *
 * @since 1.13.0
 */
final class ArtworkState {

	/**
	 * The link's key for the cards, asked with a graphic deck picked: that deck's ID.
	 *
	 * @since 1.13.0
	 */
	public const string KEY = '_choose';

	/**
	 * The editor's ID, which the links to it name (`templates/builder/graphic.php`).
	 */
	private const string EDITOR = BuilderAnchors::GRAPHIC;

	/**
	 * The step's fields of the state, where there is none: the review, a step that is not the deck's, a kit with no
	 * graphic.
	 *
	 * @since 1.13.0
	 *
	 * @return array{artwork: bool, away: bool, stage: string}
	 */
	public static function none(): array {
		return array(
			'artwork' => false,
			'away'    => false,
			// The title that names the stage: the picture's, or the editor's while it holds the stage (F7-11, D-3970).
			'stage'   => BuilderAnchors::PICTURE_HEADING,
		);
	}

	/**
	 * The step with its cards away where its width is asked, as the cards' fieldset binds it.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $step The step's view.
	 * @return array<string, mixed>
	 */
	public static function away( array $step ): array {
		$step['away'] = true === ( Cast::map( Cast::map( $step['shelf'] ?? null )['width'] ?? null )['asking'] ?? null );
		return $step;
	}

	/**
	 * The step with its artwork state: on where the request does not ask for the cards and a card that takes a graphic
	 * is the one picked. Where the cards are asked for, the step's form carries the ask.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed>        $step     The step's view.
	 * @param int                         $choosing The deck the request asks the cards in place of, or 0.
	 * @param BuildLink                   $link     The address.
	 * @param callable(BuildLink): string $url      Makes an address.
	 * @return array<string, mixed>
	 */
	public static function onto( array $step, int $choosing, BuildLink $link, callable $url ): array {
		// Each card says it all, so no card keeps another view's Choose: a view's state is merged into the last (the
		// Interactivity API's on the server, from one render to the next in a request).
		$step['options'] = array_map(
			static fn( mixed $card ): array => Cast::map( $card ) + array(
				'away'       => false,
				'hasChoose'  => false,
				'chooseUrl'  => '',
				'chooseText' => '',
				'uploadUrl'  => '#' . self::EDITOR,
			),
			Cast::items( $step['options'] ?? null )
		);
		if ( 0 !== $choosing ) {
			return self::choosing( $step, $choosing, $url( self::cards( $link, 0 ) ) . '#' . self::EDITOR );
		}
		$picked = null;
		foreach ( $step['options'] as $card ) {
			$card = Cast::map( $card );
			if ( true === ( $card['checked'] ?? null ) && '' !== Cast::str( $card['graphic'] ?? null ) ) {
				$picked = $card;
			}
		}
		if ( null === $picked ) {
			return $step;
		}
		$choose          = $url( self::cards( $link, Cast::int( $picked['id'] ?? null ) ) ) . '#' . Cast::str( $picked['input'] ?? null );
		$step['artwork'] = true;
		$step['stage']   = BuilderAnchors::GRAPHIC_HEADING;
		$step['options'] = array_map(
			static function ( mixed $card ) use ( $picked, $choose ): array {
				$card = Cast::map( $card );
				if ( $card['id'] !== $picked['id'] ) {
					return array( 'away' => true ) + $card;
				}
				return array(
					'hasUpload'  => true,
					'hasChoose'  => true,
					'chooseUrl'  => $choose,
					'chooseText' => __( 'Choose a different deck', 'creative-skateboard-builder' ),
				) + $card;
			},
			Cast::items( $step['options'] )
		);
		return self::quiet( $step );
	}

	/**
	 * The step's cards, asked for in place of the picked deck: the cards' form carries the ask, and the picked deck's
	 * link to its upload goes to the artwork state, where the editor is on the stage (D-3880), the cards no longer asked
	 * for.
	 *
	 * @param array<string, mixed> $step     The step's view, each card with its fields of the state.
	 * @param int                  $choosing The deck the cards are asked in place of.
	 * @param string               $upload   The artwork state's address, at the editor.
	 * @return array<string, mixed>
	 */
	private static function choosing( array $step, int $choosing, string $upload ): array {
		$step['options'] = array_map(
			static fn( mixed $card ): array => array_replace( Cast::map( $card ), array( 'uploadUrl' => $upload ) ),
			Cast::items( $step['options'] ?? null )
		);
		$step['tail']    = array_merge(
			Cast::items( $step['tail'] ?? null ),
			array( FormFields::pair( LinkKeys::field( self::KEY ), (string) $choosing ) )
		);
		return $step;
	}

	/**
	 * The shelf's tools away while the picked card is the summary: the width, the search, the chips and Sort.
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
	 * The link Choose a different deck goes to: the deck step's cards at the deck's width, every pick kept, and
	 * deck-alone mode where the page is in it (#374, D-3812); with no deck, the step's artwork state, the cards no longer
	 * asked for (D-3880). Made here, as `BuildLink` shipped before it and gains no method (D-1351).
	 *
	 * @param BuildLink $link The address.
	 * @param int       $deck The picked deck, which the cards are asked in place of, or 0.
	 */
	private static function cards( BuildLink $link, int $deck ): BuildLink {
		// A request begun on the previous release holds its link, which takes neither (D-3807): the page itself, then.
		if ( ! LinkAdded::has( $link ) ) {
			return $link;
		}
		return new BuildLink( $link->picks, step: SlotKey::DECK, assembly: $link->assembly, preset: $link->preset, replace: $link->replace, none: $link->none, shelf: new ShelfQuery( $link->shelf->width ), boardFor: LinkAdded::boardFor( $link ), choose: $deck, alone: LinkAdded::alone( $link ) );
	}
}
