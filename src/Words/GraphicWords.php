<?php
/**
 * What a shopper is told of their graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each refusal of an upload in plain words, saying why and what to do (spec: Your own graphic, Failure). The limits
 * named are the shop's own.
 *
 * @since 1.9.0
 */
final class GraphicWords {

	/**
	 * Why an upload was refused.
	 *
	 * @since 1.9.0
	 *
	 * @param UploadRefusal $reason Why.
	 * @param UploadLimits  $limits The shop's limits.
	 */
	public static function refused( UploadRefusal $reason, UploadLimits $limits ): string {
		return match ( $reason ) {
			UploadRefusal::Missing    => __( 'Choose a JPEG or PNG image to upload.', 'creative-skateboard-builder' ),
			UploadRefusal::Bytes      => sprintf(
				/* translators: %s: the most megabytes a file may have, such as 10. */
				__( 'This file is over %s MB. Save a smaller copy and upload that.', 'creative-skateboard-builder' ),
				number_format_i18n( $limits->bytes / UploadLimits::MEGABYTE, 0 === $limits->bytes % UploadLimits::MEGABYTE ? 0 : 1 )
			),
			UploadRefusal::Type       => __( 'This file isn\'t a JPEG or PNG image. Save it as one and upload it again.', 'creative-skateboard-builder' ),
			UploadRefusal::Pixels     => sprintf(
				/* translators: %s: the most megapixels an image may have, such as 30. */
				__( 'This image is over %s megapixels. Save a smaller copy and upload that.', 'creative-skateboard-builder' ),
				number_format_i18n( $limits->pixels / UploadLimits::MEGAPIXEL )
			),
			UploadRefusal::Unreadable => __( 'This image couldn\'t be read or saved. Save it again as a JPEG or PNG and upload it, or try another.', 'creative-skateboard-builder' ),
			UploadRefusal::Full       => sprintf(
				/* translators: %s: how many graphics a shopper can keep, such as 5. */
				_n( 'You can keep %s graphic at a time, and it is part of an order, so no other can be added.', 'You can keep %s graphics at a time, and each of yours is part of an order, so no other can be added.', $limits->count, 'creative-skateboard-builder' ),
				number_format_i18n( $limits->count )
			),
			UploadRefusal::NoSession  => __( 'Your visit to the shop couldn\'t be kept. Allow cookies for this site and try again.', 'creative-skateboard-builder' ),
			UploadRefusal::Off        => __( 'This build doesn\'t take your own graphic.', 'creative-skateboard-builder' ),
			UploadRefusal::Hourly     => sprintf(
				/* translators: %s: how many graphics one visitor can upload in an hour, such as 30. */
				_n( 'You can upload %s graphic an hour. Try again later.', 'You can upload %s graphics an hour. Try again later.', $limits->hourly, 'creative-skateboard-builder' ),
				number_format_i18n( $limits->hourly )
			),
			UploadRefusal::SiteFull   => __( 'This shop can\'t take more graphics right now. Try again tomorrow.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * What the editor's script says where an upload got no answer it could read: the network failed, or the host
	 * refused the file before the plugin saw it, as a web server does over its own size limit (audit #4, spec review
	 * S2, D-2222).
	 *
	 * @since 1.9.0
	 *
	 * @param UploadLimits $limits The shop's limits.
	 */
	public static function failed( UploadLimits $limits ): string {
		return sprintf(
			/* translators: %s: the most megabytes a file may have, such as 10. */
			__( 'Your image didn\'t reach the shop. Check your connection and that the file is %s MB or less, then try again.', 'creative-skateboard-builder' ),
			number_format_i18n( $limits->bytes / UploadLimits::MEGABYTE, 0 === $limits->bytes % UploadLimits::MEGABYTE ? 0 : 1 )
		);
	}

	/**
	 * What a saved build says as it opens without the graphic it was saved with, which the shop no longer keeps (Zach's
	 * answer to the spec review's S6, D-2150).
	 *
	 * @since 1.9.0
	 */
	public static function gone(): string {
		return __( 'The shop no longer keeps the graphic this build was saved with, so it opens without it. You can upload it again on the deck step.', 'creative-skateboard-builder' );
	}

	/**
	 * What a graphics' request says whose nonce is stale: the page was open too long, or the shopper signed in or out
	 * in another tab. The plain form and the routes say the same (audit #11, D-2229).
	 *
	 * @since 1.9.0
	 */
	public static function stale(): string {
		return __( 'This page has been open too long. Reload it and try again.', 'creative-skateboard-builder' );
	}

	/**
	 * What the script says, once, as Remove graphic takes the graphic off the deck and focus moves to the file field
	 * (audit #8, D-2226).
	 *
	 * @since 1.9.0
	 */
	public static function removed(): string {
		return __( 'Graphic removed from the deck. You can upload another image.', 'creative-skateboard-builder' );
	}

	/**
	 * The answer's status for a refusal.
	 *
	 * @since 1.9.0
	 *
	 * @param UploadRefusal $reason Why.
	 */
	public static function status( UploadRefusal $reason ): int {
		return match ( $reason ) {
			UploadRefusal::Bytes, UploadRefusal::Pixels => 413,
			UploadRefusal::Type                         => 415,
			UploadRefusal::Unreadable                   => 422,
			UploadRefusal::Full                         => 409,
			UploadRefusal::Off                          => 404,
			UploadRefusal::Hourly                       => 429,
			UploadRefusal::SiteFull                     => 503,
			default                                     => 400,
		};
	}
}
