<?php
/**
 * The order screen's Your own graphic box.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Order\Email\GraphicApprovedEmail;
use CreativeBranding\SkateboardBuilder\Order\Email\GraphicRefusedEmail;
use CreativeBranding\SkateboardBuilder\Support\Inline;
use CreativeBranding\SkateboardBuilder\Support\Sheets;
use CreativeBranding\SkateboardBuilder\Support\StaffSeesOrder;
use CreativeBranding\SkateboardBuilder\Words\PaidBackWords;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Email;
use WC_Email_Customer_Refunded_Order;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shown on an order with a deck that carries the shopper's own graphic, to staff who may edit orders (D-2206). Its
 * proof is drawn by the server, as the builder draws it, with its own small stylesheet; its controls work by keyboard
 * and with no script, and submit forms printed after the order's own form, since the box sits inside it (D-2208).
 *
 * @since 1.10.0
 */
final class GraphicReviewBox {

	/**
	 * The box's ID.
	 *
	 * @since 1.10.0
	 */
	public const string ID = 'cbuild-graphic-review';

	/**
	 * The ID of the notice that says how a decision went, which the redirect after it names, so the browser moves focus
	 * there and a screen reader reads it (A4's audit, F11, D-2695).
	 *
	 * @since 1.10.0
	 */
	public const string SAID_ID = 'cbuild-graphic-said';

	/**
	 * Its stylesheet's handle.
	 *
	 * @since 1.10.0
	 */
	public const string STYLE = 'cbuild-graphic-review';

	/**
	 * Its stylesheet in assets/src/inline/, read through `Support\Inline::text()` (COH-D-10, D-2368): each line's proof
	 * beside its facts and controls.
	 */
	private const string SHEET = 'order-graphic.css';

	/**
	 * The proof's deck and guides, the shopper's own sheet, which the builder's stylesheet takes in (D-2827). Its pieces
	 * are placed by the one placement rule, `Sheets::BOARD_LAYER`, printed before it (ALL-H-1, D-3340).
	 */
	private const string DECK = 'graphic-deck.css';

	/**
	 * Each order's lines, as worked out when the box is added.
	 *
	 * @var array<int, list<array<string, mixed>>>
	 */
	private array $shown = array();

	/**
	 * The lines of the box last drawn, whose forms the footer prints: one order's, as an order's screen shows one.
	 *
	 * @var array<int, list<array<string, mixed>>>
	 */
	private array $drawn = array();

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicReviewView $view What it shows.
	 */
	public function __construct( private GraphicReviewView $view ) {}

	/**
	 * Add the box to an order's screen where the order has a graphic.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $screen  The screen's ID, or the post type.
	 * @param mixed $subject The order, or its post.
	 */
	public function add( mixed $screen, mixed $subject = null ): void {
		$order = ScreenOrder::of( $subject );
		if ( wc_get_page_screen_id( 'shop-order' ) !== $screen || null === $order || ! self::allowed( $order ) ) {
			return;
		}
		$lines = $this->view->of( $order );
		if ( array() === $lines ) {
			return;
		}
		$this->shown[ $order->get_id() ] = $lines;
		add_meta_box( self::ID, __( 'Your own graphic', 'creative-skateboard-builder' ), array( $this, 'render' ), $screen, 'normal', 'high' );
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, Inline::text( Sheets::BOARD_LAYER ) . Inline::text( self::DECK ) . Inline::text( self::SHEET ) );
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * Print the box.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $subject The order, or its post.
	 */
	public function render( mixed $subject = null ): void {
		$order = ScreenOrder::of( $subject );
		if ( null === $order || ! self::allowed( $order ) ) {
			return;
		}
		$lines       = $this->shown[ $order->get_id() ] ?? $this->view->of( $order );
		$said        = self::said();
		$this->drawn = array( $order->get_id() => $lines );
		include CBUILD_PATH . 'templates/admin/order-graphic.php';
	}

	/**
	 * Print the drawn box's forms, once, after the order's own form, where a form may stand (D-2208): the box's controls
	 * name them.
	 *
	 * @since 1.10.0
	 */
	public function forms(): void {
		if ( array() === $this->drawn ) {
			return;
		}
		$shown       = $this->drawn;
		$this->drawn = array();
		include CBUILD_PATH . 'templates/admin/order-graphic-forms.php';
	}

	/**
	 * How the last decision went, from the order screen's address: empty where none was sent.
	 *
	 * @return array{text: string, error: bool}
	 */
	private static function said(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a code to put in words, which changes nothing.
		$code    = isset( $_GET[ GraphicReviewActions::SAID ] ) && is_string( $_GET[ GraphicReviewActions::SAID ] ) ? sanitize_key( wp_unslash( $_GET[ GraphicReviewActions::SAID ] ) ) : '';
		$refusal = ReviewRefusal::tryFrom( $code ) ?? PayBackRefusal::tryFrom( $code );
		// Each says the shopper is emailed only where the shop sends that email (A4's audit, F10, D-2695).
		$text = match ( $code ) {
			ReviewForms::APPROVE   => self::emailed( GraphicApprovedEmail::class ) ? __( 'Approved. The print file is being made, and the shopper is emailed.', 'creative-skateboard-builder' ) : __( 'Approved. The print file is being made.', 'creative-skateboard-builder' ),
			ReviewForms::REFUSE    => self::emailed( GraphicRefusedEmail::class ) ? __( 'Refused. The deck is refunded, and the shopper is emailed why.', 'creative-skateboard-builder' ) : __( 'Refused. The deck is refunded.', 'creative-skateboard-builder' ),
			// The box's line beneath says it is not paid back and what to do, so the notice says only what was done (the
			// pre-audit walkthrough's defect 13, D-3292).
			'refuse_by_hand'       => self::emailed( GraphicRefusedEmail::class ) ? __( 'Refused. The shopper is emailed why.', 'creative-skateboard-builder' ) : __( 'Refused.', 'creative-skateboard-builder' ),
			'refuse_unpaid'        => self::emailed( GraphicRefusedEmail::class ) ? __( 'Refused. Nothing was refunded, as the order isn\'t paid, and the shopper is emailed why.', 'creative-skateboard-builder' ) : ReviewWords::state( ReviewState::Refused, false ),
			ReviewForms::AGAIN     => __( 'The print file is being made again.', 'creative-skateboard-builder' ),
			ReviewForms::PAID_BACK => PaidBackWords::done( self::emailed( WC_Email_Customer_Refunded_Order::class ) ),
			default                => match ( true ) {
				$refusal instanceof ReviewRefusal  => ReviewWords::refused( $refusal ),
				$refusal instanceof PayBackRefusal => PaidBackWords::refused( $refusal ),
				default                            => '',
			},
		};
		return array(
			'text'  => $text,
			'error' => null !== $refusal,
		);
	}

	/**
	 * Whether the user may see this order's graphics, by the one rule the decisions ask too (SEC-4, D-2832).
	 *
	 * @param WC_Order $order The order.
	 */
	private static function allowed( WC_Order $order ): bool {
		return StaffSeesOrder::of( $order );
	}

	/**
	 * Whether the shop sends one of the graphic's emails.
	 *
	 * @param class-string $email The email's class, as WooCommerce's mailer keys it.
	 */
	private static function emailed( string $email ): bool {
		$found = WC()->mailer()->get_emails()[ $email ] ?? null;
		return $found instanceof WC_Email && $found->is_enabled();
	}
}
