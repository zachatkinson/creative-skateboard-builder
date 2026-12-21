<?php
/**
 * Deck-alone mode on the deck step: the step alone, and the choice once a graphic is placed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\PartCost;
use CreativeBranding\SkateboardBuilder\Front\AloneMode;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #374 (D-3812 to D-3815): the deck's page opens the kit's deck step in deck-alone mode. While the step shows a deck
 * that takes the shopper's graphic, in a kit that offers one, the rail stops at the deck and neither Next goes on; in
 * the cards (Choose a different deck) the step's submit brings the picked deck's artwork back. Once a graphic is placed
 * on the deck, `alone` is the panel under the editor: the deck's proof (the review's, `ProofView`), its name and price,
 * Add this deck to cart, a plain form to the deck's page with exactly the fields the server reads, and Build a complete
 * with it, a link to the next step out of the mode, with the parts' "from" price. The server judges the add.
 *
 * Every key is set on every render: the server merges a view into the last within a request (#375).
 *
 * @since 1.13.0
 */
final class AloneView {

	/**
	 * The view with deck-alone mode drawn: where the mode is off or the step is not its, `alone` empty and nothing else
	 * changed but the step's form, which keeps the mode.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $view   The builder's view, with its editor and proof.
	 * @param State                $state  The build's state, at the step shown.
	 * @param array<string, mixed> $answer The state's answer.
	 * @param BuildLink            $link   The address shown.
	 * @param string               $base   The builder page's address.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, State $state, array $answer, BuildLink $link, string $base ): array {
		$alone = LinkAdded::alone( $link );
		if ( $alone && State::REVIEW !== $state->step ) {
			$step = Cast::map( $view['step'] ?? null );
			// Every link the page makes keeps the mode: the step's form too (D-3812).
			$step['tail'] = array_merge(
				Cast::items( $step['tail'] ?? null ),
				array(
					array(
						'name'  => LinkKeys::field( AloneMode::KEY ),
						'value' => '1',
					),
				)
			);
			$view['step'] = $step;
		}
		$on = $alone && SlotKey::DECK === $state->step && true === ( Cast::map( $view['graphic'] ?? null )['shown'] ?? null );
		if ( ! $on ) {
			$view['alone'] = self::none( false );
			return $view;
		}
		$view          = self::stepAlone( $view );
		$artwork       = true === ( Cast::map( $view['step'] ?? null )['artwork'] ?? null );
		$shown         = $artwork && true === ( Cast::map( $view['proof'] ?? null )['shown'] ?? null );
		$view['alone'] = $shown ? self::choice( $state, $answer, $link, $base ) : self::none( true, $artwork && self::open( $view ) );
		return $view;
	}

	/**
	 * Whether the upload takes the page's autofocus (#373, D-3890): the editor's upload offered and no graphic on the
	 * deck yet, so the deck page's Add artwork to this board lands on it, in view and focused.
	 *
	 * @param array<string, mixed> $view The builder's view, with its editor.
	 */
	private static function open( array $view ): bool {
		$graphic = Cast::map( $view['graphic'] ?? null );
		return true !== ( $graphic['closed'] ?? null ) && true !== ( Cast::map( $graphic['art'] ?? null )['shown'] ?? null );
	}

	/**
	 * The deck step alone: the rail at the deck, and no Next to the next step. In the cards the Next that shows, the
	 * bar's (the step's own gives way to it at every width), sends the cards' ask empty, so it brings the picked deck's
	 * artwork back (D-3813).
	 *
	 * @param array<string, mixed> $view The builder's view.
	 * @return array<string, mixed>
	 */
	private static function stepAlone( array $view ): array {
		$view['progress'] = array_values( array_filter( Cast::items( $view['progress'] ?? null ), static fn( mixed $place ): bool => SlotKey::DECK === ( Cast::map( $place )['key'] ?? null ) ) );
		$step             = Cast::map( $view['step'] ?? null );
		$bar              = Cast::map( $view['bar'] ?? null );
		$back             = Cast::map( $bar['back'] ?? null );
		$back['ahead']    = array(
			'url'   => '',
			'label' => '',
		);
		$bar['back']      = $back;
		$cards            = true !== ( $step['artwork'] ?? null );
		$next             = array(
			'value' => '',
			'text'  => ArtRequiredWords::button(),
			'ahead' => array(
				'text'  => '',
				'value' => '',
			),
		);
		// PHP keeps a name's last value, and the Next comes after the form's own ask: the step shows the deck's artwork,
		// every pick and the mode kept. A pick with the script sends the same name, so it does too.
		$step['stepName'] = LinkKeys::field( ArtworkState::KEY );
		$step['next']     = $next + Cast::map( $step['next'] ?? null );
		$bar['next']      = array(
			'onStep'   => $cards,
			'onReview' => false,
			'name'     => $step['stepName'],
		) + $next + Cast::map( $bar['next'] ?? null );
		$view['step']     = $step;
		$view['bar']      = $bar;
		return $view;
	}

