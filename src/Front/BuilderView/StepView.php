<?php
/**
 * A step: its cards, each with its fit, its price and its picture, and the deck's width against the rest (S14-1,
 * D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardPicture;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PartClasses;
use CreativeBranding\SkateboardBuilder\Front\Shown;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A step: its cards, each with its fit, its price and its picture, and the deck's width against the rest (S14-1,
 * D-1142).
 *
 * @since 1.7.0
 */
final class StepView {

	/**
	 * The step: its form's fields, its options as cards, and where Back and Next go.
	 *
	 * @param State                                      $state   The build's state.
	 * @param array<string, mixed>                       $answer  The state's answer.
	 * @param BuildLink                                  $link    The address of what is shown.
	 * @param callable(BuildLink): string                $url     Makes an address.
	 * @param list<string>                               $steps   The slots that are steps.
	 * @param array<string, int>                         $counted The part the total counts in each slot.
	 * @param array<string, array<string, mixed>>        $lines   The total's lines, by slot.
	 * @param array<string, array<string, mixed>>        $about   The answer's steps, by slot.
	 * @param array<string, list<array<string, string>>> $swaps Each slot's smart swaps' controls (#135).
	 * @return array<string, mixed>
	 */
	public static function step( State $state, array $answer, BuildLink $link, callable $url, array $steps, array $counted, array $lines, array $about, array $swaps = array() ): array {
		$slot  = $state->step;
		$step  = $about[ $slot ] ?? array();
		$keys  = $state->kit->slots->keys();
		$place = array_flip( $steps )[ $slot ];
		$next  = $steps[ $place + 1 ] ?? State::REVIEW;
		$width = SlotKey::DECK === $slot ? '' : self::deckWidth( $answer );
		// What the step's parts were checked against, as a fitting part's two labels.
		$against = self::against( Cast::strings( $step['against'] ?? null ), $width, static fn( string $key ): string => Cast::str( Cast::map( $about[ $key ] ?? null )['label'] ?? $key ) );

		// The width asked, for a picked deck its look is not made in, whose card says so (#81).
		$asked = null;
		foreach ( Cast::items( Cast::map( $answer['shelf'] ?? null )['widths'] ?? null ) as $offered ) {
			$asked = Cast::bool( Cast::map( $offered )['selected'] ?? null ) ? Cast::map( $offered ) : $asked;
		}
		// The ready builds' names, by their places among the kit's, for a card a ready build picks (#137, D-392).
		$builds = array();
		foreach ( Cast::items( $answer['presets'] ?? null ) as $preset ) {
			$preset                                       = Cast::map( $preset );
			$builds[ Cast::int( $preset['at'] ?? null ) ] = Cast::str( $preset['name'] ?? null );
		}
		// The kit's switches for the cards' picks and ratings, and a plugin's answer, asked once a step (D-409). A rating
		// comes only while WooCommerce's star ratings are on, which the card asks itself (D-392).
		$picking = Shown::picks( $state->id, $state->kit->settings );
		$rates   = Shown::ratings( $state->id, $state->kit->settings );
		$card    = function ( array $option, array $look = array() ) use ( $state, $slot, $counted, $against, $asked, $builds, $swaps, $picking, $rates ): array {
			$id   = Cast::int( $option['id'] ?? null );
			$card = Cast::map( $option['card'] ?? null );
			// Which ready builds pick it, and its rating, each said on the card where it has one and the kit shows it
			// (#137, D-392, D-409).
			$picks = array();
			foreach ( $picking ? Cast::items( $option['presets'] ?? null ) : array() as $at ) {
				$named = $builds[ Cast::int( $at ) ] ?? '';
				if ( '' !== $named ) {
					$picks[] = $named;
				}
			}
			$pickedFor = Words::pickedFor( $picks );
			$rating    = $rates && isset( $card['rating'] ) ? Cast::map( $card['rating'] ) : array();
			$rated     = Cast::str( $rating['text'] ?? null );
			// A look's card names its product, not a size of it, and the look by what tells it from the product's
			// others (D-273); a part listed alone keeps its own name.
			$product = Cast::str( $look['name'] ?? null );
			$name    = '' !== $product ? $product : Cast::str( $card['name'] ?? null );
			$seen    = implode( _x( ', ', 'between values in a list', 'creative-skateboard-builder' ), Cast::strings( $look['look'] ?? null ) );
			/* translators: 1: a product's name, such as Katie. 2: what tells one look of it from another, such as Mint. */
			$title  = '' === $seen ? $name : sprintf( __( '%1$s, %2$s', 'creative-skateboard-builder' ), $name, $seen );
			$brand  = Cast::str( $look['brand'] ?? null );
			$size   = Cast::str( Cast::map( $option['size'] ?? null )['text'] ?? null );
			$others = array();
			foreach ( Cast::items( $look['sizes'] ?? null ) as $other ) {
				$text = Cast::str( Cast::map( $other )['text'] ?? null );
				if ( '' !== $text && $text !== $size ) {
					$others[] = $text;
				}
			}
			// A deck's card says the look's other widths, or that it is made in this one alone (F14, #99).
			$also      = SlotKey::DECK === $slot ? ( array() === $others && array() !== $look ? Words::only( $size ) : Words::also( $others ) ) : '';
			$board     = Cast::map( $option['board'] ?? null );
			$change    = Cast::str( Cast::map( $option['delta'] ?? null )['change'] ?? null );
			$checked   = ( $counted[ $slot ] ?? null ) === $id;
			$available = Cast::bool( $option['available'] ?? null );
			$fit       = Cast::str( $option['fit'] ?? null );
			$notes     = array();
			$short     = '';
			foreach ( Cast::items( $option['messages'] ?? null ) as $message ) {
				$message = Cast::map( $message );
				$short   = '' === $short ? Cast::str( $message['short'] ?? null ) : $short;
				// A spec the owner left out and the rule assumed is the owner's to fix, and the catalogue check says so. A
				// card that fits keeps quiet about it; one that warns or is blocked says it, since it may be the reason.
				if ( 'fits' === $fit && 'fits' === Cast::str( $message['severity'] ?? null ) ) {
					continue;
				}
				$notes[] = array( 'text' => Cast::str( $message['text'] ?? null ) );
			}
			if ( $checked && null !== $asked && SlotKey::DECK === $slot && Cast::str( Cast::map( $option['size'] ?? null )['value'] ?? null ) !== Cast::str( $asked['value'] ?? null ) ) {
				/* translators: 1: the picked deck's width, such as 8.25″. 2: the width asked, such as 8.5″. */
				$notes[] = array( 'text' => sprintf( __( 'Picked in %1$s. Not made in %2$s.', 'creative-skateboard-builder' ), $size, Cast::str( $asked['text'] ?? null ) ) );
			}
			$input = 'cbuild-' . $state->id . '-' . $id;
			// The picked card's sizes, where the shopper chooses one: radios of the step's own field, after the card. The
			// card's own radio then stands aside, so that one radio of the step is checked (D-279).
			$field  = BuildLink::PARAM . '[' . $slot . ']';
			$inputs = array();
			foreach ( Cast::items( $look['sized'] ?? null ) as $sized ) {
				$sized    = Cast::map( $sized );
				$part     = Cast::int( $sized['part'] ?? null );
				$inStock  = Cast::bool( $sized['in_stock'] ?? null );
				$picked   = Cast::bool( $sized['picked'] ?? null );
				$inputs[] = array(
					'id'       => $input . '-size-' . $part,
					'name'     => $field,
					'value'    => (string) $part,
					'text'     => Cast::str( $sized['text'] ?? null ),
					'checked'  => $picked,
					'disabled' => ! $inStock && ! $picked,
					/* translators: %s: a size, such as 54 mm. */
					'label'    => $inStock ? Cast::str( $sized['text'] ?? null ) : sprintf( __( '%s, sold out', 'creative-skateboard-builder' ), Cast::str( $sized['text'] ?? null ) ),
				);
			}
			$grouped = $checked && array() !== $inputs;
			// The pick's smart swaps, on its card alone, so a plain card is as tall as before (#135, D-397).
			$offers = $checked ? ( $swaps[ $slot ] ?? array() ) : array();
			return array(
				'id'            => $id,
				'input'         => $input,
				// The radio is named by its part alone; what else the card says describes it, so that a screen reader
				// says the price, stock, fit and notes after the name (spec: Accessibility).
				'about'         => $input . '-about',
				'notesId'       => $input . '-notes',
				// The brand, shown above the name, is said first of what describes it (D-273).
				'brandId'       => $input . '-brand',
				'describedby'   => ( '' === $brand ? '' : $input . '-brand ' ) . $input . '-about ' . $input . '-notes',
				'value'         => (string) $id,
				'brand'         => $brand,
				'hasBrand'      => '' !== $brand,
				'name'          => $name,
				'look'          => $seen,
				'hasLook'       => '' !== $seen,
				'price'         => Cast::str( $card['price'] ?? null ),
				/* translators: %s: a part's name. */
				'choose'        => sprintf( __( 'Choose %s', 'creative-skateboard-builder' ), $title ),
				'checked'       => $checked,
				'field'         => $grouped ? '' : $field,
				'hasSizes'      => $grouped,
				'sizeGroup'     => array(
					/* translators: %s: a look's name, such as Retna Cruiser, Mint. */
					'legend' => sprintf( __( 'Size for %s', 'creative-skateboard-builder' ), $title ),
					'inputs' => $grouped ? $inputs : array(),
				),
				'swaps'         => $offers,
				'hasSwaps'      => array() !== $offers,
				// A part the shop cannot supply cannot be picked. One a link or a preset brought stays in the form, so
				// that the build still names it until the shopper swaps it.
				'disabled'      => ! $available && ! $checked,
				'soldOut'       => ! $available,
				'url'           => Cast::str( $card['url'] ?? null ),
				/* translators: %s: a part's name. */
				'page'          => sprintf( __( 'See the page for %s', 'creative-skateboard-builder' ), $title ),
				// Under the full price, once the step has a pick (D-249).
				'delta'         => $change,
				'hasDelta'      => '' !== $change,
				'also'          => $also,
				'hasAlso'       => '' !== $also,
				'stock'         => Cast::str( $card['stock'] ?? null ),
				'stockClass'    => 'cbuild-card__stock cbuild-card__stock--' . sanitize_html_class( Cast::str( $card['stock_class'] ?? null ) ),
				// A warning with a short label of its own says it on the card, as "Needs ⅛″ risers with your trucks".
				'fit'           => 'warn' === $fit && '' !== $short ? $short : self::fit( $fit, $against['fits'] ),
				'fitClass'      => 'cbuild-card__fit cbuild-card__fit--' . sanitize_html_class( $fit ),
				'notes'         => $notes,
				'recommended'   => Cast::bool( $option['recommended'] ?? null ),
				'recommendedAs' => $against['recommended'],
				'pickedFor'     => $pickedFor,
				'hasPickedFor'  => '' !== $pickedFor,
				// A star and the short score are seen; the sentence is said (D-393).
				'rated'         => $rated,
				'score'         => '' === $rated ? '' : Words::score( Cast::float( $rating['average'] ?? null ), Cast::int( $rating['count'] ?? null ) ),
				'hasRating'     => '' !== $rated,
				'classes'       => PartClasses::classes( $state->id, $slot, $id, $fit, $available, $checked ),
				// From 1.1.0: the board's image, fetched as the shopper points at a deck's card (D-308).
				'preload'       => BoardPicture::preload( $board ),
			) + ( BoardPicture::drawn( $board ) ?? array( 'drawn' => false ) + BoardPicture::image( $card['image'] ?? null ) );
		};
		$shelf   = isset( $answer['shelf'] ) ? Cast::map( $answer['shelf'] ) : null;
		$options = array();
		$folded  = array();
		if ( null === $shelf ) {
			foreach ( Cast::items( $answer['options'] ?? null ) as $option ) {
				$options[] = $card( Cast::map( $option ) );
			}
		} else {
			foreach ( Cast::items( $shelf['looks'] ?? null ) as $look ) {
				$look      = Cast::map( $look );
				$options[] = $card( Cast::map( $look['part'] ?? null ), $look );
			}
			foreach ( Cast::items( $shelf['sold_out'] ?? null ) as $look ) {
				$look     = Cast::map( $look );
				$folded[] = $card( Cast::map( $look['part'] ?? null ), $look );
			}
		}

		$required = Cast::bool( $step['required'] ?? null );
		$found    = StepWords::found( $shelf ?? array(), $slot, $options );
		$line     = Cast::map( $lines[ $slot ] ?? null );
		$before   = $state->kit->slots->before( $slot );
		$after    = $state->kit->slots->after( $slot );
		// Where the step has filters or Show more, the step the form is on, so that they keep the shopper on it and Next,
		// which names the next, leaves them behind (D-150).
		$tail = array();
		if ( null !== $shelf || ShelfView::filters( $answer, $slot )['shown'] || null !== ( $answer['more'] ?? null ) ) {
			$tail[] = array(
				'name'  => BuildLink::PARAM . '[_on]',
				'value' => $slot,
			);
		}
		foreach ( array(
			'_brand' => $link->brand,
			'_size'  => $link->size,
			// The width every step keeps (D-242), before the deck step's width buttons, so one pressed comes after it.
			'_width' => '' !== $link->shelf->width ? $link->shelf->width : ShelfView::shown( $shelf ?? array() ),
		) as $key => $value ) {
			if ( '' !== $value ) {
				$tail[] = array(
					'name'  => BuildLink::PARAM . '[' . $key . ']',
					'value' => $value,
				);
			}
		}
		if ( null !== $link->assembly ) {
			$tail[] = array(
				'name'  => BuildLink::PARAM . '[assembly]',
				'value' => $link->assembly ? '1' : '0',
			);
		}
		if ( null !== $link->preset ) {
			$tail[] = array(
				'name'  => BuildLink::PARAM . '[preset]',
				'value' => (string) $link->preset,
			);
		}
		// The picks as they are, for the server to say what the step's pick does to the ones after it.
		$tail = array_merge( $tail, FormFields::fields( BuildLink::PARAM . '[_was]', $link->picks, array(), $keys ) );
		if ( '' !== $link->replace ) {
			$tail[] = array(
				'name'  => BuildLink::PARAM . '[_replace]',
				'value' => $link->replace,
			);
		}
		$back = $place > 0 ? $steps[ $place - 1 ] : null;
		// The risers step says why it appeared: the wheels picked are over what the trucks clear (R3).
		$lead = '';
		foreach ( SlotKey::RISERS === $slot ? $state->steps : array() as $held ) {
			foreach ( $held->counted()->findings ?? array() as $finding ) {
				$lead = '' === $lead ? Words::riserLead( $finding ) : $lead;
			}
		}
		return array(
			'slot'      => $slot,
			'legend'    => Cast::str( $step['label'] ?? $slot ),
			'help'      => Cast::str( $step['help'] ?? null ),
			'hasHelp'   => '' !== Cast::str( $step['help'] ?? null ),
			// From 1.5.0 a plugin words the deck step's lead through `cbuild_kit_text`'s `step_lead` (options audit C3, D-597).
			'lead'      => '' !== $lead ? $lead : StateAnswer::text( __( 'Start with a width. Every later step offers only what fits the deck you choose.', 'creative-skateboard-builder' ), 'step_lead', $state->id, $slot ),
			// The deck step's lead until a width is chosen: then the width says it, and its line goes to the cards (#122).
			'hasLead'   => '' !== $lead || ( SlotKey::DECK === $slot && ! isset( $counted[ $slot ] ) && '' === ShelfView::shown( $shelf ?? array() ) ),
			'name'      => BuildLink::PARAM . '[' . $slot . ']',
			'before'    => FormFields::fields( BuildLink::PARAM, $link->picks, $link->none, $before ),
			'after'     => FormFields::fields( BuildLink::PARAM, $link->picks, $link->none, $after ),
			'tail'      => $tail,
			// From 1.1.0: the deck step's cards are compact, two columns of them on a desktop (F14, #99).
			'compact'   => SlotKey::DECK === $slot,
			'options'   => $options,
			'hidden'    => FormFields::hidden( $answer, $step ),
			'filters'   => null === $shelf ? ShelfView::filters( $answer, $slot ) : ShelfView::filters( array(), '' ),
			'more'      => null === $shelf ? ShelfView::more( $answer, count( $options ) ) : ShelfView::page( $shelf, count( $options ), $link ),
			'shelf'     => ShelfView::shelf( $shelf ?? array(), $slot, $folded, $state->id, $state->kit->settings->guide ),
			// The deck step asking its width lists nothing yet, and says nothing is missing; a search that lists nothing
			// says so itself, so the fit rule is not given as the reason (#83).
			'empty'     => array() === $options && ! ( null !== $shelf && SlotKey::DECK === $slot && '' === $link->shelf->width ) && true !== $found['shown'],
			'emptyText' => StepWords::nothing( $link, SlotKey::DECK === $slot ? ShelfView::shown( $shelf ?? array(), 'text' ) : '' ),
			'found'     => $found,
			'leave'     => array(
				'shown'   => ! $required,
				'id'      => 'cbuild-' . $state->id . '-' . $slot . '-none',
				'label'   => SlotKey::RISERS === $slot ? __( 'No risers', 'creative-skateboard-builder' ) : __( 'None', 'creative-skateboard-builder' ),
				// Checked only where it is offered: a hidden one would be the group's checked radio, and Safari tabs to that alone.
				'checked' => ! $required && ! isset( $counted[ $slot ] ),
				'delta'   => Words::delta( isset( $counted[ $slot ] ) ? 'less' : 'included', Cast::str( $line['amount'] ?? null ) ),
			),
			'back'      => array(
				'shown' => null !== $back,
				'url'   => null === $back ? '' : $url( $link->at( $back ) ),
				/* translators: %s: a step's name, such as Deck. */
				'text'  => null === $back ? '' : sprintf( __( 'Back: %s', 'creative-skateboard-builder' ), Cast::str( $about[ $back ]['label'] ?? $back ) ),
			),
			'next'      => array(
				'value'   => $next,
				/* translators: %s: the next step's name, such as Wheels. */
				'text'    => sprintf( __( 'Next: %s', 'creative-skateboard-builder' ), State::REVIEW === $next ? __( 'Review', 'creative-skateboard-builder' ) : Cast::str( $about[ $next ]['label'] ?? $next ) ),
				// Next goes on once the step has a pick, or where the step needs none: the rule the server stops a step
				// on, a required slot with nothing counted (#100). Until then the store dims it, and a press says this.
				'ready'   => ! $required || isset( $counted[ $slot ] ),
				'missing' => StepWords::missing( $slot, Cast::str( $step['label'] ?? $slot ) ),
			),
			'stepName'  => BuildLink::PARAM . '[step]',
		);
	}

