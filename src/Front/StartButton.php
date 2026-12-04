<?php
/**
 * "Build a complete with this deck" on a deck's own page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\PartSlotsOf;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Inline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The way in from a deck's own product page (spec: Ways in that skip the hunt, D-253): a button after its add-to-cart
 * form, `woocommerce_after_add_to_cart_form` (WooCommerce 11.3.0, templates/single-product/add-to-cart/simple.php:54,
 * variable.php:125, external.php:32, grouped.php:145), that opens a kit's builder with the deck picked. The deck brings
 * its width, so the builder skips the question.
 *
 * - **Which kit.** One whose first slot offers the product, or one of its variations, in stock, and whose Build tab
 *   leaves Show "Build a complete with this deck" on its parts' pages on (1.2.0, #115); where more than one does, the
 *   first by menu order, then by ID.
 * - **Which deck.** The product, or its first variation the kit offers in stock; on a variable product's page, the
 *   variation the shopper chooses in its form, where the kit offers it in stock (the spec reviewer's M10 minor M3).
 * - **What a shop changes.** `cbuild_start_button`.
 * - **How it is drawn** (#133, D-377). As the theme's own button, `button` for a classic theme and `wp-element-button`
 *   for a block theme, and never Add to cart's `single_add_to_cart_button`, which WooCommerce's scripts bind to, nor
 *   `alt`. A script after it gives it Add to cart's font and height as the page draws them, and where the theme draws
 *   it in Add to cart's fill it takes Add to cart's colour as an outline, so it reads as the page's second action.
 *   Words that do not read on its own fill take Add to cart's, or black or white with the outline (#149, D-416).
 *
 * @since 1.0.0
 */
final class StartButton implements Hookable {

	/**
	 * Where the button goes unless a shop moves it.
	 */
	private const string HOOK = 'woocommerce_after_add_to_cart_form';

	/**
	 * The handle the button's few rules are printed under: a handle with no file, as the carts' (D-377).
	 */
	private const string HANDLE = 'cbuild-start';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Closure(): Kits $kits The kits and their parts, built on a product's page alone.
	 */
	public function __construct( private Closure $kits ) {}

	/**
	 * Where each kit's builder is, as its Build tab chose (1.2.0, #113): none in a copy an earlier release's container
	 * built, which asks `BuilderUrl::of()` as 1.1.0 did (D-208).
	 *
	 * @var BuilderAddress|null
	 */
	private ?BuilderAddress $address = null;

	/**
	 * The same, sending shoppers to the Builder page each kit's Build tab chose (#113, D-348). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param BuilderAddress $address Where each kit's builder is.
	 */
	public function withAddress( BuilderAddress $address ): self {
		$copy          = clone $this;
		$copy->address = $address;
		return $copy;
	}

	/**
	 * Attach hooks: the button is placed once the request knows its product, so a shop's filter can move it.
	 *
	 * @since 1.0.0
	 */
	public function register(): void {
		add_action( 'wp', array( $this, 'place' ) );
	}

