<?php
/**
 * The ready builds' tiles at the builder's start (spec: Presets; S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The ready builds' tiles at the builder's start (spec: Presets).
 *
 * A Help me choose build is drawn as the same tile.
 *
 * @since 1.7.0
 */
final class PresetsView {

	/**
	 * The preset tiles (spec: Presets): on a build not yet begun, one for each preset the answer offers, with its total,
	 * a line on who it is for, and any part that keeps it from the cart named. From 1.1.0 none where the kit's Show
	 * ready builds is off, and none with a part that's gone, sold out or no longer fits: the answer says `shown` (#104,
	 * D-336). Each is
	 * a GET form whose button starts the build at the review (spec: Search, "Picks, filters, Show more and presets are
	 * buttons in GET forms"), its fields the preset's part IDs as a build link writes them, each checked again when it
	 * arrives.
	 *
	 * @param array<string, mixed>    $answer The state's answer.
	 * @param BuildLink               $link   The address.
	 * @param State                   $state  The build's state.
	 * @param callable(string):string $label  A slot's label.
	 * @return array{shown: bool, heading: string, tiles: list<array<string, mixed>>}
	 */
	public static function presets( array $answer, BuildLink $link, State $state, callable $label ): array {
		$tiles = array();
		// At the start alone: on the first step, with nothing picked. A build begun is the shopper's own.
		if ( self::atStart( $state, $link ) ) {
			// The answer lists every preset in the kit's order, each saying whether a shopper is offered it (#104) and its
			// place among the kit's, which `cbuild[preset]` takes. One not shown has no tile (D-336).
			foreach ( Cast::items( $answer['presets'] ?? null ) as $preset ) {
				$preset = Cast::map( $preset );
				if ( false === ( $preset['shown'] ?? true ) ) {
					continue;
				}
				$at    = Cast::int( $preset['at'] ?? null );
				$picks = array();
				foreach ( Cast::items( $preset['picks'] ?? null ) as $pick ) {
					$pick                                        = Cast::map( $pick );
					$picks[ Cast::str( $pick['slot'] ?? null ) ] = Cast::int( $pick['part'] ?? null );
				}
				[ $notes, $whole ] = self::notes( $preset, $label );
				$tiles[]           = self::tile( $state, new BuildLink( $picks, null, State::REVIEW, null, $at ), $preset['image'] ?? null, Cast::str( $preset['name'] ?? null ), Cast::str( $preset['description'] ?? null ), $whole ? Cast::str( Cast::map( $preset['total'] ?? null )['text'] ?? null ) : '', $notes, Cast::bool( $preset['drawn'] ?? null ) );
			}
		}
		return array(
			'shown'   => array() !== $tiles,
			'heading' => __( 'Start from a ready build', 'creative-skateboard-builder' ),
			'tiles'   => $tiles,
		);
	}

	/**
	 * A preset's notes, one line a slot: a part refused comes first and leaves its slot empty, which says the same
	 * again. From 1.1.0 the answer shows only presets with nothing keeping them from the cart (#104), so a tile has
	 * none. And whether the build is whole: a slot left without its part leaves the build short of it, and its total
	 * short with it.
	 *
	 * @param array<string, mixed>     $preset The preset, as the answer lists it.
	 * @param callable(string): string $label  A slot's label.
	 * @return array{0: list<array{text: string}>, 1: bool}
	 */
	private static function notes( array $preset, callable $label ): array {
		$notes = array();
		$whole = true;
		foreach ( Cast::items( $preset['problems'] ?? null ) as $problem ) {
			$problem = Cast::map( $problem );
			$code    = Problem::tryFrom( Cast::str( $problem['code'] ?? null ) );
			$slot    = Cast::str( $problem['slot'] ?? null );
			$whole   = $whole && Problem::SlotEmpty !== $code && Problem::PartNotInSlot !== $code;
			if ( ! isset( $notes[ $slot ] ) ) {
				$notes[ $slot ] = array( 'text' => null === $code ? Cast::str( $problem['message'] ?? null ) : RefusalWords::named( $code, $label( $slot ), Cast::str( $problem['name'] ?? null ) ) );
			}
		}
		return array( array_values( $notes ), $whole );
	}

	/**
	 * Whether the builder is at its start: on the first step, with nothing picked and no preset. The ready builds and
	 * the guided start show there alone; a build begun is the shopper's own.
	 *
	 * @since 1.3.0
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address.
	 */
	public static function atStart( State $state, BuildLink $link ): bool {
		return array() === $link->picks && null === $link->preset && ( $state->kit->slots->keys()[0] ?? '' ) === $state->step;
	}

	/**
	 * A ready build's tile (spec: Presets; #134): its picture, name, a line on what it is, its total and its notes, and
	 * the GET form's fields that start it at the review, its part IDs as a build link writes them, each checked again
	 * when it arrives. The tile shows the build, so it takes each part's classes from another plugin, merged: a flagged
	 * deck blurs it as it blurs the deck's card (Cowork's review of 1.0.0, F19; D-309). A picture that is the deck's
	 * layer image, as a build Help me choose recommends may show, is marked drawn, as the card's is (D-408).
	 *
	 * @param State                     $state       The build's state.
	 * @param BuildLink                 $start       The link the tile starts.
	 * @param mixed                     $image       Its picture, as a card holds one, or null.
	 * @param string                    $name        Its name.
	 * @param string                    $description Its line, or empty.
	 * @param string                    $total       Its total, or empty for none shown.
	 * @param list<array{text: string}> $notes       Its notes.
	 * @param bool                      $drawn       Whether its picture is the deck's layer image, not a photo.
	 * @return array<string, mixed>
	 */
	public static function tile( State $state, BuildLink $start, mixed $image, string $name, string $description, string $total, array $notes, bool $drawn ): array {
		$photo = $drawn ? array( ThemeClasses::CLASS_PRESET_PHOTO, ThemeClasses::CLASS_PRESET_DRAWN ) : array( ThemeClasses::CLASS_PRESET_PHOTO );
		foreach ( $start->picks as $slot => $part ) {
			$photo = array_merge( $photo, explode( ' ', PartClasses::flagged( array(), $state->id, $slot, $part ) ) );
		}
		return AnswerImage::image( $image ) + array(
			'name'           => $name,
			'description'    => $description,
			'hasDescription' => '' !== $description,
			'total'          => $total,
			'hasTotal'       => '' !== $total,
			'notes'          => $notes,
			'fields'         => FormFields::flat( $start->query( $state->kit->slots ) ),
			'photoClasses'   => implode( ' ', array_unique( array_filter( $photo, static fn( string $name ): bool => '' !== $name ) ) ),
			/* translators: %s: a preset's name, such as Street. */
			'button'         => sprintf( __( 'Start from %s', 'creative-skateboard-builder' ), $name ),
		);
	}
}
