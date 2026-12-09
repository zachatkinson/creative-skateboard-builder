<?php
/**
 * Staff's actions on a shopper's graphic: approve, refuse, make the print file again, download it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each action is a form or a link to admin-post.php, with a nonce for the order's line and `edit_shop_orders` checked
 * (D-2206). A decision taken is noted on the order for staff, and announced to other plugins, whose actions the
 * graphic's emails tell the shopper by (D-2510):
 * `cbuild_graphic_approved` and `cbuild_graphic_refused`. The answer goes back to the order, which says how it went.
 *
 * @since 1.10.0
 */
final class GraphicReviewActions {

	/**
	 * The admin-post action a decision is sent to.
	 *
	 * @since 1.10.0
	 */
	public const string ACTION = 'cbuild_graphic_review';

	/**
	 * The admin-post action the print file is downloaded from.
	 *
	 * @since 1.10.0
	 */
	public const string FILE = 'cbuild_graphic_print';

	/**
	 * The order screen's parameter that says how a decision went.
	 *
	 * @since 1.10.0
	 */
	public const string SAID = 'cbuild_graphic_said';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicApproval $approval Decides.
	 * @param Closure(): GraphicReviews  $reviews  The orders' graphics.
	 * @param Closure(): GraphicFiles    $files    The private graphics folder.
	 * @param Closure(): PrintTerms      $terms    The shop's printing settings.
	 */
	public function __construct( private Closure $approval, private Closure $reviews, private Closure $files, private Closure $terms ) {}