	/**
	 * On a product's page, the button where the shop wants it, if any kit offers the product first.
	 *
	 * @since 1.0.0
	 */
	public function place(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}
		$product = get_queried_object_id();
		$start   = $this->start( $product );
		$button  = null === $start ? false : $start + array(
			'text'     => __( 'Build a complete with this deck', 'creative-skateboard-builder' ),
			'hook'     => self::HOOK,
			'priority' => 10,
		);
		/**
		 * Filters "Build a complete with this deck" on a product's page. The button is an array with `kit` (the kit
		 * product's ID), `part` (the product or variation it opens picked), `slot` (the kit's slot it is picked in: the first, or another of the kit's slots), `text`, `hook` (the action it prints on,
		 * `woocommerce_after_add_to_cart_form` by default) and `priority`; or false where no kit offers the product in
		 * its first slot. Return false to leave the button out, or an array to choose the kit, move it or word it. A
		 * kit a visitor may not see shows no button, and the builder checks the part as it checks any link.
		 *
		 * @since 1.0.0
		 *
		 * @param array{kit: int, part: int, slot: string, text: string, hook: string, priority: int}|false $button  The button, or false.
		 * @param int                                                                                       $product The product's ID.
		 */
		$said = apply_filters( 'cbuild_start_button', $button, $product );
		if ( ! is_array( $said ) ) {
			return;
		}
		$kit  = Cast::int( $said['kit'] ?? null );
		$part = Cast::int( $said['part'] ?? null );
		$text = trim( wp_strip_all_tags( Cast::str( $said['text'] ?? null ) ) );
		$hook = Cast::str( $said['hook'] ?? null );
		$kits = ( $this->kits )();
		$read = $kit > 0 && $kits->isPublic( $kit ) ? $kits->kit( $kit ) : null;
		$slot = null === $read ? null : ( $read->slots->get( Cast::str( $said['slot'] ?? null ) ) ?? $read->slots->all()[0] ?? null );
		if ( null === $read || null === $slot || $part < 1 || '' === $text || '' === $hook ) {
			return;
		}
		$base   = KitAddress::of( $this->address, $kit, $read );
		$url    = ( new BuildLink() )->pick( $slot->key, $part )->address( $base, $read->slots );
		$starts = $this->starts( $product, $kit, $slot, $read, $base );
		self::print( $hook, Cast::int( $said['priority'] ?? 10 ), $url, $text, $starts );
	}

	/**
	 * Print the button on its hook, with the script that matches it to Add to cart, and its rules; on a variable
	 * product's page, the script that follows the variation chosen too. Each is built from assets/src/inline/
	 * (start-match.ts, start.css and start-follow.ts, S3-10), where its reasons are written.
	 *
	 * @param string             $hook     The action it prints on.
	 * @param int                $priority Its priority there.
	 * @param string             $url      The builder's address with the part picked.
	 * @param string             $text     Its words.
	 * @param array<int, string> $starts   Each variation's address, by its ID, or none.
	 */
	private static function print( string $hook, int $priority, string $url, string $text, array $starts ): void {
		add_action(
			$hook,
			static function () use ( $url, $text, $starts ): void {
				if ( array() === $starts ) {
					printf( '<p class="cbuild-start"><a class="button wp-element-button cbuild-start__link" href="%1$s" rel="nofollow">%2$s</a></p>', esc_url( $url ), esc_html( $text ) );
				} else {
					printf(
						'<p class="cbuild-start"><a class="button wp-element-button cbuild-start__link" href="%1$s" rel="nofollow" data-cbuild-start="%1$s" data-cbuild-starts="%2$s">%3$s</a></p>',
						esc_url( $url ),
						esc_attr( (string) wp_json_encode( array_map( 'esc_url_raw', $starts ) ) ),
						esc_html( $text )
					);
				}
				wp_print_inline_script_tag( Inline::text( Inline::START_MATCH ) );
			},
			$priority
		);
		add_action(
			'wp_enqueue_scripts',
			static function (): void {
				// A handle with no file: WordPress prints what is added to it and asks for nothing.
				wp_register_style( self::HANDLE, false, array(), CBUILD_VERSION );
				wp_add_inline_style( self::HANDLE, Inline::text( Inline::START_STYLES ) );
				wp_enqueue_style( self::HANDLE );
			}
		);
		if ( array() !== $starts ) {
			// After WooCommerce registers its variation script (class-wc-frontend-scripts.php:56, :238 in 11.3.0).
			add_action(
				'wp_enqueue_scripts',
				static function (): void {
					wp_add_inline_script( 'wc-add-to-cart-variation', Inline::text( Inline::START_FOLLOW ) );
				},
				20
			);
		}
	}

	/**
	 * On a variable product's page, the builder's link for each of its variations the slot offers in stock, by ID.
	 *
	 * @param int    $product The product's ID.
	 * @param int    $kit     The kit product's ID.
	 * @param Slot   $slot    The slot the deck is picked in.
	 * @param Kit    $read    The kit.
	 * @param string $base    The builder's address for the kit.
	 * @return array<int, string>
	 */
	private function starts( int $product, int $kit, Slot $slot, Kit $read, string $base ): array {
		$found = wc_get_product( $product );
		if ( ! $found instanceof \WC_Product_Variable ) {
			return array();
		}
		$children = array_map( Cast::int( ... ), $found->get_children() );
		$starts   = array();
		foreach ( ( $this->kits )()->offered( $kit, $slot ) as $part ) {
			if ( $part->inStock && in_array( $part->id, $children, true ) ) {
				$starts[ $part->id ] = ( new BuildLink() )->pick( $slot->key, $part->id )->address( $base, $read->slots );
			}
		}
		return $starts;
	}

	/**
	 * The first slot of each kit that may start with the product, by the kit's ID: each kit is read once, as every kit
	 * is (S12-7). A kit a visitor may not see, with no slot, or whose Show "Build a complete with this deck" on its
	 * parts' pages is off, is passed over, and the next that offers the part places it (#115, D-349). Asked of the
	 * product, its variations are in its categories, brands and attributes; a kit that takes it in its first slot then
	 * finds its parts among what is kept of the slot's, with no product read (the auditor's M10 review, 4).
	 *
	 * @param Kits $every   The kits.
	 * @param int  $product The product's ID.
	 * @return array<int, Slot>
	 */
	private static function taking( Kits $every, int $product ): array {
		$kits  = array();
		$slots = PartSlotsOf::kits( $every );
		if ( null !== $slots ) {
			// Each kit's first slot alone, the kits asked whether they are public in one read and the product loaded once
			// (PERF-8, D-1776): the kits were read again one by one, and every slot of each was tried.
			return PartSlotsOf::starting( $slots, $every->all(), $product );
		}
		foreach ( $every->all() as $kit => $listed ) {
			$read = $listed['kit'];
			$slot = $read->slots->all()[0] ?? null;
			if ( null !== $slot && $read->settings->startButton && $every->isPublic( $kit ) && in_array( $slot->key, $every->slotsOf( $product, $read ), true ) ) {
				$kits[ $kit ] = $slot;
			}
		}
		return $kits;
	}

	/**
	 * The kit and the part the button opens, or null where no kit offers the product first.
	 *
	 * @param int $product The product's ID.
	 * @return array{kit: int, part: int, slot: string}|null
	 */
	private function start( int $product ): ?array {
		$found = wc_get_product( $product );
		if ( ! $found instanceof \WC_Product ) {
			return null;
		}
		$ids   = array( $product, ...array_map( Cast::int( ... ), $found->get_children() ) );
		$every = ( $this->kits )();
		$kits  = self::taking( $every, $product );
		if ( array() === $kits ) {
			return null;
		}
		foreach ( KitOrder::sort( array_keys( $kits ) ) as $kit ) {
			$slot = $kits[ $kit ];
			foreach ( $every->offered( $kit, $slot ) as $part ) {
				if ( $part->inStock && in_array( $part->id, $ids, true ) ) {
					return array(
						'kit'  => $kit,
						'part' => $part->id,
						'slot' => $slot->key,
					);
				}
			}
		}
		return null;
	}
}
