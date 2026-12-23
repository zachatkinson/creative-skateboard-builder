<?php
/**
 * The review's rows, a slot each, with its part, its fit, its price and its thumbnail (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildWarnings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StateBearings;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Words\FindingWords;
use CreativeBranding\SkateboardBuilder\Words\NameWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The review's rows, a slot each, with its part, its fit, its price and its thumbnail.
 *
 * @since 1.7.0
 */
final class ReviewRows {

	/**
	 * The rows: the build by slot with a Change link each (spec: Review and add to cart).
	 *
	 * @param State                                      $state   The build's state.
	 * @param array<string, mixed>                       $answer  The state's answer.
	 * @param BuildLink                                  $link    The address of what is shown.
	 * @param callable(BuildLink): string                $url     Makes an address.
	 * @param list<string>                               $steps   The slots that are steps.
	 * @param array<string, int>                         $counted The part the total counts in each slot.
	 * @param array<string, array<string, mixed>>        $lines   The total's lines, by slot.
	 * @param callable(string): string                   $label   A slot's label.
	 * @param array<string, list<array<string, string>>> $swaps   Each slot's smart swaps' controls (#135).
	 * @return list<array<string, mixed>>
	 */
	public static function rows( State $state, array $answer, BuildLink $link, callable $url, array $steps, array $counted, array $lines, callable $label, array $swaps ): array {
		$wrong = array();
		foreach ( Cast::items( $answer['problems'] ?? null ) as $problem ) {
			$problem                                      = Cast::map( $problem );
			$wrong[ Cast::str( $problem['slot'] ?? '' ) ] = Cast::str( $problem['message'] ?? null );
		}
		$warned     = BuildWarnings::of( $state->validation );
		$included   = StateBearings::included( $state );
		$thumbnails = self::thumbnails( Cast::map( $answer['picture'] ?? null ) );
		$items      = array();
		foreach ( $state->kit->slots->keys() as $slot ) {
			if ( in_array( $slot, $steps, true ) ) {
				[ $classes, $photo ] = self::photo( $state->id, $slot, $counted[ $slot ] ?? null, isset( $wrong[ $slot ] ), $thumbnails );
				[ $note, $links ]    = self::warned( $warned[ $slot ][0] ?? null, $link, $url, $steps );
				$controls            = array( ...$links, ...( $swaps[ $slot ] ?? array() ) );
				$items[]             = array( 'key' => $slot ) + $classes + array(
					'label'  => $label( $slot ),
					'name'   => isset( $counted[ $slot ] ) ? Cast::str( $lines[ $slot ]['name'] ?? null ) : __( 'None', 'creative-skateboard-builder' ),
					'fits'   => ! isset( $wrong[ $slot ] ),
					'fit'    => $wrong[ $slot ] ?? ( isset( $counted[ $slot ] ) ? ( $note ?? __( 'Fits', 'creative-skateboard-builder' ) ) : '' ),
					'amount' => isset( $counted[ $slot ] ) ? Cast::str( $lines[ $slot ]['amount'] ?? null ) : '',
				) + self::change( $url( $link->at( $slot ) ), $label( $slot ) ) + array(
					// The slot's smart swaps, under its row (#135, D-397), after the step a warning names (#410).
					'swaps'    => $controls,
					'hasSwaps' => array() !== $controls,
				) + $photo;
			} elseif ( SlotKey::BEARINGS === $slot && $included ) {
				$items[] = self::included( $link, $url, $label );
			}
		}
		return $items;
	}

	/**
	 * What a row says of the engine's warning on its part, the step's own words (#410, D-4095): the card's short label,
	 * "Needs ¼″ risers with your trucks", or the finding's sentence where it has none, in place of "Fits". Wheels that
	 * need risers link to the risers step, under the row where its swaps go, when the kit's risers are a step.
	 *
	 * @param Finding|null                $finding The first warning on the row's part, or null.
	 * @param BuildLink                   $link    The address of what is shown.
	 * @param callable(BuildLink): string $url     Makes an address.
	 * @param list<string>                $steps   The slots that are steps.
	 * @return array{0: string|null, 1: list<array{id: string, url: string, text: string}>} The words, or null; the links.
	 */
	private static function warned( ?Finding $finding, BuildLink $link, callable $url, array $steps ): array {
		if ( null === $finding ) {
			return array( null, array() );
		}
		$short = FindingWords::short( $finding );
		$note  = '' === $short ? FindingWords::finding( $finding ) : $short;
		if ( MessageCode::WheelNeedsRiser !== $finding->code || ! in_array( SlotKey::RISERS, $steps, true ) ) {
			return array( $note, array() );
		}
		return array(
			$note,
			array(
				array(
					'id'   => 'cbuild-review-risers',
					'url'  => $url( $link->at( SlotKey::RISERS ) ),
					'text' => __( 'Choose risers', 'creative-skateboard-builder' ),
				),
			),
		);
	}

