<?php
/**
 * A build's picture under its kit's line on the customer's order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Under a kit's line, in an email or on the order's own page (spec: Orders): the build's picture, with a short alt
 * since its parts are listed below it, or the build in words in a plain-text email. The picture is the one made for
 * emails; where it is not made yet, it is asked for as a page asks (D-205) and the line goes without (the second
 * pass's ADMIN-1, D-1583). A mail app fetches the picture from the uploads folder, which marks no use, so 30 days
 * after it was last shown the pruning deletes it and an old email shows the alt alone; the order's own page asks for
 * it again, and the picture is drawn again at the same address (D-198, D-2379).
 *
 * @since 1.7.0 From 0.8.0 to 1.6.0, in `Order\EmailHooks`.
 */
final class EmailPicture {

	/**
	 * The side the picture or the graphic is shown at, in pixels: half what it is made at, so it is sharp on a dense
	 * screen and fits a phone's mail app.
	 */
	private const int SIDE = 300;

	/**
	 * The class a shopper's own graphic is drawn with.
	 */
	private const string GRAPHIC = 'cbuild-email-graphic';

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): ComposedPictures      $pictures The builds' pictures, built when an order has a build in it.
	 * @param Closure(): WorkshopView          $view     How a build is named, as the Build box names it.
	 * @param (Closure(): GraphicReviews)|null $reviews  @since 1.10.0. The orders' graphics; null from a copy of
	 *                                                  `CustomerOrderHooks` an earlier release built (D-208).
	 * @param (Closure(): GraphicMail)|null    $mail     @since 1.10.0. What carries a graphic inside an email.
	 */
	public function __construct( private Closure $pictures, private Closure $view, private ?Closure $reviews = null, private ?Closure $mail = null ) {}

	/**
	 * Print the picture, or the words, under a kit's line.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed       $item  The order item.
	 * @param mixed       $order The order.
	 * @param mixed       $plain Whether the email is plain text.
	 * @param string|null $email The email being written, its ID; null outside an email, on an order's own page.
	 */
	public function under( mixed $item, mixed $order, mixed $plain, ?string $email ): void {
		$build = KitLineBuild::of( $item, $order );
		if ( null === $build ) {
			return;
		}
		if ( true === $plain ) {
			$words = WorkshopWords::described( ( $this->view )()->named( $build ) );
			// Plain text is not escaped for HTML: WooCommerce's clean-up drops an entity it does not know, such as
			// &#039;, and French would lose its apostrophes (class-wc-email.php:216, :244).
			echo "\n" . wp_kses( $words, array() ) . "\n";
			return;
		}
		// The order the build was read from: the one given, or the line's own, as KitLineBuild reads it.
		$sold = $order instanceof WC_Order ? $order : ( $item instanceof WC_Order_Item_Product ? $item->get_order() : null );
		if ( ! self::shown( $sold, $email ) ) {
			return;
		}
		$graphic = $sold instanceof WC_Order ? BuildGraphic::of( null === $this->reviews ? null : ( $this->reviews )(), $sold, $build ) : null;
		if ( null !== $graphic ) {
			$this->graphic( $graphic['line']->token, $email );
			return;
		}
		$url = $this->url( $build );
		if ( null === $url ) {
			return;
		}
		// Made at 600 pixels square, shown at half that, so it is sharp on a dense screen and fits a phone's mail app.
		// The parts are listed under the kit's line, so the alt says what the picture is and does not read them all
		// again; not empty, so a mail app that blocks images still shows something (Cowork's 0.8.0 review, F4).
		$img = sprintf(
			'<img src="%1$s" alt="%2$s" width="%3$d" height="%3$d" style="display:block;max-width:100%%;height:auto;border:0" />',
			esc_url( $url ),
			esc_attr__( 'The build, as drawn', 'creative-skateboard-builder' ),
			self::SIDE
		);
		echo self::boxed( $img ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each value escaped in the sprintf above.
	}

	/**
	 * A build with the shopper's own graphic shows the graphic, never the stock deck (#288, D-2815): on the order's own
	 * page from its address, for its owner and staff; in an email inside it, since a mail app can open no private
	 * address (D-2816), or nothing where it can't be carried.
	 *
	 * @param string      $token The graphic's token.
	 * @param string|null $email The email being written, its ID; null outside an email.
	 */
	private function graphic( string $token, ?string $email ): void {
		$img = null === $email
			? GraphicShown::img( GraphicShown::address( $token ), ProofWords::own(), self::GRAPHIC, self::SIDE, self::SIDE )
			: ( null === $this->mail ? null : ( $this->mail )()->img( $token, ProofWords::own(), self::GRAPHIC, self::SIDE ) );
		if ( null === $img ) {
			return;
		}
		echo self::boxed( $img ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by GraphicShown::img().
	}

	/**
	 * Whether the shop lets this email show the picture; an order's own page always does.
	 *
	 * @param WC_Order|false|null $sold  The order the build was sold on, where it is found.
	 * @param string|null         $email The email's ID, or null outside an email.
	 */
	private static function shown( WC_Order|false|null $sold, ?string $email ): bool {
		if ( null === $email || ! $sold instanceof WC_Order ) {
			return true;
		}
		/**
		 * Filter whether an HTML order email shows the build's picture under its kit's line. The parts are listed
		 * either way, and a plain-text email says the build in words.
		 *
		 * @since 1.5.0
		 *
		 * @param bool     $show  Whether to show it. Default true.
		 * @param WC_Order $order The order.
		 * @param string   $email The email's ID, such as `customer_processing_order` or `new_order`; empty where
		 *                        WooCommerce did not say.
		 */
		return true === apply_filters( 'cbuild_email_picture', true, $sold, $email );
	}

	/**
	 * The build's picture for emails, asked for until it is made once a request where the host can draw, as every
	 * page asks: a checkout sends the shop's email and the customer's together (C-104).
	 *
	 * @param OrderedBuild $build The build.
	 */
	private function url( OrderedBuild $build ): ?string {
		return ( $this->pictures )()->wanted( $build->kit, OrderBuilds::parts( $build ), ComposedPictures::EMAIL );
	}

	/**
	 * The picture's or the graphic's markup in the box that sets it under the kit's line.
	 *
	 * @param string $inner The image, already escaped.
	 */
	private static function boxed( string $inner ): string {
		return '<div class="cbuild-email-picture" style="margin-top:8px">' . $inner . '</div>';
	}
}
