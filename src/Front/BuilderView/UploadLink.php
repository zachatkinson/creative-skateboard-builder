<?php
/**
 * The picked deck's way to its upload.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\UploadWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once a deck that takes the shopper's graphic is picked, its card links to the upload, and the status says it stands
 * under the list (#295, D-2736). The editor stays after the step's cards: it is a form of its own, and the cards are in
 * the step's, which it can't stand inside. Only where the editor is shown and offers an upload.
 *
 * @since 1.10.0
 */
final class UploadLink {

	/**
	 * The step's cards, the picked one that takes a graphic given the link's words in `upload`, in its line of links,
	 * `hasSwaps`, shown; each other's `upload` empty.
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
				$card = Cast::map( $card );
				if ( ! $open || true !== ( $card['checked'] ?? false ) || '' === Cast::str( $card['graphic'] ?? null ) ) {
					return array( 'upload' => '' ) + $card;
				}
				// In the line the picked card holds for its swaps from the press, so nothing under it moves (#228).
				return array(
					'upload'   => UploadWords::link(),
					'hasSwaps' => true,
				) + $card;
			},
			Cast::items( $step['options'] )
		);
		return $step;
	}

	/**
	 * The status, with where the upload is said after it where one is offered.
	 *
	 * @since 1.10.0
	 *
	 * @param string               $status The status.
	 * @param array<string, mixed> $editor The editor's part of the view.
	 */
	public static function said( string $status, array $editor ): string {
		return self::open( $editor ) ? trim( $status . ' ' . UploadWords::below() ) : $status;
	}

	/**
	 * Whether the editor is shown and offers an upload.
	 *
	 * @param array<string, mixed> $editor The editor's part of the view.
	 */
	private static function open( array $editor ): bool {
		return true === ( $editor['shown'] ?? false ) && true !== ( $editor['closed'] ?? false );
	}
}
