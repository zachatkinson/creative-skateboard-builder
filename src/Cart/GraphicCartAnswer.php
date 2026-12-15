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
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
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
		$placed = KitType::is( $kit ) ? $this->checkout->placed( $kit, self::picks( $kit, $item ) ) : null;
		if ( null === $placed ) {
			return null;
		}
		// The Store API's request carries its own nonce; the classic form's has none, and a visitor's session cookie
		// goes with a form another site posts, so its ticks count only from the shop's own pages (SEC-9, D-2838).
		$sent = null !== LineRoles::build( $item ) || SameOrigin::is() ? PostedBuild::sent() : self::unticked( PostedBuild::sent() );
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
		$placed = KitType::is( $kit ) ? $this->checkout->placed( $kit, Cast::map( Cast::map( $sent )[ BuildRequestKeys::PICKS ] ?? null ) ) : null;
		return null === $placed ? null : $this->judged( $placed, $sent );
	}

	/**
	 * Why the build sent can't go to the cart with its graphic, or the line its deck carries where it can.
	 *
	 * @param PlacedGraphic $placed The graphic as placed on the deck the build counts, worked out once.
	 * @param mixed         $sent   The build sent: its picks and its confirmations.
	 */
	private function judged( PlacedGraphic $placed, mixed $sent ): GraphicLine|OrderRefusal {
		$sent    = Cast::map( $sent );
		$deck    = Cast::int( Cast::map( $sent[ BuildRequestKeys::PICKS ] ?? null )[ SlotKey::DECK ] ?? null );
		$refusal = $this->checkout->refusal( $placed, $deck, Cast::bool( $sent[ GraphicLineKeys::PROOF ] ?? null ), Cast::bool( $sent[ GraphicLineKeys::RIGHTS ] ?? null ), Cast::bool( $sent[ GraphicSoftKey::SOFT ] ?? null ) );
		return $refusal ?? $this->checkout->line( $placed );
	}

	/**
	 * The build sent with no confirmation, as a form that did not come from the shop's own pages is read: from 1.11.0
	 * the third too (#323).
	 *
	 * @param mixed $sent The build sent.
	 * @return array<string, mixed>
	 */
	private static function unticked( mixed $sent ): array {
		$sent = Cast::map( $sent );
		unset( $sent[ GraphicLineKeys::PROOF ], $sent[ GraphicLineKeys::RIGHTS ], $sent[ GraphicSoftKey::SOFT ] );
		return $sent;
	}

	/**
	 * The build's picks: the Store API's line's where its build is this kit's, as `CartHooks::validate()` takes it, or
	 * the form's, each by its one reader (COH-9, D-2288).
	 *
	 * @param int   $kit  The kit's ID.
	 * @param mixed $item The line's data.
	 * @return array<mixed>
	 */
	private static function picks( int $kit, mixed $item ): array {
		$built = LineRoles::build( $item );
		return null !== $built && $kit === $built->kit ? $built->picks : PostedBuild::picks();
	}
}
