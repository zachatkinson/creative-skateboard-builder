<?php
/**
 * The suggested text for the site's privacy policy.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the plugin keeps and for how long, in the site's language, as `PrivacyHooks` gives it to
 * `wp_add_privacy_policy_content()` (D-220, D-1796, D-2834): saved builds, the Undo copy, the erasure's time, links and
 * pictures, the shopper's own graphics under the shop's own retention periods (D-2278), and See it at real size. The
 * hook wrote it, which gave it a second reason to change (the 1.13.0 release audit's SRV-8); a class of its own, as no
 * class the previous release shipped takes a new static method (D-1351).
 *
 * @since 1.13.0
 */
final class PolicyWords {

	/**
	 * The policy's paragraphs, as HTML.
	 *
	 * @since 1.13.0
	 *
	 * @param GraphicRetention $retention The shop's retention periods for its shoppers' graphics.
	 */
	public static function text( GraphicRetention $retention ): string {
		// The Undo sentence on its own, so make-pot reads its translators comment with the call (D-1796).
		$undo = sprintf(
			/* translators: %s: how many minutes a deleted build can be brought back for, such as 15. */
			_n( 'When you delete a saved build, a copy of it stays in your session on this site, so you can undo the delete for %s minute. After that the copy cannot be brought back, and it goes when your session ends, at most a week after your last visit.', 'When you delete a saved build, a copy of it stays in your session on this site, so you can undo the delete for %s minutes. After that the copy cannot be brought back, and it goes when your session ends, at most a week after your last visit.', UndoStore::MINUTES, 'creative-skateboard-builder' ),
			PlainNumber::of( UndoStore::MINUTES )
		);
		$unordered = sprintf(
			/* translators: %s: how many days an uploaded image no order holds is kept, such as 7. */
			_n( 'An image no order holds is deleted %s day after you upload it.', 'An image no order holds is deleted %s days after you upload it.', $retention->unorderedDays, 'creative-skateboard-builder' ),
			PlainNumber::of( $retention->unorderedDays )
		);
		$ordered = sprintf(
			/* translators: %s: how many days an image that is part of an order is kept after the order is completed, such as 90. */
			_n( 'An image that is part of an order is kept with the order, and deleted %s day after the order is completed.', 'An image that is part of an order is kept with the order, and deleted %s days after the order is completed.', $retention->orderedDays, 'creative-skateboard-builder' ),
			PlainNumber::of( $retention->orderedDays )
		);
		// From 1.10.0 an order that ends, or a refusal, lets the image go on the unordered clock (D-2507, D-2834).
		$ended = sprintf(
			/* translators: %s: how many days an image is kept after its order ended or the shop refused it, such as 7. */
			_n( 'Where the order is cancelled, fails or is refunded, or the shop refuses the image, it is deleted %s day after that.', 'Where the order is cancelled, fails or is refunded, or the shop refuses the image, it is deleted %s days after that.', $retention->unorderedDays, 'creative-skateboard-builder' ),
			PlainNumber::of( $retention->unorderedDays )
		);
		return '<p>' . esc_html__( 'When you are signed in, you can save a skateboard build from the builder. We keep each saved build with your account: the parts you picked, whether you asked for assembly, the name you gave it, when you saved it, and what the parts and the build cost then. You find them under My builds in your account, where you can rename or delete them.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'Saved builds are kept until you delete them or your account is deleted. They are included when you ask us for a copy of your personal data, and deleted when you ask us to erase it.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html( $undo ) . '</p>'
			. '<p>' . esc_html__( 'When we erase your saved builds at your request, we keep the time of that erasure with your account, so a build deleted before it cannot be brought back.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'A link to a build holds only the parts picked, and nothing about you. A picture of a build holds only the parts\' images.', 'creative-skateboard-builder' ) . '</p>'
			// Asked only by 1.13.0: the answer stays on orders placed then, unread (D-4124, the 1.15.0 audit's U-6, D-4257).
			. '<p>' . esc_html__( 'The builder used to ask who a board is for (a skater, a first board or a gift), and no longer does. Where you answered it, the answer stays with the board on that order as the shop\'s record, and nothing reads or shows it. It is included when you ask us for a copy of your personal data, and goes when the order is deleted.', 'creative-skateboard-builder' ) . '</p>'
			// The shopper's own graphic, as 1.10.0 keeps it (the release audit's SEC-5, D-2834; docs/PRIVACY.md).
			. '<p>' . esc_html__( 'Where the shop lets you put a graphic of your own on a deck, we keep each image you upload, saved again without its metadata, with the time you uploaded it and its size. It is not in the site\'s Media Library, and the shop shows it only to you and its staff. Its file is named by a long random code that is never published. If you are not signed in, it is kept with your visit to the shop, through the shop\'s cart cookie, and it becomes your account\'s if you sign in during that visit.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html( ListWords::sentences( $unordered, __( 'Remove graphic, or another image put in its place, deletes it at once, unless a build you saved, your cart or an order holds it.', 'creative-skateboard-builder' ) ) ) . '</p>'
			. '<p>' . esc_html( ListWords::sentences( $ordered, $ended ) ) . '</p>'
			. '<p>' . esc_html__( 'The shop\'s staff look at each image on an order before it is printed, and approve or refuse it. The shop can email you its decision. A refused deck is refunded where the order was paid. For an approved image we make a copy at print size, kept and deleted with the image.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'When you ask us for a copy of your personal data, it holds the images kept with your account and those on orders placed with your email address. The smaller copy the builder shows and the copy made for print are left out, as both are made from those images. An image uploaded without an account that is on no order cannot be found by an email address, and is deleted as said above.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'When you ask us to erase your personal data, or your account is deleted, your account\'s images that no order holds are deleted. An image that is part of an order stays with the order until it is deleted as said above.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'When you use See it at real size, your phone shows the board through its camera. The camera\'s picture stays on your phone: this site doesn\'t receive, keep or send it.', 'creative-skateboard-builder' ) . '</p>';
	}
}