	/**
	 * The width of the deck the build counts, as a person reads it, or an empty string. The picture holds each part
	 * the total counts, with its size.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 */
	public static function deckWidth( array $answer ): string {
		$sizes = array();
		foreach ( Cast::items( Cast::map( $answer['picture'] ?? null )['items'] ?? null ) as $item ) {
			$item                                        = Cast::map( $item );
			$sizes[ Cast::str( $item['slot'] ?? null ) ] = Cast::str( $item['size'] ?? null );
		}
		return $sizes[ SlotKey::DECK ] ?? '';
	}

	/**
	 * What a step's parts were checked against, as a fitting part's labels: the deck by its width, "Fits your 8.25″
	 * deck", and other slots by their labels inside a sentence, "Fits your trucks and risers". Each case is a sentence
	 * of its own, so a translation can give each its own determiner (Cowork's review of 0.9.0, #65). Where the parts
	 * were checked against nothing picked before them, no fit label and plain "Recommended" (Cowork's review,
	 * should-fix 5; spec: A step, P9).
	 *
	 * @param list<string>             $slots The slots' keys.
	 * @param string                   $width The deck's width, or empty.
	 * @param callable(string): string $label A slot's label.
	 * @return array{fits: string, recommended: string}
	 */
	public static function against( array $slots, string $width, callable $label ): array {
		if ( array( SlotKey::DECK ) === $slots && '' !== $width ) {
			return array(
				/* translators: %s: a deck's width, such as 8.25″. */
				'fits'        => sprintf( __( 'Fits your %s deck', 'creative-skateboard-builder' ), $width ),
				/* translators: %s: a deck's width, such as 8.25″. */
				'recommended' => sprintf( __( 'Recommended for your %s deck', 'creative-skateboard-builder' ), $width ),
			);
		}
		if ( array() === $slots ) {
			return array(
				'fits'        => '',
				'recommended' => __( 'Recommended', 'creative-skateboard-builder' ),
			);
		}
		$parts = Words::joined( array_map( static fn( string $slot ): string => Words::inSentence( $label( $slot ) ), $slots ) );
		return array(
			/* translators: %s: the parts picked before, such as "trucks and risers". */
			'fits'        => sprintf( __( 'Fits your %s', 'creative-skateboard-builder' ), $parts ),
			/* translators: %s: the parts picked before, such as "trucks and risers". */
			'recommended' => sprintf( __( 'Recommended for your %s', 'creative-skateboard-builder' ), $parts ),
		);
	}

	/**
	 * A card's fit label (spec: A step). A part that fits says what it was checked against, and nothing where it was
	 * checked against nothing; one that warns or is blocked says so shortly, and its notes say why.
	 *
	 * @param string $fit     The option's fit: `fits`, `warn` or `block`.
	 * @param string $against A fitting part's label ("Fits your 8.25″ deck"), or empty.
	 */
	public static function fit( string $fit, string $against ): string {
		if ( 'warn' === $fit ) {
			return __( 'Fits, with a note', 'creative-skateboard-builder' );
		}
		if ( 'block' === $fit ) {
			return __( 'Does not fit', 'creative-skateboard-builder' );
		}
		return $against;
	}
}