	/**
	 * The nonce's action for one of an order's lines.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public static function nonce( int $order, int $item ): string {
		return self::ACTION . '_' . $order . '_' . $item;
	}

	/**
	 * The address the print file is downloaded from.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public static function download( int $order, int $item ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::FILE,
					'order'  => $order,
					'item'   => $item,
				),
				admin_url( 'admin-post.php' )
			),
			self::nonce( $order, $item )
		);
	}

	/**
	 * A decision sent from the box. admin-post.php ends the request after the redirect.
	 *
	 * @since 1.10.0
	 */
	public function decide(): void {
		$order = isset( $_POST['order'] ) && is_string( $_POST['order'] ) ? absint( $_POST['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the line's own nonce is checked next, and needs its IDs.
		$item  = isset( $_POST['item'] ) && is_string( $_POST['item'] ) ? absint( $_POST['item'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- as above.
		$nonce = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce itself.
		self::allowed();
		if ( false === wp_verify_nonce( $nonce, self::nonce( $order, $item ) ) ) {
			self::expired();
		}
		[ $decision, $chosen ] = self::sent();
		$found                 = wc_get_order( $order );
		$product               = $found instanceof WC_Order ? $found->get_item( $item ) : false;
		$deck                  = false === $product ? '' : $product->get_name();
		$reasons               = ReviewWords::reasons( ( $this->terms )()->settings() );
		$reason                = $reasons[ $chosen ] ?? '';
		$refusal               = $this->taken( $decision, $order, $item, $reason, $reasons );
		if ( null === $refusal ) {
			$this->told( $decision, $order, $item, $deck, $reason );
		}
		$back = $found instanceof WC_Order ? $found->get_edit_order_url() : admin_url();
		wp_safe_redirect( add_query_arg( self::SAID, null === $refusal ? $decision : $refusal->value, $back ) . '#' . GraphicReviewBox::ID );
		exit;
	}

	/**
	 * The print file, sent to staff alone.
	 *
	 * @since 1.10.0
	 */
	public function deliver(): void {
		$order = isset( $_GET['order'] ) && is_string( $_GET['order'] ) ? absint( $_GET['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the line's own nonce is checked next, and needs its IDs.
		$item  = isset( $_GET['item'] ) && is_string( $_GET['item'] ) ? absint( $_GET['item'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above.
		$nonce = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce itself.
		self::allowed();
		if ( false === wp_verify_nonce( $nonce, self::nonce( $order, $item ) ) ) {
			self::expired();
		}
		$name  = ( $this->reviews )()->lines( $order )[ $item ]['print'] ?? '';
		$files = ( $this->files )();
		$size  = '' === $name ? 0 : $files->size( $name );
		if ( 0 === $size ) {
			wp_die( esc_html__( 'This print file isn\'t made yet, or is gone. Make it again from the order.', 'creative-skateboard-builder' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: ' . ( str_ends_with( $name, '.jpg' ) ? 'image/jpeg' : 'image/png' ) );
		header( 'Content-Disposition: attachment; filename="order-' . $order . '-line-' . $item . substr( $name, (int) strrpos( $name, '.' ) ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . $size );
		// Written out as it is read, never whole in memory, as a graphic is (audit #18, D-2235).
		$files->send( $name );
		exit;
	}

	/**
	 * The decision sent, and the index of the reason chosen, or -1 for none. Called once the nonce is checked.
	 *
	 * @return array{string, int}
	 */
	private static function sent(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- decide() checks the line's nonce before it calls this.
		$decision = isset( $_POST['decision'] ) && is_string( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$chosen   = isset( $_POST['reason'] ) && is_string( $_POST['reason'] ) && '' !== $_POST['reason'] ? absint( $_POST['reason'] ) : -1;
		// phpcs:enable
		return array( $decision, $chosen );
	}

	/**
	 * Take a decision: the reason it was not taken, or null.
	 *
	 * @param string       $decision `approve`, `refuse` or `again`.
	 * @param int          $order    The order's ID.
	 * @param int          $item     The line's ID.
	 * @param string       $reason   The reason chosen, for a refusal.
	 * @param list<string> $reasons  The reasons offered.
	 */
	private function taken( string $decision, int $order, int $item, string $reason, array $reasons ): ?ReviewRefusal {
		$approval = ( $this->approval )();
		return match ( $decision ) {
			'approve' => $approval->approve( $order, $item, get_current_user_id() ),
			'refuse'  => $approval->refuse( $order, $item, $reason, $reasons, get_current_user_id(), ReviewWords::byHand() ),
			'again'   => $approval->again( $order, $item ),
			default   => ReviewRefusal::Missing,
		};
	}

	/**
	 * Note a decision taken on the order for staff, and announce it, which the shopper's email is sent on (D-2510).
	 *
	 * @param string $decision `approve`, `refuse` or `again`.
	 * @param int    $order    The order's ID.
	 * @param int    $item     The line's ID.
	 * @param string $deck     The deck's name.
	 * @param string $reason   The reason, for a refusal.
	 */
	private function told( string $decision, int $order, int $item, string $deck, string $reason ): void {
		if ( 'approve' === $decision ) {
			( $this->reviews )()->note( $order, ReviewWords::approved( $deck ), false );
			/**
			 * Fires once staff approve a shopper's own graphic for print, before its print file is made.
			 *
			 * @since 1.10.0
			 *
			 * @param int $order The order's ID.
			 * @param int $item  The deck's line's ID.
			 */
			do_action( 'cbuild_graphic_approved', $order, $item );
		}
		if ( 'refuse' === $decision ) {
			( $this->reviews )()->note( $order, ReviewWords::refusedNote( $deck, $reason ), false );
			/**
			 * Fires once staff refuse a shopper's own graphic and its deck's line is refunded.
			 *
			 * @since 1.10.0
			 *
			 * @param int    $order  The order's ID.
			 * @param int    $item   The deck's line's ID.
			 * @param string $reason The reason the shopper is told.
			 */
			do_action( 'cbuild_graphic_refused', $order, $item, $reason );
		}
	}

	/**
	 * Refuse anyone but staff who may edit orders.
	 */
	private static function allowed(): void {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You are not allowed to review shoppers\' graphics.', 'creative-skateboard-builder' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Refuse a nonce not the line's.
	 */
	private static function expired(): never {
		wp_die( esc_html__( 'This form has expired. Go back to the order and try again.', 'creative-skateboard-builder' ), '', array( 'response' => 403 ) );
	}
}
