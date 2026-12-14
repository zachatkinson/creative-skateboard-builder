<?php
/**
 * The picked deck's way to its upload.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\UploadWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once a deck that takes the shopper's graphic is picked, its card links to the upload, and the status says it stands
 * under the list (#295, D-2736). The editor stays after the step's cards: it is a form of its own, and the cards are in
 * the step's, which it can't stand inside. Only where the editor is shown and offers an upload, and no graphic is on the
 * deck yet (the lane audit's minor 6, D-2743).
 *
 * @since 1.10.0
 */
final class UploadLink {

	/**
	 * The step's cards, each whose deck takes a graphic given the link's words in `upload`, and the picked one's line,
	 * `hasUpload`, shown where the editor offers an upload; every other's line hidden (D-2812). The words are on each
	 * such card, so the store keeps the line's room at the deck's press, as tall as the link its answer brings (D-2814).
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, mixed> $step   The step's part of the view.
	 * @param array<string, mixed> $editor The editor's part of the view.
	 * @return array<string, mixed>
	 */
	public static function onto( array $step, array $editor ): array {
		if ( ! array_key_exists( 'options', $step ) ) {
			return $step;
		}
		$open            = self::open( $editor );
		$step['options'] = array_map(
			static function ( mixed $card ) use ( $open ): array {
				$card  = Cast::map( $card );
				$takes = '' !== Cast::str( $card['graphic'] ?? null );
				// On a line of its own, apart from the swaps', which a deck never has (#135, D-2812).
				return array(
					'upload'    => $takes ? UploadWords::link() : '',
					'hasUpload' => $takes && $open && true === ( $card['checked'] ?? false ),
				) + $card;
			},
			Cast::items( $step['options'] )
		);
		return $step;
	}

	/**
	 * The status, with where the upload is said after it where one is offered, on the answer to the deck's pick alone:
	 * a render after it that keeps the deck, Show more or a width, says the build without it (D-2743). A build with no
	 * picks sends none before its first, so a link with none before counts as the deck's pick.
	 *
	 * @since 1.10.0
	 *
	 * @param string               $status The status.
	 * @param array<string, mixed> $editor The editor's part of the view.
	 * @param BuildLink            $link   The address the view is drawn for.
	 */
	public static function said( string $status, array $editor, BuildLink $link ): string {
		$picked = ( ( $link->was ?? array() )[ SlotKey::DECK ] ?? null ) !== ( $link->picks[ SlotKey::DECK ] ?? null );
		return $picked && self::open( $editor ) ? ListWords::sentencesOf( '' === $status ? array( UploadWords::below() ) : array( $status, UploadWords::below() ) ) : $status;
	}

	/**
	 * Whether the editor is shown and offers an upload, with no graphic on the deck yet.
	 *
	 * @param array<string, mixed> $editor The editor's part of the view.
	 */
	private static function open( array $editor ): bool {
		return true === ( $editor['shown'] ?? false ) && true !== ( $editor['closed'] ?? false ) && true !== ( Cast::map( $editor['art'] ?? null )['shown'] ?? false );
	}
}
