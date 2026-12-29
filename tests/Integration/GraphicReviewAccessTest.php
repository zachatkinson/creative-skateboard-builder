<?php
/**
 * Who may decide a graphic's review.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Service\OrderGraphics;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Support\StaffSeesGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\DiedWith;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicReviewFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3), staff's review of a shopper's graphic on the order (D-2206):
 * who may decide a graphic's review.
 */
final class GraphicReviewAccessTest extends IntegrationTestCase {

	use GraphicReviewFixture;

	public function test_a_stale_nonce_another_lines_nonce_or_a_user_who_cannot_edit_orders_is_refused(): void {
		self::assertSame( 403, $this->stopped( 'approve', null, 'stale' ) );
		// It says to go back to the order, and gives the link (the rotation read's ROT-A-503).
		$this->post( 'approve', null, 'stale' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
		self::assertTrue( DiedWith::args( static fn() => do_action( 'admin_post_' . GraphicReviewActions::ACTION ) )['back_link'] ?? null );
		$_POST = array();
		self::assertSame( 403, $this->stopped( 'approve', null, wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item + 1 ) ) ) );
		$this->signedInAs( 'customer' );
		self::assertSame( 403, $this->stopped( 'approve' ) );
		self::assertSame( 'pending', $this->review()['state'] );
		self::assertSame( array(), $this->fired );
	}

	// The release audit's SEC-4 (D-2832): "staff may see this order's graphic" is one rule, the order's own edit
	// capability. A role that edits orders without managing WooCommerce was shown the box with an image the route
	// refused; it gets one answer from the image's read, the box, the decisions and the print file's download, and a
	// plugin that keeps it from this order changes all four.
	public function test_a_role_that_edits_orders_without_managing_woocommerce_gets_one_answer_everywhere(): void {
		add_role( 'cbuild_order_clerk', 'Order clerk', array_fill_keys( array( 'read', 'edit_shop_orders', 'edit_others_shop_orders', 'edit_published_shop_orders', 'edit_private_shop_orders', 'read_shop_order', 'read_private_shop_orders' ), true ) );
		try {
			$this->signedInAs( 'cbuild_order_clerk' );
			$id  = $this->order->get_id();
			$own = $this->service( OrderGraphics::class );
			self::assertFalse( current_user_can( 'manage_woocommerce' ) );
			self::assertTrue( StaffSeesGraphic::may( $id, $this->order->get_type() ), 'the rule' );
			self::assertNotNull( $own->find( self::TOKEN, $id ), 'the image, read on the order\'s behalf' );
			self::assertNull( $this->service( OwnGraphics::class )->find( self::TOKEN ), 'not on no order\'s' );
			self::assertNull( $own->find( self::TOKEN, $id + 1000 ), 'nor on one that doesn\'t hold it' );
			self::assertStringContainsString( 'order=' . $id, $this->box(), 'the box asks for its images on the order\'s behalf' );
			self::assertSame( 404, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $id, $this->item ) ) ), 'the download: allowed, and no file made yet' );
			$this->sent( 'approve' );
			self::assertSame( 'approved', $this->review()['state'], 'the decision' );

			$deny = static fn( array $caps, string $cap, int $user, array $args ): array => in_array( $cap, array( 'edit_shop_order', 'edit_post' ), true ) && $id === (int) ( $args[0] ?? 0 ) ? array( 'do_not_allow' ) : $caps;
			add_filter( 'map_meta_cap', $deny, 10, 4 );
			try {
				self::assertFalse( StaffSeesGraphic::may( $id, $this->order->get_type() ) );
				self::assertNull( $own->find( self::TOKEN, $id ) );
				self::assertFalse( $this->added( $this->order ) );
				self::assertSame( 403, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $id, $this->item ) ) ) );
				self::assertSame( 403, $this->stopped( 'approve' ) );
			} finally {
				remove_filter( 'map_meta_cap', $deny, 10 );
			}
		} finally {
			remove_role( 'cbuild_order_clerk' );
		}
	}
}
