<?php
/**
 * Deck-alone mode for one variable deck, opened from its page before a width is chosen.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Service\AllWidths;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StepShelf;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A variable deck's page with no width chosen opens the deck step in deck-alone mode with no deck picked (#430,
 * D-4235). The link carries the product, `cbuild[_board]`, and keeps it as it keeps the mode, so the builder asks for
 * that product's widths alone, with no All widths and no way to every deck, the rail at the deck and no Next to the
 * trucks; a width chosen picks the product's deck at that width, which opens its editor in the mode, as a width chosen
 * on the page does (the M25 walkthrough's W1, D-4247). A class of its own, as the classes that shipped before it gain
 * no constant or static method (D-1351).
 *
 * @since 1.15.0
 */
final class AloneBoard {

	/**
	 * The link's key for the product, its ID, read only in deck-alone mode.
	 *
	 * @since 1.15.0
	 */
	public const string KEY = '_board';

	/**
	 * The product the link opens the mode for, or 0: none, out of the mode, or the previous release's link, which has
	 * no such field (D-3807).
	 *
	 * @since 1.15.0
	 *
	 * @param object $link The build's link, of this release or the previous one.
	 */
	public static function of( object $link ): int {
		return LinkAdded::alone( $link ) ? Cast::int( get_object_vars( $link )['board'] ?? null ) : 0;
	}

	/**
	 * The link once a width is asked with no deck picked: the product's deck in stock at that width picked, or, where
	 * it has none there, the width left unasked, so the question asks again. Null where the link is not the mode's for a
	 * product, or a deck is picked, or no width is asked.
	 *
	 * @since 1.15.0
	 *
	 * @param State          $state The build's state.
	 * @param BuildLink      $link  The address.
	 * @param StepShelf|null $shelf The step's shelf, or null where the builder has none.
	 */
	public static function picked( State $state, BuildLink $link, ?StepShelf $shelf ): ?BuildLink {
		if ( null === $shelf || ! self::asking( $state->at( SlotKey::DECK ), $link ) || null === SizeName::read( $link->shelf->width ) ) {
			return null;
		}
		foreach ( self::parts( $state, self::of( $link ), $shelf ) as $part ) {
			$size = $part->specs->measure( SpecKey::DeckWidth );
			if ( $part->inStock && null !== $size && SizeName::of( $size ) === $link->shelf->width ) {
				return $link->pick( SlotKey::DECK, $part->id );
			}
		}
		return $link->shelved( new ShelfQuery() );
	}

	/**
	 * The link with no product where the product has no deck on the kit's shelf, removed since or never there: the
	 * builder as without `_board`, so the kit's widths are asked and a width chosen lists its decks (the 1.15.0 audit's
	 * X-3, D-4256). The link as it is where the product has a deck there, a deck is picked, whose width the shelf then
	 * holds, or the builder has no shelf.
	 *
	 * @since 1.15.0
	 *
	 * @param State          $state The build's state.
	 * @param BuildLink      $link  The address.
	 * @param StepShelf|null $shelf The step's shelf, or null where the builder has none.
	 */
	public static function shelved( State $state, BuildLink $link, ?StepShelf $shelf ): BuildLink {
		if ( null === $shelf || ! self::asking( $state->at( SlotKey::DECK ), $link ) || array() !== self::parts( $state, self::of( $link ), $shelf ) ) {
			return $link;
		}
		return new BuildLink( $link->picks, $link->was, $link->step, $link->assembly, $link->preset, $link->brand, $link->size, $link->shown, $link->replace, $link->none, $link->shelf, $link->asked, $link->saved, $link->guide, $link->undo, choose: $link->choose, cart: $link->cart, alone: $link->alone, fit: $link->fit );
	}