	/**
	 * The row's classes and its thumbnail. What another plugin adds lands on the row and on its thumbnail, so a flagged
	 * part blurs here too (#132). The deck's layer image is marked as its card's is, so a plugin that flags only a layer
	 * image blurs it and leaves a photo sharp (D-398).
	 *
	 * @param int                                 $kit        The kit product's ID.
	 * @param string                              $slot       The row's slot.
	 * @param int|null                            $part       The part the total counts there, or null.
	 * @param bool                                $wrong      Whether the slot keeps the build from the cart.
	 * @param array<string, array<string, mixed>> $thumbnails Each picked part's thumbnail, by slot.
	 * @return array{0: array{classes: string, photoClasses: string}, 1: array<string, mixed>} The classes, and the photo.
	 */
	private static function photo( int $kit, string $slot, ?int $part, bool $wrong, array $thumbnails ): array {
		$own   = $wrong ? array( ThemeClasses::CLASS_REVIEW_ITEM, ThemeClasses::CLASS_REVIEW_ITEM . '--wrong' ) : array( ThemeClasses::CLASS_REVIEW_ITEM );
		$added = null === $part ? array() : PartClasses::added( $kit, $slot, $part );
		$photo = null !== $part && isset( $thumbnails[ $slot ] ) ? $thumbnails[ $slot ] : AnswerImage::image( null );
		$marks = true === ( $photo['drawn'] ?? null ) ? array( ThemeClasses::CLASS_REVIEW_PHOTO, ThemeClasses::CLASS_REVIEW_DRAWN ) : array( ThemeClasses::CLASS_REVIEW_PHOTO );
		unset( $photo['drawn'] );
		return array(
			array(
				'classes'      => PartClasses::joined( $own, $added ),
				'photoClasses' => PartClasses::joined( $marks, $added ),
			),
			$photo,
		);
	}

	/**
	 * Wheels sold with their bearings fill the slot (spec: Bearings, D-246): said, and changed with the wheels. The
	 * row has no picture of its own and keeps the thumbnail's place, empty (#132).
	 *
	 * @param BuildLink                   $link  The address of what is shown.
	 * @param callable(BuildLink): string $url   Makes an address.
	 * @param callable(string): string    $label A slot's label.
	 * @return array<string, mixed>
	 */
	private static function included( BuildLink $link, callable $url, callable $label ): array {
		return array(
			'key'     => SlotKey::BEARINGS,
			'classes' => ThemeClasses::CLASS_REVIEW_ITEM,
			'label'   => $label( SlotKey::BEARINGS ),
			'name'    => __( 'Included with your wheels', 'creative-skateboard-builder' ),
			'fits'    => true,
			'fit'     => '',
			'amount'  => '',
		) + self::change( $url( $link->at( SlotKey::WHEELS ) ), $label( SlotKey::WHEELS ) ) + array(
			'swaps'        => array(),
			'hasSwaps'     => false,
			'photoClasses' => ThemeClasses::CLASS_REVIEW_PHOTO,
		) + AnswerImage::image( null );
	}

	/**
	 * A row's Change link: "Change" to the eye, as the prototype has it, and read with the slot it changes.
	 *
	 * @param string $url   Where it goes.
	 * @param string $label The label of the slot it changes.
	 * @return array{url: string, text: string, change: string}
	 */
	private static function change( string $url, string $label ): array {
		return array(
			'url'    => $url,
			'text'   => __( 'Change', 'creative-skateboard-builder' ),
			/* translators: %s: a slot's label, such as Trucks. */
			'change' => sprintf( __( 'Change %s', 'creative-skateboard-builder' ), NameWords::inSentence( $label ) ),
		);
	}

	/**
	 * Each picked part's thumbnail for its line in the review, by slot (#132, D-403): the picture its card shows, in
	 * the same rendition, so a part already seen loads nothing new. A deck whose card draws its layer image small (#99)
	 * has that, from the picture's own deck layer; any other part, its card's photo. Read from the answer's picture,
	 * which holds each counted part's card image, so nothing is asked for again.
	 *
	 * @param array<string, mixed> $picture The answer's picture, before the stage puts a large photo in the board's place.
	 * @return array<string, array<string, mixed>>
	 */
	private static function thumbnails( array $picture ): array {
		$thumbnails = array();
		foreach ( Cast::items( $picture['items'] ?? null ) as $item ) {
			$item = Cast::map( $item );
			$thumbnails[ Cast::str( $item['slot'] ?? null ) ] = AnswerImage::image( $item['image'] ?? null );
		}
		foreach ( Cast::items( $picture['layers'] ?? null ) as $layer ) {
			$layer = Cast::map( $layer );
			$drawn = SlotKey::DECK === Cast::str( $layer['slot'] ?? null ) ? DeckThumbnail::drawn( array( 'layers' => array( $layer ) ) ) : null;
			if ( null !== $drawn ) {
				// Kept, so the row marks it drawn as the card is (D-398).
				$thumbnails[ SlotKey::DECK ] = $drawn;
			}
		}
		return $thumbnails;
	}
}
