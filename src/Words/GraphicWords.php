<?php
/**
 * What a shopper is told of their graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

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
			UploadRefusal::Missing    => sprintf(
				/* translators: %s: the image types the shop takes, such as JPEG or PNG. */
				__( 'Choose a %s image to upload.', 'creative-skateboard-builder' ),
				self::types( $limits )
			),
			UploadRefusal::Bytes      => sprintf(
				/* translators: %s: the most megabytes a file may have, such as 10. */
				__( 'This file is over %s MB. Save a smaller copy and upload that.', 'creative-skateboard-builder' ),
				self::megabytes( $limits )
			),
			UploadRefusal::Type       => sprintf(
				/* translators: %s: the image types the shop takes, such as JPEG or PNG. */
				__( 'This file isn\'t a %s image. Save it as one and upload it again.', 'creative-skateboard-builder' ),
				self::types( $limits )
			),
			UploadRefusal::Pixels     => sprintf(
				/* translators: %s: the most megapixels an image may have, such as 30. */
				__( 'This image is over %s megapixels. Save a smaller copy and upload that.', 'creative-skateboard-builder' ),
				number_format_i18n( $limits->pixels / UploadLimits::MEGAPIXEL )
			),
			UploadRefusal::Unreadable => sprintf(
				/* translators: %s: the image types the shop takes, such as JPEG or PNG. */
				__( 'This image couldn\'t be read or saved. Save it again as a %s and upload it, or try another.', 'creative-skateboard-builder' ),
				self::types( $limits )
			),
			UploadRefusal::Full       => sprintf(
				/* translators: %s: how many graphics a shopper can keep, such as 5. */
				_n( 'You can keep %s graphic at a time, and it is part of an order, so no other can be added.', 'You can keep %s graphics at a time, and each of yours is part of an order, so no other can be added.', $limits->count, 'creative-skateboard-builder' ),
				number_format_i18n( $limits->count )
			),
			UploadRefusal::NoSession  => __( 'Your visit to the shop couldn\'t be kept. Allow cookies for this site and try again.', 'creative-skateboard-builder' ),
			UploadRefusal::Off        => __( 'This build doesn\'t take your own graphic. Reload the page to see what this build offers.', 'creative-skateboard-builder' ),
			UploadRefusal::Hourly     => sprintf(
				/* translators: %s: how many graphics one visitor can upload in an hour, such as 30. */
				_n( 'You can upload %s graphic an hour. Try again later.', 'You can upload %s graphics an hour. Try again later.', $limits->hourly, 'creative-skateboard-builder' ),
				number_format_i18n( $limits->hourly )
			),
			UploadRefusal::SiteFull   => __( 'This shop can\'t take more graphics right now. Try again in a few days.', 'creative-skateboard-builder' ),
			UploadRefusal::Memory     => sprintf(
				/* translators: %s: the most megapixels an image may have here, such as 19.5. */
				__( 'This shop takes images of up to %s megapixels. Save a smaller copy and upload that.', 'creative-skateboard-builder' ),
				number_format_i18n( $limits->most() / UploadLimits::MEGAPIXEL, 1 )
			),
			UploadRefusal::MemoryShort => __( 'This shop can\'t take this image just now. Try again later, or upload a smaller image.', 'creative-skateboard-builder' ),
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
			self::megabytes( $limits )
		);
	}

	/**
	 * What the editor's script says where a placement, a framing or Remove graphic got no answer it could read: the
	 * network failed, or the host answered with a page of its own (the 1.9.0 audit's UX-3, D-2253).
	 *
	 * @since 1.9.0
	 */
	public static function unsaved(): string {
		return __( 'Your change didn\'t reach the shop. Check your connection, then try again.', 'creative-skateboard-builder' );
	}

	/**
	 * What the editor's script shows and says while an upload is on its way, past a moment (the 1.9.0 audit's UX-4,
	 * D-2254).
	 *
	 * @since 1.9.0
	 */
	public static function uploading(): string {
		return __( 'Uploading your image.', 'creative-skateboard-builder' );
	}

	/**
	 * Why a build whose deck holds the shopper's graphic waits out of the cart, said in the editor and at the review
	 * (spec: Module A, A3; the 1.9.0 audit's UX-7, D-2258).
	 *
	 * @since 1.9.0
	 */
	public static function held(): string {
		return __( 'This shop can\'t take orders for your own graphic yet. Remove the graphic from the deck to add this build to your cart.', 'creative-skateboard-builder' );
	}

	/**
	 * What a deck's card says where the deck takes the shopper's graphic, in a kit that offers one (the 1.9.0 audit's
	 * D-16, D-2267).
	 *
	 * @since 1.9.0
	 */
	public static function takes(): string {
		return __( 'Takes your own graphic', 'creative-skateboard-builder' );
	}

	/**
	 * What the deck step says where the deck picked takes no graphic and the shopper's is kept for one that does (the
	 * 1.9.0 audit's D-6, D-2267).
	 *
	 * @since 1.9.0
	 */
	public static function kept(): string {
		return __( 'This deck doesn\'t take your own graphic. Your graphic is kept: choose a deck that takes one to put it back.', 'creative-skateboard-builder' );
	}

	/**
	 * The picture's description, said by its caption and as the 3D canvas's name, with the shopper's graphic placed
	 * (the 1.9.0 audit's UX-11, D-2265).
	 *
	 * @since 1.9.0
	 *
	 * @param string $description The build in a sentence, as `NameWords::built()` says it.
	 */
	public static function described( string $description ): string {
		/* translators: %s: the build in a sentence, such as "The build so far: Deck: Signal; Trucks: Bolt 139." */
		return sprintf( __( '%s Your own graphic is on the deck.', 'creative-skateboard-builder' ), $description );
	}

	/**
	 * What a saved build says as it opens without the graphic it was saved with, which the shop no longer keeps (Zach's
	 * answer to the spec review's S6, D-2150).
	 *
	 * @since 1.9.0
	 */
	public static function gone(): string {
		return __( 'The shop no longer keeps the graphic this build was saved with, so it opens without it.', 'creative-skateboard-builder' );
	}

	/**
	 * What My builds says of a saved build that keeps the shopper's own graphic (the walkthrough's D-8, D-2268).
	 *
	 * @since 1.9.0
	 */
	public static function saved(): string {
		return __( 'With your own graphic', 'creative-skateboard-builder' );
	}

	/**
	 * The link after `gone()`, to the deck step (the walkthrough's D-9, D-2268).
	 *
	 * @since 1.9.0
	 */
	public static function again(): string {
		return __( 'Upload it again on the deck step', 'creative-skateboard-builder' );
	}

	/**
	 * The editor's lead: where the image goes, and the types the shop takes (audit #14, D-2232).
	 *
	 * @since 1.9.0
	 *
	 * @param UploadLimits $limits The shop's limits.
	 */
	public static function lead( UploadLimits $limits ): string {
		$pixels = $limits->most();
		return sprintf(
			/* translators: 1: the image types the shop takes, such as JPEG or PNG. 2: the most megabytes a file may have, such as 10. 3: the most megapixels an image may have, such as 30. */
			__( 'Print your own image on the underside of this deck. Upload a %1$s of up to %2$s MB and %3$s megapixels, then place it.', 'creative-skateboard-builder' ),
			self::types( $limits ),
			self::megabytes( $limits ),
			// The limits as the refusals word them, before a file is chosen (the walkthrough's D-13, D-2266).
			number_format_i18n( $pixels / UploadLimits::MEGAPIXEL, 0 === $pixels % UploadLimits::MEGAPIXEL ? 0 : 1 )
		);
	}

	/**
	 * The most megabytes a file may have, to one decimal where it is not whole.
	 *
	 * @param UploadLimits $limits The shop's limits.
	 */
	private static function megabytes( UploadLimits $limits ): string {
		return number_format_i18n( $limits->bytes / UploadLimits::MEGABYTE, 0 === $limits->bytes % UploadLimits::MEGABYTE ? 0 : 1 );
	}

	/**
	 * The types the shop takes, as a choice: "JPEG or PNG", or "PNG" where `cbuild_graphic_limits` narrowed them
	 * (audit #14, D-2232). The formats' own names, the same in every language.
	 *
	 * @since 1.9.0
	 *
	 * @param UploadLimits $limits The shop's limits.
	 */
	public static function types( UploadLimits $limits ): string {
		return ListWords::either(
			array_map(
				static fn( GraphicType $type ): string => match ( $type ) {
					GraphicType::Jpeg => 'JPEG',
					GraphicType::Png  => 'PNG',
				},
				$limits->types
			)
		);
	}

	/**
	 * The legend's bleed: how far past the cut line, through the length's pattern (audit #14, D-2232).
	 *
	 * @since 1.9.0
	 */
	public static function bleed(): string {
		return sprintf(
			/* translators: %s: a length, such as ⅛″. */
			__( 'Dashed line: the bleed, %s past the cut line. Fill to it so no edge is left blank.', 'creative-skateboard-builder' ),
			self::inches( DeckSize::BLEED )
		);
	}

	/**
	 * The legend's safe area: how far inside the cut line, through the length's pattern (audit #14, D-2232).
	 *
	 * @since 1.9.0
	 */
	public static function safe(): string {
		return sprintf(
			/* translators: %s: a length, such as ¼″. */
			__( 'Dotted line: the safe area, %s inside the cut line. Keep words and faces inside it.', 'creative-skateboard-builder' ),
			self::inches( DeckSize::SAFE )
		);
	}

	/**
	 * A deck's length in micrometres, in inches as a skater reads them: ⅛″.
	 *
	 * @param int $micrometres The length.
	 */
	private static function inches( int $micrometres ): string {
		return MeasureWords::measure( Measure::inches( intdiv( $micrometres * 100, 254 ) ), true );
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
			UploadRefusal::Bytes, UploadRefusal::Pixels, UploadRefusal::Memory => 413,
			UploadRefusal::MemoryShort                  => 503,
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
