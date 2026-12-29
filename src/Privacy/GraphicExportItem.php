<?php
/**
 * One graphic, as WordPress's export lists it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The export's item for a graphic: its file in the archive, its type, pixels and size, and when it came; from 1.10.0
 * the order it is part of, where it is listed through one (the release audit's SEC-6, D-2834). The account's list and
 * the orders' share it. The display copy and a line's print file are left out of the export: both are made from the
 * image the archive holds (D-2297, D-2834).
 *
 * @since 1.10.0
 */
final class GraphicExportItem {

	/**
	 * The item.
	 *
	 * @since 1.10.0
	 *
	 * @param Graphic $graphic The graphic.
	 * @param bool    $found   Whether its file is there to put in the archive; one that is gone is said to be missing
	 *                         (the 1.9.0 audit's ALL-D-2, D-2381).
	 * @param int     $order   The order it is listed through, or 0 where it is the account's own.
	 * @param string  $number  @since 1.14.0. The order as the shop numbers it, shown in place of its ID; '' for the ID
	 *                         (D-4152).
	 * @return array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}
	 */
	public static function of( Graphic $graphic, bool $found, int $order = 0, string $number = '' ): array {
		$data = array(
			array(
				'name'  => __( 'File in this export', 'creative-skateboard-builder' ),
				'value' => $found ? GraphicArchive::FOLDER . '/' . $graphic->fileName() : __( 'Missing from the site, so it is not in this export', 'creative-skateboard-builder' ),
			),
			array(
				'name'  => __( 'Type', 'creative-skateboard-builder' ),
				'value' => $graphic->type->value,
			),
			array(
				'name'  => __( 'Size in pixels', 'creative-skateboard-builder' ),
				/* translators: 1: an image's width in pixels, such as 2700. 2: its height, such as 9900. */
				'value' => sprintf( __( '%1$s by %2$s', 'creative-skateboard-builder' ), PlainNumber::of( $graphic->width ), PlainNumber::of( $graphic->height ) ),
			),
			array(
				'name'  => __( 'File size', 'creative-skateboard-builder' ),
				'value' => Cast::str( size_format( $graphic->bytes ) ),
			),
			array(
				'name'  => __( 'Uploaded', 'creative-skateboard-builder' ),
				'value' => ExportTime::of( $graphic->uploaded ),
			),
		);
		if ( $order > 0 ) {
			$data[] = array(
				'name'  => __( 'Order', 'creative-skateboard-builder' ),
				'value' => '' === $number ? (string) $order : $number,
			);
		}
		return array(
			'group_id'          => 'cbuild-graphics',
			'group_label'       => GraphicPrivacyAnswers::name(),
			'group_description' => __( 'Images you uploaded to put on a skateboard deck.', 'creative-skateboard-builder' ),
			// An order's graphic is an item of its own, so one on two orders is listed with each.
			'item_id'           => 'cbuild-graphic-' . $graphic->token . ( $order > 0 ? '-order-' . $order : '' ),
			'data'              => $data,
		);
	}
}
