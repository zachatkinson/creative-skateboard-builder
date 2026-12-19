<?php
/**
 * The settings screen's seven fields for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypedWhole;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of the graphics' settings (1.9.0, D-2112) as `Terms` describes a term: a whole number typed in a text field,
 * with its range in its note and its unit after it in the admin kit.
 *
 * @since 1.9.0
 */
final class GraphicTermFields {

	/**
	 * The settings screen's card that holds them, in `Cards::all()`.
	 *
	 * @since 1.9.0
	 */
	public const string CARD = 'graphics';

	/**
	 * Each setting's description, by its key.
	 *
	 * @since 1.9.0
	 *
	 * @return array<string, array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}>
	 */
	public static function described(): array {
		$words     = self::words();
		$described = array();
		foreach ( GraphicSettings::RANGES as $key => [ $least, $most ] ) {
			$described[ $key ] = array(
				'label' => $words[ $key ]['label'],
				'type'  => 'text',
				'note'  => sprintf( $words[ $key ]['note'], PlainNumber::of( $least ), PlainNumber::of( $most ) ),
				'help'  => $words[ $key ]['help'],
				'max'   => strlen( (string) $most ),
				'min'   => $least,
				'most'  => $most,
				'mode'  => 'numeric',
				'unit'  => $words[ $key ]['unit'],
			);
		}
		return $described;
	}

	/**
	 * What the shut card says it holds: the largest file and how long a graphic no order holds is kept, in words with
	 * their units, or nothing where either is not a whole number, as a refused one may be.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, string> $terms The terms as shown.
	 */
	public static function summary( array $terms ): string {
		$megabytes = $terms[ UploadLimits::BYTES_KEY ] ?? '';
		$days      = $terms[ GraphicRetention::UNORDERED_KEY ] ?? '';
		if ( ! TypedWhole::is( $megabytes ) || ! TypedWhole::is( $days ) ) {
			return '';
		}
		return sprintf(
			/* translators: 1: the largest file a shopper may upload, in megabytes, such as 10. 2: how many days a graphic no order holds is kept, such as 7. */
			_n( '%1$s MB a file, kept %2$s day', '%1$s MB a file, kept %2$s days', (int) $days, 'creative-skateboard-builder' ),
			PlainNumber::of( (int) $megabytes ),
			PlainNumber::of( (int) $days )
		);
	}

	/**
	 * Each setting's label, help and unit.
	 *
	 * @return array<string, array{label: string, note: string, help: string, unit: string}>
	 */
	private static function words(): array {
		return array(
			UploadLimits::BYTES_KEY         => array(
				'label' => __( 'Largest file', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'A file larger than this is refused before it is read. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'A file larger than this is refused before it is read.', 'creative-skateboard-builder' ),
				/* translators: Megabytes, shown after a number: 10 MB. */
				'unit'  => __( 'MB', 'creative-skateboard-builder' ),
			),
			UploadLimits::PIXELS_KEY        => array(
				'label' => __( 'Most pixels', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'An image whose width times height is more than this is refused before it is decoded. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'An image whose width times height is more than this is refused before it is decoded.', 'creative-skateboard-builder' ),
				/* translators: Megapixels, millions of pixels, shown after a number: 30 MP. */
				'unit'  => __( 'MP', 'creative-skateboard-builder' ),
			),
			UploadLimits::COUNT_KEY         => array(
				'label' => __( 'Graphics a shopper keeps', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'One more upload replaces the oldest that no order holds. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'One more upload replaces the oldest that no order holds.', 'creative-skateboard-builder' ),
				'unit'  => '',
			),
			UploadLimits::HOURLY_KEY        => array(
				'label' => __( 'Uploads an hour from one address', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'More uploads than this from one address in an hour are refused until the hour ends, with or without cookies. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'More uploads than this from one address in an hour are refused until the hour ends.', 'creative-skateboard-builder' ),
				'unit'  => '',
			),
			UploadLimits::SITE_KEY          => array(
				'label' => __( 'Graphics the site keeps', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'Once this many graphics no order holds are kept, a new upload is refused until the oldest are deleted. Times the largest file, it bounds the disk they take. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'Once this many graphics no order holds are kept, a new upload is refused until the oldest are deleted.', 'creative-skateboard-builder' ),
				'unit'  => '',
			),
			GraphicRetention::UNORDERED_KEY => array(
				'label' => __( 'Days a graphic is kept', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'A graphic no order holds is deleted this many days after it is uploaded. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'A graphic no order holds is deleted this many days after it is uploaded.', 'creative-skateboard-builder' ),
				'unit'  => __( 'days', 'creative-skateboard-builder' ),
			),
			GraphicRetention::ORDERED_KEY   => array(
				'label' => __( 'Days an ordered graphic is kept', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'A graphic an order holds is deleted this many days after the order is completed. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'A graphic an order holds is deleted this many days after the order is completed.', 'creative-skateboard-builder' ),
				'unit'  => __( 'days', 'creative-skateboard-builder' ),
			),
		) + self::space();
	}

	/**
	 * The free space's label, help and unit, from 1.10.0 (D-2546).
	 *
	 * @return array<string, array{label: string, note: string, help: string, unit: string}>
	 */
	private static function space(): array {
		return array(
			SpaceMargin::KEY => array(
				'label' => __( 'Free space to keep', 'creative-skateboard-builder' ),
				/* translators: 1: the least the setting may be, such as 1. 2: the most it may be, such as 50. */
				'note'  => __( 'A graphic is refused when the disk would have less free space than this after it, and Site Health warns from twice this. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'A graphic is refused when the disk would have less free space than this after it.', 'creative-skateboard-builder' ),
				/* translators: Megabytes, shown after a number: 10 MB. */
				'unit'  => __( 'MB', 'creative-skateboard-builder' ),
			),
		);
	}
}