	/**
	 * The choice, once a graphic is placed on the picked deck.
	 *
	 * @param State                $state  The build's state, at the deck step.
	 * @param array<string, mixed> $answer The state's answer.
	 * @param BuildLink            $link   The address shown.
	 * @param string               $base   The builder page's address.
	 * @return array<string, mixed>
	 */
	private static function choice( State $state, array $answer, BuildLink $link, string $base ): array {
		$deck    = $state->counted()[ SlotKey::DECK ] ?? null;
		$product = null === $deck ? null : wc_get_product( $deck->id );
		if ( ! $product instanceof WC_Product ) {
			return self::none( true );
		}
		$line   = array();
		$amount = static fn( int $minor ): string => PlainText::of( wc_price( (float) MinorUnits::to( $minor, Cast::int( Cast::map( $answer['currency'] ?? null )['decimals'] ?? null ) ) ) );
		foreach ( Cast::items( Cast::map( $answer['total'] ?? null )['lines'] ?? null ) as $each ) {
			$each = Cast::map( $each );
			$line = SlotKey::DECK === ( $each['slot'] ?? null ) ? $each : $line;
		}
		$parent = $product->get_parent_id();
		$from   = self::from( $state );
		return array(
			'on'       => true,
			'shown'    => true,
			'upload'   => false,
			'action'   => (string) get_permalink( $parent > 0 ? $parent : $product->get_id() ),
			'fields'   => self::fields( $product, $state->id ),
			'name'     => Cast::str( $line['name'] ?? null ),
			'price'    => Cast::str( Cast::map( $line['total'] ?? null )['text'] ?? null ),
			'add'      => __( 'Add this deck to cart', 'creative-skateboard-builder' ),
			'complete' => array(
				'url'  => self::complete( $state, $link, $deck->id )->address( $base, $state->kit->slots ),
				'text' => __( 'Build a complete with it', 'creative-skateboard-builder' ),
				/* translators: %s: the least the other parts of a complete that fit the deck cost together, such as $86.00. */
				'from' => null === $from ? '' : sprintf( __( 'Parts from %s', 'creative-skateboard-builder' ), $amount( $from ) ),
			),
		);
	}

	/**
	 * The add's fields, as `WC_Form_Handler` and the server's deck-alone add read them (D-3814): the deck, or its parent
	 * and the variation, one of it, and the kit whose graphic it carries. The confirmations are the panel's own fields.
	 *
	 * @param WC_Product $product The deck.
	 * @param int        $kit     The kit's ID.
	 * @return list<array{name: string, value: string}>
	 */
	private static function fields( WC_Product $product, int $kit ): array {
		$parent = $product->get_parent_id();
		$fields = array(
			array(
				'name'  => 'add-to-cart',
				'value' => (string) ( $parent > 0 ? $parent : $product->get_id() ),
			),
		);
		if ( $parent > 0 ) {
			$fields[] = array(
				'name'  => 'variation_id',
				'value' => (string) $product->get_id(),
			);
		}
		$fields[] = array(
			'name'  => 'quantity',
			'value' => '1',
		);
		$fields[] = array(
			'name'  => LinkKeys::field( 'alone' ),
			'value' => (string) $kit,
		);
		return $fields;
	}

	/**
	 * Build a complete with it: the deck picked, the step after it, out of the mode; the assembly and who the board is
	 * for kept. The art is kept by kit on the server, so the complete's deck step has it.
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address shown.
	 * @param int       $deck  The deck's ID.
	 */
	private static function complete( State $state, BuildLink $link, int $deck ): BuildLink {
		$next = $state->kit->slots->after( SlotKey::DECK )[0] ?? State::REVIEW;
		return new BuildLink( array( SlotKey::DECK => $deck ), null, $next, $link->assembly, boardFor: LinkAdded::boardFor( $link ) );
	}

	/**
	 * The least the other parts of a complete cost together: each slot the kit requires but the deck, at its cheapest
	 * part in stock that fits the deck, as the build would charge it (D-3815). Null where one has none.
	 *
	 * @param State $state The build's state, with the deck picked.
	 */
	private static function from( State $state ): ?int {
		$total = 0;
		foreach ( $state->steps as $step ) {
			if ( SlotKey::DECK === $step->slot->key || ! $step->slot->required ) {
				continue;
			}
			$costs = array();
			foreach ( $step->options->offered as $option ) {
				$cost = $option->part->inStock ? PartCost::of( $option, $state->discount ) : null;
				if ( null !== $cost ) {
					$costs[] = $cost;
				}
			}
			if ( array() === $costs ) {
				return null;
			}
			$total += min( $costs );
		}
		return $total;
	}

	/**
	 * The panel with nothing to show.
	 *
	 * @param bool $on     Whether the mode is on the step.
	 * @param bool $upload Whether the upload takes the page's autofocus.
	 * @return array<string, mixed>
	 */
	private static function none( bool $on, bool $upload = false ): array {
		return array(
			'on'       => $on,
			'shown'    => false,
			'upload'   => $upload,
			'action'   => '',
			'fields'   => array(),
			'name'     => '',
			'price'    => '',
			'add'      => '',
			'complete' => array(
				'url'  => '',
				'text' => '',
				'from' => '',
			),
		);
	}
}