	/**
	 * Whether the deck step asks the product's width: the mode for a product, at the deck step, with no deck picked.
	 *
	 * @since 1.15.0
	 *
	 * @param State     $state The build's state, at the step shown.
	 * @param BuildLink $link  The address shown.
	 */
	public static function asking( State $state, BuildLink $link ): bool {
		if ( 0 === self::of( $link ) || SlotKey::DECK !== $state->step ) {
			return false;
		}
		foreach ( $state->steps as $step ) {
			if ( null !== $step->picked && SlotKey::DECK === $step->slot->key ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The view for the product: the step's form keeps it, and while the step asks the width, the question holds the
	 * product's widths alone, each pressable where it has a deck in stock, with no All widths and no search.
	 *
	 * @since 1.15.0
	 *
	 * @param array<string, mixed> $view  The builder's view.
	 * @param State                $state The build's state, at the step shown.
	 * @param BuildLink            $link  The address shown.
	 * @param StepShelf|null       $shelf The step's shelf, or null where the builder has none.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, State $state, BuildLink $link, ?StepShelf $shelf ): array {
		$product = self::of( $link );
		if ( 0 === $product || null === $shelf || State::REVIEW === $state->step ) {
			return $view;
		}
		$step         = Cast::map( $view['step'] ?? null );
		$step['tail'] = array_merge( Cast::items( $step['tail'] ?? null ), array( FormFields::pair( LinkKeys::field( self::KEY ), (string) $product ) ) );
		if ( self::asking( $state, $link ) ) {
			$own              = self::widths( self::parts( $state, $product, $shelf ) );
			$shelved          = Cast::map( $step['shelf'] ?? null );
			$width            = Cast::map( $shelved['width'] ?? null );
			$options          = Cast::items( $width['options'] ?? null );
			$width['options'] = array();
			foreach ( $options as $option ) {
				$option = Cast::map( $option );
				$value  = Cast::str( $option['value'] ?? null );
				if ( isset( $own[ $value ] ) ) {
					$width['options'][] = self::own( $option, $own[ $value ] );
				}
			}
			$width['search']  = array(
				'shown' => false,
				'text'  => '',
				'link'  => '',
				'url'   => '',
			);
			$shelved['width'] = $width;
			$step['shelf']    = $shelved;
		}
		$view['step'] = $step;
		return $view;
	}

	/**
	 * The product's decks the deck step offers, of any width: its look on the shelf of every width.
	 *
	 * @param State     $state   The build's state.
	 * @param int       $product The product.
	 * @param StepShelf $shelf   The step's shelf.
	 * @return list<Part>
	 */
	private static function parts( State $state, int $product, StepShelf $shelf ): array {
		$view = $shelf->of( $state->at( SlotKey::DECK ), new ShelfQuery( AllWidths::VALUE, shown: Shelf::MOST ) );
		foreach ( null === $view ? array() : array_merge( $view->listing->looks, $view->listing->soldOut ) as $card ) {
			if ( $product === $card->look->product ) {
				return $card->look->parts();
			}
		}
		return array();
	}

	/**
	 * The widths of the product's decks, by name, each with whether one of them is in stock.
	 *
	 * @param list<Part> $parts The product's decks.
	 * @return array<string, bool>
	 */
	private static function widths( array $parts ): array {
		$widths = array();
		foreach ( $parts as $part ) {
			$size = $part->specs->measure( SpecKey::DeckWidth );
			if ( null !== $size ) {
				$name            = SizeName::of( $size );
				$widths[ $name ] = ( $widths[ $name ] ?? false ) || $part->inStock;
			}
		}
		return $widths;
	}

	/**
	 * A width's button for the product: its width alone where it has a deck in stock, as the product is one deck, or
	 * none in stock, not pressable.
	 *
	 * @param array<string, mixed> $option  The width's button, as the kit's question has it.
	 * @param bool                 $inStock Whether the product has a deck in stock at it.
	 * @return array<string, mixed>
	 */
	private static function own( array $option, bool $inStock ): array {
		$text = Cast::str( $option['text'] ?? null );
		return array(
			'count'    => $inStock ? '' : __( 'None in stock', 'creative-skateboard-builder' ),
			/* translators: %s: a deck width, such as 8.25″. */
			'said'     => $inStock ? $text : sprintf( __( '%s, none in stock', 'creative-skateboard-builder' ), $text ),
			'disabled' => ! $inStock,
		) + $option;
	}
}
