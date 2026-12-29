<?php
/**
 * A part's card on a step's shelf (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\Shown;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Words\CardWords;
use CreativeBranding\SkateboardBuilder\Words\Listed;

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
	 * @param CardFit                                    $fit     What a card says of its stock and fit, on this step.
	 * @param array<int, string>                         $builds  The ready builds' names, by their places among the kit's.
	 * @param array<string, list<array<string, string>>> $swaps   Each slot's smart swaps' controls (#135).
	 * @param bool                                       $picking Whether the cards say which ready builds pick them.
	 * @param bool                                       $rates   Whether the cards show their ratings.
	 */
	private function __construct(
		private State $state,
		private array $counted,
		private CardFit $fit,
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
		// The ready builds' names, by their places among the kit's, for a card a ready build picks (#137, D-392).
		$builds = array();
		foreach ( Cast::items( $answer['presets'] ?? null ) as $preset ) {
			$preset                                       = Cast::map( $preset );
			$builds[ Cast::int( $preset['at'] ?? null ) ] = Cast::str( $preset['name'] ?? null );
		}
		// The kit's switches for the cards' picks and ratings, and a plugin's answer, asked once a step (D-409). A rating
		// comes only while WooCommerce's star ratings are on, which the card asks itself (D-392).
		return new self( $state, $counted, CardFit::for( $state, $answer, $about ), $builds, $swaps, Shown::picks( $state->id, $state->kit->settings ), Shown::ratings( $state->id, $state->kit->settings ) );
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
		) + $this->fit->of( $option, $card, $checked, $size ) + $this->said( $option, $card ) + array(
			'classes' => self::classes( $this->state->id, $slot, $id, $fit, $available, $checked ),
			// From 1.1.0: the board's image, fetched as the shopper points at a deck's card (D-308).
			'preload' => DeckThumbnail::preload( $board ),
		) + ( DeckThumbnail::drawn( $board ) ?? array( 'drawn' => false ) + AnswerImage::image( $card['image'] ?? null ) );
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
		$seen    = Listed::of( Cast::strings( $look['look'] ?? null ) );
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
		return array() === $others && array() !== $look ? CardWords::only( $size ) : CardWords::also( $others );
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
		$field  = LinkKeys::field( $this->state->step );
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
		$pickedFor = CardWords::pickedFor( $picks );
		$rating    = $this->rates && isset( $card['rating'] ) ? Cast::map( $card['rating'] ) : array();
		$rated     = Cast::str( $rating['text'] ?? null );
		return array(
			'pickedFor'    => $pickedFor,
			'hasPickedFor' => '' !== $pickedFor,
			// Said where the deck takes the shopper's graphic, which `GraphicView::marked()` fills (D-2267).
			'graphic'      => '',
			// A star and the short score are seen; the sentence is said (D-393).
			'rated'        => $rated,
			'score'        => '' === $rated ? '' : CardWords::score( Cast::float( $rating['average'] ?? null ), Cast::int( $rating['count'] ?? null ) ),
			'hasRating'    => '' !== $rated,
		);
	}

	/**
	 * A card's classes, as another plugin would have them.
	 *
	 * @param int    $kit       The kit product's ID.
	 * @param string $slot      The slot's key.
	 * @param int    $part      The part's ID.
	 * @param string $fit       The option's fit.
	 * @param bool   $available Whether the shop can supply it.
	 * @param bool   $checked   Whether the build counts it.
	 */
	private static function classes( int $kit, string $slot, int $part, string $fit, bool $available, bool $checked ): string {
		$classes = array( ThemeClasses::CLASS_CARD, ThemeClasses::CLASS_CARD . '--' . sanitize_html_class( $fit ) );
		if ( ! $available ) {
			$classes[] = ThemeClasses::CLASS_CARD . '--sold-out';
		}
		if ( $checked ) {
			$classes[] = ThemeClasses::CLASS_CARD . '--chosen';
		}
		return PartClasses::flagged( $classes, $kit, $slot, $part );
	}
}
