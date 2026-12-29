<?php
/**
 * Whether a kit with the shopper's own graphic may go to the cart, as each add sends it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\SameOrigin;
use CreativeBranding\SkateboardBuilder\Service\BuildRequestKeys;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\KitType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The add judged (spec: Proof, rights, approval and the print file (A3); D-2204): the build's picks read as each route
 * sends them, the shopper's confirmations trusted only where they came from the shop's own pages (SEC-9, D-2838), and
 * the checkout's verdict. `GraphicCartHooks`, which registers the hooks, held all of it; the hooks now ask this and say
 * the answer in their route's own way (the 1.11.0 release audit's D-14, D-3546), as `GraphicFormAnswer` is the plain
 * form's (D-3412).
 *
 * @since 1.11.0
 */
final class GraphicCartAnswer {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param GraphicCheckout $checkout Judges a build with a graphic, and makes its deck's line.
	 */
	public function __construct( private GraphicCheckout $checkout ) {}

	/**
	 * The form's add, or the Store API's judged already through the form's validation: the line the deck carries where
	 * it may be ordered, why not where it may not, or null for an add with no graphic on its deck, or not a kit.
	 *
	 * @since 1.11.0
	 *
	 * @param int   $kit  The product's ID.
	 * @param mixed $item The line's data, which the Store API fills before it asks.
	 */
	public function form( int $kit, mixed $item ): GraphicLine|OrderRefusal|null {
		$placed = KitType::is( $kit ) ? $this->checkout->placed( $kit, KitPicks::of( $kit, $item ) ) : null;
		if ( null === $placed ) {
			return null;
		}
		// The Store API's request carries its own nonce; the classic form's has none, and a visitor's session cookie
		// goes with a form another site posts, so its ticks count only from the shop's own pages (SEC-9, D-2838).
		$sent = null !== LineRoles::build( $item ) || SameOrigin::is() ? PostedBuild::sent() : SentConfirmations::unticked( PostedBuild::sent() );
		return $this->judged( $placed, $sent );
	}

	/**
	 * The Store API's add-item, by the build its request sent: as `form()` answers.
	 *
	 * @since 1.11.0
	 *
	 * @param int   $kit  The product's ID.
	 * @param mixed $sent The request's `cbuild` parameter.
	 */
	public function store( int $kit, mixed $sent ): GraphicLine|OrderRefusal|null {
		$placed = KitType::is( $kit ) ? $this->checkout->placed( $kit, self::picks( $sent ) ) : null;
		return null === $placed ? null : $this->judged( $placed, $sent );
	}

	/**
	 * Why the build sent can't go to the cart with its graphic, or the line its deck carries where it can, by the rule a
	 * deck added alone is judged by too (SRV-1, D-3872).
	 *
	 * @param PlacedGraphic $placed The graphic as placed on the deck the build counts, worked out once.
	 * @param mixed         $sent   The build sent: its picks and its confirmations.
	 */
	private function judged( PlacedGraphic $placed, mixed $sent ): GraphicLine|OrderRefusal {
		$deck = Cast::int( self::picks( $sent )[ SlotKey::DECK ] ?? null );
		return ( new SentConfirmations( $this->checkout ) )->judged( $placed, $deck, $sent );
	}

	/**
	 * The build's picks, as sent: `store()` and `judged()` each read them (the 1.14.0 whole read's SRV-68).
	 *
	 * @param mixed $sent The request's `cbuild` parameter.
	 * @return array<mixed>
	 */
	private static function picks( mixed $sent ): array {
		return Cast::map( Cast::map( $sent )[ BuildRequestKeys::PICKS ] ?? null );
	}
}
