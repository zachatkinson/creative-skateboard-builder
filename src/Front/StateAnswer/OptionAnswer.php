<?php
/**
 * An option, as the answer lists it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\Pricer;
use CreativeBranding\SkateboardBuilder\Front\Words\CardWords;
use CreativeBranding\SkateboardBuilder\Front\Words\PriceWords;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StateStep;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries an option as the answer lists it: its fit, what it does to the total, its card, its board and the ready
 * builds that pick it (S3-8).
 *
 * @since 1.7.0
 */
final class OptionAnswer {
	/**
	 * The ready builds a shopper is offered that pick each part, by slot and part, as places in the kit's order (#137,
	 * D-392).
	 *
	 * @var array<string, array<int, list<int>>>
	 */
	private array $chosen = array();

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param State                                                                                                                                                                                                                                                                                                                                          $state   The build's state.
	 * @param Amounts                                                                                                                                                                                                                                                                                                                                        $amounts Writes an amount as the shop does.
	 * @param array<int, array{name: string, url: string, price: string, stock: string, stock_class: string, image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, rating?: array{average: float, count: int}|null}> $cards The cards.
	 * @param array<int, array{width: int, height: int, layers: list<array<string, mixed>>}>                                                                                                                                                                                                                                                                 $boards Each deck drawn alone, by ID.
	 */
	public function __construct( private State $state, private Amounts $amounts, private array $cards, private array $boards ) {
		foreach ( $state->shownPresets() as $at ) {
			foreach ( $state->kit->presets[ $at ]->picks ?? array() as $slot => $part ) {
				$this->chosen[ $slot ][ $part ][] = $at;
			}
		}
	}

	/**
	 * An option as the answer lists it.
	 *
	 * @since 1.7.0
	 *
	 * @param Option         $option The option.
	 * @param string         $slot   Its slot.
	 * @param StateStep|null $step   Its step, or null for a change's closest part.
	 * @return array<string, mixed>
	 */
	public function of( Option $option, string $slot, ?StateStep $step ): array {
		return array(
			'id'          => $option->part->id,
			'brand'       => $option->part->brand,
			'size'        => SizeWords::size( $slot, $option->part ),
			'delta'       => $this->delta( $option, $step ),
			'fit'         => $option->severity->value,
			'in_stock'    => $option->part->inStock,
			'available'   => $option->available(),
			'quantity'    => $option->quantity,
			'picked'      => $option->part->id === $step?->picked?->part->id,
			'recommended' => $option->part->id === $step?->recommended?->part->id,
			'messages'    => FindingMessages::of( $option->findings ),
			// A card as it is listed: the large photo is the picture's alone (#82), and would add to every card.
			'card'        => isset( $this->cards[ $option->part->id ] ) ? self::listed( $this->cards[ $option->part->id ] ) : null,
			// From 1.1.0, on the deck step: the board the deck would draw alone, so its image can be fetched as the
			// shopper points at the card (D-308), and its card draws the deck small (F14, #99), sold out or not. Null
			// elsewhere, and for a deck with no layer image.
			'board'       => $this->boards[ $option->part->id ] ?? null,
			// From 1.3.0: the places among the kit's of the ready builds shown that pick it, as `presets[].at` (#137).
			'presets'     => $this->chosen[ $slot ][ $option->part->id ] ?? array(),
		);
	}

	/**
	 * What picking an option does to the total, against the part its step counts.
	 *
	 * @param Option         $option The option.
	 * @param StateStep|null $step   Its step.
	 * @return array{kind: string, amount: int, text: string, change: string}
	 */
	private function delta( Option $option, ?StateStep $step ): array {
		$change = Pricer::change( $option, $step?->counted(), $this->state->discount );
		$amount = $change ?? 0;
		$kind   = 'none';
		if ( null !== $change ) {
			$kind = $amount < 0 ? 'less' : ( 0 === $amount ? 'free' : 'more' );
			if ( $option->part->id === $step?->counted()?->part->id ) {
				$kind = 'included';
			}
		}
		$text = $this->amounts->text( abs( $amount ) );
		return array(
			'kind'   => $kind,
			'amount' => $amount,
			'text'   => PriceWords::delta( $kind, $text ),
			// Under the card's full price, once the step has a pick (D-249).
			'change' => null === $step?->counted() ? '' : PriceWords::change( $kind, $text ),
		);
	}

	/**
	 * A card as an option lists it: without the large photo, which is the picture's alone (#82), and with its rating,
	 * from 1.3.0, in words beside its numbers, or null (#137, D-392).
	 *
	 * @param array{name: string, url: string, price: string, stock: string, stock_class: string, image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, rating?: array{average: float, count: int}|null} $card The part's card.
	 * @return array<string, mixed>
	 */
	private static function listed( array $card ): array {
		$rating = $card['rating'] ?? null;
		unset( $card['large'] );
		$card['rating'] = null === $rating ? null : $rating + array( 'text' => CardWords::rating( $rating['average'], $rating['count'] ) );
		return $card;
	}
}
