<?php
/**
 * A build in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\Uuids;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a build to the cart and keeps it whole (spec: Cart, checkout and orders). Every hook of the cart calls
 * this, whichever route a request came by, so there is one answer to whether a build may be bought. It is the
 * cart hooks' one door, each method a call to the piece that does the job (the cohesion review's C-63, D-1223):
 * BuildCheck judges a build, BuildAttach puts a taken build's lines in the cart, TakenBuilds is all the two share,
 * and CartPricing says what the lines are charged (D-1212). The hooks hold it lazily (D-208).
 *
 * @since 0.5.0
 */
final class BuildCart {

	/**
	 * The builds taken in this request and not yet in the cart (D-1223).
	 *
	 * @var TakenBuilds
	 */
	private TakenBuilds $taken;

	/**
	 * Whether a build may be bought.
	 *
	 * @var BuildCheck
	 */
	private BuildCheck $check;

	/**
	 * A taken build's lines into the cart.
	 *
	 * @var BuildAttach
	 */
	private BuildAttach $attach;

	/**
	 * What the cart charges for a build's lines, from the same kits and settings.
	 *
	 * @var CartPricing
	 */
	private CartPricing $pricing;

	/**
	 * Constructor.
	 *
	 * @since 0.5.0
	 *
	 * @param Kits         $kits     The shop's kits, and a part as the shop has it now.
	 * @param Cart         $cart     The cart.
	 * @param ShopSettings $settings The shop's settings, for the build discount.
	 * @param Uuids        $uuids    Gives each build its identifier.
	 */
	public function __construct( Kits $kits, Cart $cart, ShopSettings $settings, Uuids $uuids ) {
		$this->taken   = new TakenBuilds();
		$this->check   = new BuildCheck( $kits, $cart, $settings, $uuids, $this->taken );
		$this->attach  = new BuildAttach( $cart, $this->taken );
		$this->pricing = new CartPricing( $kits, $settings );
	}

	/**
	 * Whether a build of a kit may go to the cart.
	 *
	 * @since 0.5.0
	 *
	 * @param int   $kit      The kit product's ID.
	 * @param mixed $request  What was sent with it: `picks`, slot key to part ID; `assembly`, which may be left
	 *                        out for the kit's own default; and `replace`, from Edit build, the ID of the build in
	 *                        the cart this one takes the place of once all of it is added (D-157).
	 * @param int   $quantity How many of the build.
	 */
	public function consider( int $kit, mixed $request, int $quantity ): Verdict {
		return $this->check->consider( $kit, $request, $quantity );
	}

	/**
	 * Whether a kit may be bought now: only while a build of it has been taken in this request and its parts are
	 * not yet in the cart beside it.
	 *
	 * @since 0.5.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function admits( int $kit ): bool {
		return $this->taken->admits( $kit );
	}

	/**
	 * A kit's line was added: add a line for each of its build's parts and tie them to it. A kit's line whose
	 * build was not taken in this request is not one of ours, and is removed.
	 *
	 * @since 0.5.0
	 *
	 * @param string $key The new line's cart key.
	 * @return CartRefusal|null Why nothing of the build stays in the cart, or null when all of it does or the
	 *                          line is no kit's.
	 */
	public function attach( string $key ): ?CartRefusal {
		return $this->attach->attach( $key );
	}

	/**
	 * What a part of a build is charged at: the shop's price for it, less the build discount of the shop's
	 * settings, rounded half up to the minor unit as the builder's total rounds it.
	 *
	 * @since 0.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `CartPricing` is its home (D-1212).
	 *
	 * @param int $price The shop's price, in minor units.
	 */
	public function charged( int $price ): int {
		return $this->pricing->charged( $price );
	}

	/**
	 * A part's line's price, each time the cart's totals are worked out. The price the shop asks is what the
	 * line's product says, unless that is the price this gave it the last time: then it is the price asked then, so
	 * the discount comes off once however often the totals are worked out.
	 *
	 * @since 0.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `CartPricing` is its home (D-1212).
	 *
	 * @param string                     $now      The price the line's product says now.
	 * @param array{string, string}|null $given    The price asked and the price given the last time, or null.
	 * @param int                        $decimals The currency's decimals.
	 * @return array{string, string|null} The price asked, and the price to give the line: null where the two are
	 *                                    the same.
	 */
	public function repriced( string $now, ?array $given, int $decimals ): array {
		return $this->pricing->repriced( $now, $given, $decimals );
	}

	/**
	 * Whether a coupon takes a part of a build. The part answers with its kit: a coupon that leaves the kit out
	 * leaves its parts out; a fixed product coupon stays on the kit's line unless the shop's setting sends it to
	 * the parts; any other takes a part it would take alone, or whose kit it takes. A part the coupon itself
	 * leaves out, by its ID, its category, its being on sale or another plugin's say, stays left out: being in a
	 * build earns it nothing the shop's coupon denies it. WooCommerce answers both exclusions (D-1165).
	 *
	 * @since 0.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `CartPricing` is its home (D-1212).
	 *
	 * @param bool $fixed  Whether it is a fixed product coupon, whose amount comes off each item.
	 * @param bool $part   Whether it takes the part as a product of its own.
	 * @param bool $kit    Whether it takes the kit.
	 * @param bool $left   Whether it leaves the kit out, its lists of what it takes aside.
	 * @param bool $barred Whether it leaves the part itself out, its lists of what it takes aside.
	 */
	public function couponTakes( bool $fixed, bool $part, bool $kit, bool $left, bool $barred ): bool {
		return $this->pricing->couponTakes( $fixed, $part, $kit, $left, $barred );
	}

	/**
	 * Judge again a build whose lines are in the cart, as the shop is now: its kit, each part and the stock, with
	 * the cart's lines counted as they stand. Nothing is taken and nothing changes.
	 *
	 * @since 0.5.0
	 *
	 * @param Build $build The build.
	 * @return Verdict|null Why it can no longer be bought, or null when it can.
	 */
	public function recheck( Build $build ): ?Verdict {
		return $this->check->recheck( $build );
	}

	/**
	 * What the kit's line of a build costs, in minor units: the kit's assembly fee where the shop assembles the
	 * build, and nothing where it does not, or where the kit no longer reads or its fee has no minor unit.
	 *
	 * @since 0.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `CartPricing` is its home (D-1212).
	 *
	 * @param Build $build The build.
	 */
	public function fee( Build $build ): int {
		return $this->pricing->fee( $build );
	}

	/**
	 * A build's add is about to be answered: the cart is kept first, so the page the shopper goes to next finds the
	 * build in it however soon they ask (issues #51 and #108).
	 *
	 * @since 1.2.0
	 */
	public function answering(): void {
		$this->attach->answering();
	}
}
