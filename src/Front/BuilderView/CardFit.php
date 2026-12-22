<?php
/**
 * What a part's card says of its stock and its fit (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\NameWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a part's card says of its fit.
 *
 * Its stock line, its fit label against the parts picked before, its notes, and whether the step recommends it.
 *
 * @since 1.7.0
 */
final readonly class CardFit {

	/**
	 * What the cards of a step say of their fit.
	 *
	 * @param string                                   $step    The step's slot.
	 * @param array{fits: string, recommended: string} $against What the step's parts were checked against, as labels.
	 * @param array{0: string, 1: string}|null         $asked   The width asked on the deck step, as its argument and its button say it, or null where none is.
	 */
	private function __construct(
		private string $step,
		private array $against,
		private ?array $asked,
	) {
	}

	/**
	 * The fit words of the cards of the step the state is on.
	 *
	 * @param State                               $state  The build's state, on a step.
	 * @param array<string, mixed>                $answer The state's answer.
	 * @param array<string, array<string, mixed>> $about  Each step of the answer by its slot.
	 */
	public static function for( State $state, array $answer, array $about ): self {
		$slot  = $state->step;
		$width = SlotKey::DECK === $slot ? '' : self::deckWidth( $answer );
		// What the step's parts were checked against, as a fitting part's two labels.
		$against = self::against( Cast::strings( Cast::map( $about[ $slot ] ?? null )['against'] ?? null ), $width, static fn( string $key ): string => Cast::str( Cast::map( $about[ $key ] ?? null )['label'] ?? $key ) );
		// The width asked, for a picked deck its look is not made in, whose card says so (#81).
		$shelf = Cast::map( $answer['shelf'] ?? null );
		$value = WidthQuestion::shown( $shelf );
		$asked = '' === $value ? null : array( $value, WidthQuestion::shown( $shelf, 'text' ) );
		return new self( $slot, $against, $asked );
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
	public function of( array $option, array $card, bool $checked, string $size ): array {
		$fit   = Cast::str( $option['fit'] ?? null );
		$notes = array();
		$short = '';
		foreach ( Cast::items( $option['messages'] ?? null ) as $message ) {
			$message = Cast::map( $message );
			$short   = '' === $short ? Cast::str( $message['short'] ?? null ) : $short;
			// A spec the owner left out and the rule assumed is the owner's to fix, and the catalogue check says so. A card
			// that fits keeps quiet about it; one that warns or is blocked says it, since it may be the reason.
			if ( Severity::Fits->value === $fit && Severity::Fits->value === Cast::str( $message['severity'] ?? null ) ) {
				continue;
			}
			$notes[] = array( 'text' => Cast::str( $message['text'] ?? null ) );
		}
		if ( $checked && null !== $this->asked && SlotKey::DECK === $this->step && Cast::str( Cast::map( $option['size'] ?? null )['value'] ?? null ) !== $this->asked[0] ) {
			/* translators: 1: the picked deck's width, such as 8.25″. 2: the width asked, such as 8.5″. */
			$notes[] = array( 'text' => sprintf( __( 'Picked in %1$s. Not made in %2$s.', 'creative-skateboard-builder' ), $size, $this->asked[1] ) );
		}
		return array(
			'stock'         => Cast::str( $card['stock'] ?? null ),
			'stockClass'    => 'cbuild-card__stock cbuild-card__stock--' . sanitize_html_class( Cast::str( $card['stock_class'] ?? null ) ),
			// A warning with a short label of its own says it on the card, as "Needs ⅛″ risers with your trucks".
			'fit'           => Severity::Warn->value === $fit && '' !== $short ? $short : self::fit( $fit, $this->against['fits'] ),
			'fitClass'      => 'cbuild-card__fit cbuild-card__fit--' . sanitize_html_class( $fit ),
			'notes'         => $notes,
			'recommended'   => Cast::bool( $option['recommended'] ?? null ),
			'recommendedAs' => $this->against['recommended'],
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
		$parts = ListWords::joined( array_map( static fn( string $slot ): string => NameWords::inSentence( $label( $slot ) ), $slots ) );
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
		if ( Severity::Warn->value === $fit ) {
			return __( 'Fits, with a note', 'creative-skateboard-builder' );
		}
		if ( Severity::Block->value === $fit ) {
			return __( 'Does not fit', 'creative-skateboard-builder' );
		}
		return $against;
	}
}
