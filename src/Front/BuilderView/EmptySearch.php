<?php
/**
 * What a search that lists nothing says, and the way on it offers (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a search that lists nothing says, and the way on it offers.
 *
 * @since 1.7.0
 */
final class EmptySearch {

	/**
	 * What a search that lists nothing says, and the way on (spec: Search, "When nothing is found"): the widths its
	 * matches come in, with a button to each; or how many parts that don't fit match, with a link to why; or that
	 * nothing matches, with Clear search. Shown only where a search lists nothing.
	 *
	 * @param array<string, mixed> $shelf   The answer's shelf, or nothing where there is none.
	 * @param string               $slot    The step's slot.
	 * @param list<mixed>          $options The cards listed.
	 * @return array<string, mixed>
	 */
	public static function found( array $shelf, string $slot, array $options ): array {
		$query     = Cast::str( $shelf['query'] ?? null );
		$shown     = '' !== $query && array() === $options && array() === Cast::items( $shelf['sold_out'] ?? null );
		$elsewhere = array();
		foreach ( $shown ? Cast::items( $shelf['elsewhere'] ?? null ) : array() as $width ) {
			$width       = Cast::map( $width );
			$elsewhere[] = array(
				'value' => Cast::str( $width['value'] ?? null ),
				'text'  => Cast::str( $width['text'] ?? null ),
				/* translators: %s: a deck width, such as 8.5″. */
				'label' => sprintf( __( 'Show %s decks', 'creative-skateboard-builder' ), Cast::str( $width['text'] ?? null ) ),
			);
		}
		$asked  = WidthQuestion::shown( $shelf, 'text' );
		$hidden = Cast::int( $shelf['hidden_matching'] ?? null );
		// Parts that match but don't fit are said only where no other width has the search's matches.
		$why = $shown && array() === $elsewhere && $hidden > 0;
		if ( ! $shown ) {
			$text = '';
		} elseif ( array() !== $elsewhere ) {
			$text = ListWords::sentences(
				self::noWidth( $asked, $query ),
				/* translators: 1: what the shopper searched for. 2: deck widths, such as 8″ or 8.5″. */
				sprintf( __( '%1$s comes in %2$s.', 'creative-skateboard-builder' ), $query, ListWords::either( array_column( $elsewhere, 'text' ) ) )
			);
		} elseif ( $why ) {
			/* translators: %s: how many parts match the search. */
			$text = sprintf( _n( '%s part matches, but it doesn\'t fit your build.', '%s parts match, but they don\'t fit your build.', $hidden, 'creative-skateboard-builder' ), PlainNumber::of( $hidden ) );
		} elseif ( SlotKey::DECK === $slot && '' !== $asked ) {
			$text = self::noWidth( $asked, $query );
		} else {
			$text = self::noMatch( $slot, $query );
		}
		return array(
			'shown'     => $shown,
			'text'      => $text,
			'widths'    => $elsewhere,
			'hasWidths' => array() !== $elsewhere,
			'why'       => array(
				'shown' => $why,
				'text'  => __( 'See why', 'creative-skateboard-builder' ),
			),
			'clear'     => array(
				'shown' => $shown && array() === $elsewhere && 0 === $hidden,
				'text'  => __( 'Clear search', 'creative-skateboard-builder' ),
				'name'  => LinkKeys::field( LinkKeys::QUERY ),
			),
		);
	}

	/**
	 * "No 8.25″ decks match Rascals.": said alone, or before the widths that have it (the 1.11.0 release audit's D-3,
	 * D-3544).
	 *
	 * @param string $asked The deck width asked for.
	 * @param string $query What the shopper searched for.
	 */
	private static function noWidth( string $asked, string $query ): string {
		/* translators: 1: a deck width, such as 8.25″. 2: what the shopper searched for. */
		return sprintf( __( 'No %1$s decks match %2$s.', 'creative-skateboard-builder' ), $asked, $query );
	}

	/**
	 * "No decks match Rascals.", in the step's own words.
	 *
	 * @param string $slot  The step's slot.
	 * @param string $query What the shopper searched for.
	 */
	private static function noMatch( string $slot, string $query ): string {
		return sprintf(
			match ( $slot ) {
				/* translators: %s: what the shopper searched for. */
				SlotKey::DECK     => __( 'No decks match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::TRUCKS   => __( 'No trucks match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::WHEELS   => __( 'No wheels match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::BEARINGS => __( 'No bearings match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::RISERS   => __( 'No risers match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::HARDWARE => __( 'No hardware matches %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::GRIP     => __( 'No grip tape matches %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				default           => __( 'No parts match %s.', 'creative-skateboard-builder' ),
			},
			$query
		);
	}
}
