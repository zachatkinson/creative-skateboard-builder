<?php
/**
 * The order screen's Your own graphic box, its actions, and the print file's job.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Staff review a shopper's graphic on the order (D-2206): the box where the order is edited, its forms after the order's
 * own form (D-2208), and the admin-post actions they and its links go to.
 *
 * @since 1.10.0
 */
final class GraphicReviewHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicReviewBox     $box     The box.
	 * @param Closure(): GraphicReviewActions $actions Its actions.
	 */
	public function __construct( private Closure $box, private Closure $actions ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.10.0
	 */
	public function register(): void {
		// src/Internal/Admin/Orders/Edit.php:170 with HPOS on; wp-admin/includes/meta-boxes.php:1692 with it off.
		add_action( 'add_meta_boxes', array( $this, 'box' ), 30, 2 );
		// wp-admin/admin-footer.php:78, after the order's form has closed.
		add_action( 'admin_footer', array( $this, 'forms' ) );
		// wp-admin/admin-post.php:82.
		add_action( 'admin_post_' . GraphicReviewActions::ACTION, array( $this, 'decide' ) );
		add_action( 'admin_post_' . GraphicReviewActions::FILE, array( $this, 'deliver' ) );
	}

	/**
	 * The box.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $screen  The screen's ID, or the post type.
	 * @param mixed $subject The order, or its post.
	 */
	public function box( mixed $screen, mixed $subject = null ): void {
		( $this->box )()->add( $screen, $subject );
	}

	/**
	 * The box's forms, outside the order's form.
	 *
	 * @since 1.10.0
	 */
	public function forms(): void {
		( $this->box )()->forms();
	}

	/**
	 * A decision.
	 *
	 * @since 1.10.0
	 */
	public function decide(): void {
		( $this->actions )()->decide();
	}

	/**
	 * The print file's download.
	 *
	 * @since 1.10.0
	 */
	public function deliver(): void {
		( $this->actions )()->deliver();
	}
}
