<?php
/**
 * A part's card on a step's shelf (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Shown;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's card on a step's shelf.
 *
 * The card says the part's name and look, its price and stock, its fit, its sizes and swaps, and what the ready builds
 * and the shop's ratings say of it.
 *
 * @since 1.7.0
 */
final readonly class PartCard {

	/**
	 * A card maker for a step.
	 *
	 * @param State                                      $state   The build's state, on the step.
	 * @param array<string, int>                         $counted The picks as the total counts them.
	 * @param array{fits: string, recommended: string}   $against What the step's parts were checked against, as labels.
	 * @param array{0: string, 1: string}                $asked   The width asked on the deck step, as its argument and its button say it, or empty.
	 * @param array<int, string>                         $builds  The ready builds' names, by their places among the kit's.
	 * @param array<string, list<array<string, string>>> $swaps   Each slot's smart swaps' controls (#135).
	 * @param bool                                       $picking Whether the cards say which ready builds pick them.
	 * @param bool                                       $rates   Whether the cards show their ratings.
	 */
	private function __construct(
		private State $state,
		private array $counted,
		private array $against,
		private array $asked,
		private array $builds,
		private array $swaps,
		private bool $picking,
		private bool $rates,
	) {
	}

	/**
	 * The cards of the step the state is on.
	 *
	 * @param State                                      $state   The build's state, on a step.
	 * @param array<string, mixed>                       $answer  The state's answer.
	 * @param array<string, int>                         $counted The picks as the total counts them.
	 * @param array<string, array<string, mixed>>        $about   Each step of the answer by its slot.
	 * @param array<string, list<array<string, string>>> $swaps Each slot's smart swaps' controls (#135).
	 */
	public static function for( State $state, array $answer, array $counted, array $about, array $swaps ): self {
		$slot  = $state->step;
		$width = SlotKey::DECK === $slot ? '' : self::deckWidth( $answer );
		// What the step's parts were checked against, as a fitting part's two labels.
		$against = self::against( Cast::strings( Cast::map( $about[ $slot ] ?? null )['against'] ?? null ), $width, static fn( string $key ): string => Cast::str( Cast::map( $about[ $key ] ?? null )['label'] ?? $key ) );
		// The width asked, for a picked deck its look is not made in, whose card says so (#81).
		$shelf = Cast::map( $answer['shelf'] ?? null );
		$asked = array( ShelfView::shown( $shelf ), ShelfView::shown( $shelf, 'text' ) );
		// The ready builds' names, by their places among the kit's, for a card a ready build picks (#137, D-392).
		$builds = array();
		foreach ( Cast::items( $answer['presets'] ?? null ) as $preset ) {
			$preset                                       = Cast::map( $preset );
			$builds[ Cast::int( $preset['at'] ?? null ) ] = Cast::str( $preset['name'] ?? null );
		}
		// The kit's switches for the cards' picks and ratings, and a plugin's answer, asked once a step (D-409). A rating
		// comes only while WooCommerce's star ratings are on, which the card asks itself (D-392).
		return new self( $state, $counted, $against, $asked, $builds, $swaps, Shown::picks( $state->id, $state->kit->settings ), Shown::ratings( $state->id, $state->kit->settings ) );
	}

	/**
	 * A part's card.
	 *
	 * @param array<string, mixed> $option The part, as the answer offers it.
	 * @param array<string, mixed> $look   The look it is shown as, on a shelf of looks, or empty.
	 * @return array<string, mixed>
	 */
	public function of( array $option, array $look = array() ): array {
		$slot                            = $this->state->step;
		$id                              = Cast::int( $option['id'] ?? null );
		$card                            = Cast::map( $option['card'] ?? null );
		$checked                         = ( $this->counted[ $slot ] ?? null ) === $id;
		$available                       = Cast::bool( $option['available'] ?? null );
		$fit                             = Cast::str( $option['fit'] ?? null );
		$input                           = 'cbuild-' . $this->state->id . '-' . $id;
		[ $name, $seen, $title, $brand ] = self::named( $card, $look );
		$size                            = Cast::str( Cast::map( $option['size'] ?? null )['text'] ?? null );
		$change                          = Cast::str( Cast::map( $option['delta'] ?? null )['change'] ?? null );
		// The pick's smart swaps, on its card alone, so a plain card is as tall as before (#135, D-397).
		$offers = $checked ? ( $this->swaps[ $slot ] ?? array() ) : array();
		$also   = $this->also( $look, $size );
		$board  = Cast::map( $option['board'] ?? null );
		return self::ids( $id, $input, $brand ) + array(
			'brand'    => $brand,
			'hasBrand' => '' !== $brand,
			'name'     => $name,
			'look'     => $seen,
			'hasLook'  => '' !== $seen,
			'price'    => Cast::str( $card['price'] ?? null ),
			/* translators: %s: a part's name. */
			'choose'   => sprintf( __( 'Choose %s', 'creative-skateboard-builder' ), $title ),
			'checked'  => $checked,
		) + self::sizes( $look, $checked, $input, $title ) + array(
			'swaps'    => $offers,
			'hasSwaps' => array() !== $offers,
			// A part the shop cannot supply cannot be picked. One a link or a preset brought stays in the form, so that
			// the build still names it until the shopper swaps it.
			'disabled' => ! $available && ! $checked,
			'soldOut'  => ! $available,
			'url'      => Cast::str( $card['url'] ?? null ),
			/* translators: %s: a part's name. */
			'page'     => sprintf( __( 'See the page for %s', 'creative-skateboard-builder' ), $title ),
			// Under the full price, once the step has a pick (D-249).
			'delta'    => $change,
			'hasDelta' => '' !== $change,
			'also'     => $also,
			'hasAlso'  => '' !== $also,
		) + $this->fitting( $option, $card, $checked, $size ) + $this->said( $option, $card ) + array(
			'classes' => PartClasses::classes( $this->state->id, $slot, $id, $fit, $available, $checked ),
			// From 1.1.0: the board's image, fetched as the shopper points at a deck's card (D-308).
			'preload' => BoardPicture::preload( $board ),
		) + ( BoardPicture::drawn( $board ) ?? array( 'drawn' => false ) + CardImage::image( $card['image'] ?? null ) );
	}

	/**
	 * The card's IDs: the radio is named by its part alone; what else the card says describes it, so that a screen
	 * reader says the price, stock, fit and notes after the name (spec: Accessibility).
	 *
	 * @param int    $id    The part.
	 * @param string $input The radio's ID.
	 * @param string $brand The part's brand, or empty.
	 * @return array<string, mixed>
	 */
	private static function ids( int $id, string $input, string $brand ): array {
		return array(
			'id'          => $id,
			'input'       => $input,
			'about'       => $input . '-about',
			'notesId'     => $input . '-notes',
			// The brand, shown above the name, is said first of what describes it (D-273).
			'brandId'     => $input . '-brand',
			'describedby' => ( '' === $brand ? '' : $input . '-brand ' ) . $input . '-about ' . $input . '-notes',
			'value'       => (string) $id,
		);
	}

	/**
	 * A look's card names its product, not a size of it, and the look by what tells it from the product's others
	 * (D-273); a part listed alone keeps its own name.
	 *
	 * @param array<string, mixed> $card The part's card, as the answer has it.
	 * @param array<string, mixed> $look The look, or empty.
	 * @return array{0: string, 1: string, 2: string, 3: string} The name, the look, the two together, and the brand.
	 */
	private static function named( array $card, array $look ): array {
		$product = Cast::str( $look['name'] ?? null );
		$name    = '' !== $product ? $product : Cast::str( $card['name'] ?? null );
		$seen    = implode( _x( ', ', 'between values in a list', 'creative-skateboard-builder' ), Cast::strings( $look['look'] ?? null ) );
		/* translators: 1: a product's name, such as Katie. 2: what tells one look of it from another, such as Mint. */
		$title = '' === $seen ? $name : sprintf( __( '%1$s, %2$s', 'creative-skateboard-builder' ), $name, $seen );
		return array( $name, $seen, $title, Cast::str( $look['brand'] ?? null ) );
	}

	/**
	 * A deck's card says the look's other widths, or that it is made in this one alone (F14, #99).
	 *
	 * @param array<string, mixed> $look The look, or empty.
	 * @param string               $size The part's size, as a person reads it.
	 */
	private function also( array $look, string $size ): string {
		if ( SlotKey::DECK !== $this->state->step ) {
			return '';
		}
		$others = array();
		foreach ( Cast::items( $look['sizes'] ?? null ) as $other ) {
			$text = Cast::str( Cast::map( $other )['text'] ?? null );
			if ( '' !== $text && $text !== $size ) {
				$others[] = $text;
			}
		}
		return array() === $others && array() !== $look ? Words::only( $size ) : Words::also( $others );
	}

	/**
	 * The picked card's sizes, where the shopper chooses one: radios of the step's own field, after the card. The
	 * card's own radio then stands aside, so that one radio of the step is checked (D-279).
	 *
	 * @param array<string, mixed> $look    The look, or empty.
	 * @param bool                 $checked Whether the card is the step's pick.
	 * @param string               $input   The card's radio's ID.
	 * @param string               $title   The part's name with its look.
	 * @return array<string, mixed>
	 */
	private function sizes( array $look, bool $checked, string $input, string $title ): array {
		$field  = BuildLink::PARAM . '[' . $this->state->step . ']';
		$inputs = array();
		foreach ( Cast::items( $look['sized'] ?? null ) as $sized ) {
			$sized    = Cast::map( $sized );
			$part     = Cast::int( $sized['part'] ?? null );
			$inStock  = Cast::bool( $sized['in_stock'] ?? null );
			$picked   = Cast::bool( $sized['picked'] ?? null );
			$text     = Cast::str( $sized['text'] ?? null );
			$inputs[] = array(
				'id'       => $input . '-size-' . $part,
				'name'     => $field,
				'value'    => (string) $part,
				'text'     => $text,
				'checked'  => $picked,
				'disabled' => ! $inStock && ! $picked,
				/* translators: %s: a size, such as 54 mm. */
				'label'    => $inStock ? $text : sprintf( __( '%s, sold out', 'creative-skateboard-builder' ), $text ),
			);
		}
		$grouped = $checked && array() !== $inputs;
		return array(
			'field'     => $grouped ? '' : $field,
			'hasSizes'  => $grouped,
			'sizeGroup' => array(
				/* translators: %s: a look's name, such as Retna Cruiser, Mint. */
				'legend' => sprintf( __( 'Size for %s', 'creative-skateboard-builder' ), $title ),
				'inputs' => $grouped ? $inputs : array(),
			),
		);
	}

	/**
	 * The card's stock and fit: its label, its notes, and whether the step recommends it.
	 *
	 * @param array<string, mixed> $option  The part, as the answer offers it.
	 * @param array<string, mixed> $card    The part's card, as the answer has it.
	 * @param bool                 $checked Whether the card is the step's pick.
	 * @param string               $size    The part's size, as a person reads it.
	 * @return array<string, mixed>
	 */
	private function fitting( array $option, array $card, bool $checked, string $size ): array {
		$fit   = Cast::str( $option['fit'] ?? null );
		$notes = array();
		$short = '';
		foreach ( Cast::items( $option['messages'] ?? null ) as $message ) {
			$message = Cast::map( $message );
			$short   = '' === $short ? Cast::str( $message['short'] ?? null ) : $short;
			// A spec the owner left out and the rule assumed is the owner's to fix, and the catalogue check says so. A card
			// that fits keeps quiet about it; one that warns or is blocked says it, since it may be the reason.
			if ( 'fits' === $fit && 'fits' === Cast::str( $message['severity'] ?? null ) ) {
				continue;
			}
			$notes[] = array( 'text' => Cast::str( $message['text'] ?? null ) );
		}
		if ( $checked && '' !== $this->asked[0] && SlotKey::DECK === $this->state->step && Cast::str( Cast::map( $option['size'] ?? null )['value'] ?? null ) !== $this->asked[0] ) {
			/* translators: 1: the picked deck's width, such as 8.25″. 2: the width asked, such as 8.5″. */
			$notes[] = array( 'text' => sprintf( __( 'Picked in %1$s. Not made in %2$s.', 'creative-skateboard-builder' ), $size, $this->asked[1] ) );
		}
		return array(
			'stock'         => Cast::str( $card['stock'] ?? null ),
			'stockClass'    => 'cbuild-card__stock cbuild-card__stock--' . sanitize_html_class( Cast::str( $card['stock_class'] ?? null ) ),
			// A warning with a short label of its own says it on the card, as "Needs ⅛″ risers with your trucks".
			'fit'           => 'warn' === $fit && '' !== $short ? $short : self::fit( $fit, $this->against['fits'] ),
			'fitClass'      => 'cbuild-card__fit cbuild-card__fit--' . sanitize_html_class( $fit ),
			'notes'         => $notes,
			'recommended'   => Cast::bool( $option['recommended'] ?? null ),
			'recommendedAs' => $this->against['recommended'],
		);
	}

	/**
	 * Which ready builds pick the part, and its rating, each said on the card where it has one and the kit shows it
	 * (#137, D-392, D-409).
	 *
	 * @param array<string, mixed> $option The part, as the answer offers it.
	 * @param array<string, mixed> $card   The part's card, as the answer has it.
	 * @return array<string, mixed>
	 */
	private function said( array $option, array $card ): array {
		$picks = array();
		foreach ( $this->picking ? Cast::items( $option['presets'] ?? null ) : array() as $at ) {
			$named = $this->builds[ Cast::int( $at ) ] ?? '';
			if ( '' !== $named ) {
				$picks[] = $named;
			}
		}
		$pickedFor = Words::pickedFor( $picks );
		$rating    = $this->rates && isset( $card['rating'] ) ? Cast::map( $card['rating'] ) : array();
		$rated     = Cast::str( $rating['text'] ?? null );
		return array(
			'pickedFor'    => $pickedFor,
			'hasPickedFor' => '' !== $pickedFor,
			// A star and the short score are seen; the sentence is said (D-393).
			'rated'        => $rated,
			'score'        => '' === $rated ? '' : Words::score( Cast::float( $rating['average'] ?? null ), Cast::int( $rating['count'] ?? null ) ),
			'hasRating'    => '' !== $rated,
		);
	}

	/**
	 * The width of the deck the build counts, as a person reads it, or an empty string. The picture holds each part
	 * the total counts, with its size.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 */
	private static function deckWidth( array $answer ): string {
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
	private static function against( array $slots, string $width, callable $label ): array {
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
	private static function fit( string $fit, string $against ): string {
		if ( 'warn' === $fit ) {
			return __( 'Fits, with a note', 'creative-skateboard-builder' );
		}
		if ( 'block' === $fit ) {
			return __( 'Does not fit', 'creative-skateboard-builder' );
		}
		return $against;
	}
}
