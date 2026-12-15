<?php
/**
 * Staff's actions on a shopper's graphic: approve, refuse, make the print file again, download it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\GraphicPayBack;
use CreativeBranding\SkateboardBuilder\Support\StaffSeesOrder;
use CreativeBranding\SkateboardBuilder\Words\PaidBackWords;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each action is a form or a link to admin-post.php, with a nonce for the order's line and the staff rule checked:
 * `StaffSeesGraphic::may()`, the order type's own `edit_post` (`edit_shop_order`) for that order (D-2206, D-2832);
 * from 1.11.0 Mark as paid back is one more, on the same terms (D-3252). A decision taken is noted on the order for
 * staff, and announced to other plugins, whose actions the graphic's emails tell the shopper by (D-2510):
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
	 * The order screen's parameter that says how a decision went: the builder's own, which says how a plain form went
	 * (A4's audit, F13, D-2695).
	 *
	 * @since 1.10.0
	 */
	public const string SAID = GraphicView::SAID;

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
	 * Marks a refusal paid back by hand, from 1.11.0, given by the container through `withPayBack()` (#330, #331,
	 * D-3252). Without it the mark is refused as missing.
	 *
	 * @var (Closure(): GraphicPayBack)|null
	 */
	private ?Closure $payBack = null;

	/**
	 * These actions, with Mark as paid back (#330, #331, D-3176).
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): GraphicPayBack $payBack Marks a refusal paid back, asked only on a press.
	 */
	public function withPayBack( Closure $payBack ): self {
		$actions          = clone $this;
		$actions->payBack = $payBack;
		return $actions;
	}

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
		self::allowed( $order );
		if ( false === wp_verify_nonce( $nonce, self::nonce( $order, $item ) ) ) {
			self::expired();
		}
		[ $decision, $key, $confirmed ] = self::sent();
		$found                          = wc_get_order( $order );
		$settings                       = ( $this->terms )()->settings();
		// The reason as kept: the shop's own words, or the plugin's own in English, which each reader translates; a key
		// from a form drawn before the shop changed its reasons names none (A4's audit, F4 and F9, D-2694).
		$reason  = ReviewWords::chosen( $settings, $key );
		$refusal = $this->taken( $decision, $order, $item, $reason, ReviewWords::kept( $settings ), $confirmed );
		$said    = null === $refusal ? $this->told( $decision, $order, $item ) : $refusal->value;
		$back    = $found instanceof WC_Order ? $found->get_edit_order_url() : admin_url();
		wp_safe_redirect( add_query_arg( self::SAID, $said, $back ) . '#' . GraphicReviewBox::SAID_ID );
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
		self::allowed( $order );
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
		foreach ( PrintDownload::headers( $name, $order, $item, $size ) as $header ) {
			header( $header );
		}
		// Written out as it is read, never whole in memory, as a graphic is (audit #18, D-2235).
		$files->send( $name );
		exit;
	}

	/**
	 * The decision sent, the key of the reason chosen, or empty for none, and from 1.11.0 whether staff ticked that
	 * they paid the shopper back (D-3295). Called once the nonce is checked.
	 *
	 * @return array{string, string, bool}
	 */
	private static function sent(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- decide() checks the line's nonce before it calls this.
		$decision = isset( $_POST['decision'] ) && is_string( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$key      = isset( $_POST['reason'] ) && is_string( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
		$paid     = isset( $_POST['paid'] ) && '1' === $_POST['paid'];
		// phpcs:enable
		return array( $decision, $key, $paid );
	}

	/**
	 * Take a decision: the reason it was not taken, or null.
	 *
	 * @param string       $decision `approve`, `refuse`, `again` or, from 1.11.0, `paid_back`.
	 * @param int          $order    The order's ID.
	 * @param int          $item     The line's ID.
	 * @param string       $reason   The reason chosen, as kept, for a refusal.
	 * @param list<string> $reasons  The reasons offered, as kept.
	 * @param bool         $paid     Whether staff ticked that they paid the shopper back, which a mark needs (D-3295):
	 *                               the mark's own rule, from 1.11.0's release audit (A-8, D-3548).
	 */
	private function taken( string $decision, int $order, int $item, string $reason, array $reasons, bool $paid ): ReviewRefusal|PayBackRefusal|null {
		if ( ReviewForms::PAID_BACK === $decision ) {
			return null === $this->payBack ? PayBackRefusal::Missing : ( $this->payBack )()->mark( $order, $item, get_current_user_id(), $paid, PaidBackWords::note(), PaidBackWords::failed( ... ) );
		}
		$approval = ( $this->approval )();
		return match ( $decision ) {
			'approve' => $approval->approve( $order, $item, get_current_user_id() ),
			'refuse'  => $approval->refuse( $order, $item, $reason, $reasons, get_current_user_id(), ReviewWords::byHand(), ReviewWords::notRefunded() ),
			'again'   => $approval->again( $order, $item ),
			default   => ReviewRefusal::Missing,
		};
	}

	/**
	 * What the order screen says of a decision taken, by a code of `GraphicReviewBox::said()`. The order's notes and
	 * the actions the shopper's emails are sent on are the approval's own, from 1.10.0's release audit (P-9, D-2837).
	 *
	 * @param string $decision `approve`, `refuse` or `again`.
	 * @param int    $order    The order's ID.
	 * @param int    $item     The line's ID.
	 */
	private function told( string $decision, int $order, int $item ): string {
		if ( 'refuse' !== $decision ) {
			return $decision;
		}
		// Refunded unless the order wasn't paid, when nothing was taken (A4's audit, F3, D-2692).
		$review = ( ( $this->reviews )()->lines( $order )[ $item ] ?? null )['review'] ?? null;
		// And where the payment method can't send the refund, the shop pays it back by hand (D-2826).
		return match ( true ) {
			null !== $review && ! $review->refunded => 'refuse_unpaid',
			null !== $review && $review->byHand     => 'refuse_by_hand',
			default                                 => 'refuse',
		};
	}

	/**
	 * Refuse anyone but staff who may see this order's graphics, by the one rule (SEC-4, D-2832): the order's own edit
	 * capability, which a plugin that gives staff some orders alone answers (A4's audit, F8, D-2695), asked with the
	 * order's own type, as the box asks it (the 1.11.0 audit's ALL-F-4, D-3414).
	 *
	 * @param int $order The order's ID.
	 */
	private static function allowed( int $order ): void {
		if ( ! StaffSeesOrder::byId( $order ) ) {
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
