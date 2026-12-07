<?php
/**
 * The order screen's Your own graphic box.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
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
	 * Its stylesheet's handle.
	 *
	 * @since 1.10.0
	 */
	public const string STYLE = 'cbuild-graphic-review';

	/**
	 * The proof's boxes, placed as the builder's stylesheet places them, and the guides told apart by their line.
	 */
	private const string STYLES = '.cbuild-review-graphic{display:flex;flex-wrap:wrap;gap:16px;margin:0 0 16px;padding:0 0 16px;border-block-end:1px solid #c3c4c7}.cbuild-review-graphic__proof{position:relative;max-inline-size:10rem;flex:none;direction:ltr}.cbuild-review-graphic__proof>*,.cbuild-review-graphic__art{position:absolute;inset-block-start:var(--cbuild-layer-y);left:var(--cbuild-layer-x);inline-size:var(--cbuild-layer-width,auto);block-size:var(--cbuild-layer-height,auto);box-sizing:border-box;max-inline-size:none}.cbuild-review-graphic__bleed{overflow:hidden;background:#fff}.cbuild-review-graphic__guide{border:2px solid #1d2327;pointer-events:none}.cbuild-review-graphic__guide--bleed{border-style:dashed}.cbuild-review-graphic__guide--safe{border-style:dotted}.cbuild-review-graphic__facts{flex:1 1 16rem}.cbuild-review-graphic__facts p{margin:8px 0}.cbuild-review-graphic__facts select{max-inline-size:100%}';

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
		$order = self::order( $subject );
		if ( wc_get_page_screen_id( 'shop-order' ) !== $screen || ! current_user_can( 'edit_shop_orders' ) || null === $order ) {
			return;
		}
		$lines = $this->view->of( $order );
		if ( array() === $lines ) {
			return;
		}
		$this->shown[ $order->get_id() ] = $lines;
		add_meta_box( self::ID, __( 'Your own graphic', 'creative-skateboard-builder' ), array( $this, 'render' ), $screen, 'normal', 'high' );
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, self::STYLES );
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
		$order = self::order( $subject );
		if ( null === $order || ! current_user_can( 'edit_shop_orders' ) ) {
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
		if ( array() === $this->drawn || ! current_user_can( 'edit_shop_orders' ) ) {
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
		$refusal = ReviewRefusal::tryFrom( $code );
		$text    = match ( $code ) {
			'approve' => __( 'Approved. The print file is being made, and the shopper is told.', 'creative-skateboard-builder' ),
			'refuse'  => __( 'Refused. The deck is refunded, and the shopper is told why.', 'creative-skateboard-builder' ),
			'again'   => __( 'The print file is being made again.', 'creative-skateboard-builder' ),
			default   => null === $refusal ? '' : ReviewWords::refused( $refusal ),
		};
		return array(
			'text'  => $text,
			'error' => null !== $refusal,
		);
	}

	/**
	 * The order the screen shows.
	 *
	 * @param mixed $subject The order, or its post.
	 */
	private static function order( mixed $subject ): ?WC_Order {
		$order = $subject instanceof WC_Order ? $subject : ( is_object( $subject ) && isset( $subject->ID ) ? wc_get_order( $subject->ID ) : false );
		return $order instanceof WC_Order ? $order : null;
	}
}
