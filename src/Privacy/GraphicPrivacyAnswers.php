<?php
/**
 * The graphics' exporter's and eraser's answers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The exporter's and the eraser's answers for an account's graphics, all on the first page: an account keeps a few
 * at most. `GraphicPrivacyHooks` finds the account by its email address through WordPress, so this is unit tested apart
 * from it, as `PrivacyAnswers` is for the saved builds (the release audit's COH-2, D-2289).
 *
 * @since 1.9.0
 */
final class GraphicPrivacyAnswers {

	/**
	 * The account's graphics, one export item each.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicPrivacy $graphics A user's graphics, built when asked.
	 * @param int|null                  $user     The account's user ID, or null for none.
	 * @param int                       $page     The page WordPress asks for, from 1.
	 * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}
	 */
	public static function exported( Closure $graphics, ?int $user, int $page ): array {
		return array(
			'data' => null === $user || $page > 1 ? array() : self::items( $graphics(), $user ),
			'done' => true,
		);
	}

	/**
	 * Delete the account's graphics no order holds, and say why any is kept.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicPrivacy $graphics A user's graphics, built when asked.
	 * @param int|null                  $user     The account's user ID, or null for none.
	 * @param int                       $page     The page WordPress asks for, from 1.
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public static function erased( Closure $graphics, ?int $user, int $page ): array {
		if ( null === $user || $page > 1 ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}
		$count    = $graphics()->erase( $user );
		$messages = array();
		if ( $count['kept'] > 0 ) {
			$messages[] = __( 'A graphic that is part of an order is kept with the order, and deleted on the shop\'s retention once the order is completed.', 'creative-skateboard-builder' );
		}
		if ( $count['failed'] > 0 ) {
			$messages[] = __( 'A graphic\'s file could not be deleted from the server, so it is kept and tried again each day. WooCommerce > Status > Logs has the reason, under creative-skateboard-builder.', 'creative-skateboard-builder' );
		}
		return array(
			'items_removed'  => $count['removed'] > 0,
			'items_retained' => $count['kept'] + $count['failed'] > 0,
			'messages'       => $messages,
			'done'           => true,
		);
	}

	/**
	 * The tools' name.
	 *
	 * @since 1.9.0
	 */
	public static function name(): string {
		return __( 'Uploaded graphics', 'creative-skateboard-builder' );
	}

	/**
	 * A user's graphics, as the export lists them, each saying whether its file is there for the archive.
	 *
	 * @param GraphicPrivacy $graphics The graphics.
	 * @param int            $user     The user's ID.
	 * @return list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>
	 */
	private static function items( GraphicPrivacy $graphics, int $user ): array {
		$files = $graphics->files( $user );
		return array_map( static fn( Graphic $graphic ): array => self::item( $graphic, isset( $files[ $graphic->fileName() ] ) ), $graphics->of( $user ) );
	}

	/**
	 * One graphic, as the export lists it: its file in the archive, its type, pixels and size, and when it came.
	 *
	 * @param Graphic $graphic The graphic.
	 * @param bool    $found   Whether its file is there to put in the archive; one that is gone is said to be missing
	 *                         (the 1.9.0 audit's ALL-D-2, D-2381).
	 * @return array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}
	 */
	private static function item( Graphic $graphic, bool $found ): array {
		return array(
			'group_id'          => 'cbuild-graphics',
			'group_label'       => self::name(),
			'group_description' => __( 'Images you uploaded to put on a skateboard deck.', 'creative-skateboard-builder' ),
			'item_id'           => 'cbuild-graphic-' . $graphic->token,
			'data'              => array(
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
					'value' => sprintf( __( '%1$s by %2$s', 'creative-skateboard-builder' ), number_format_i18n( $graphic->width ), number_format_i18n( $graphic->height ) ),
				),
				array(
					'name'  => __( 'File size', 'creative-skateboard-builder' ),
					'value' => Cast::str( size_format( $graphic->bytes ) ),
				),
				array(
					'name'  => __( 'Uploaded', 'creative-skateboard-builder' ),
					'value' => ExportTime::of( $graphic->uploaded ),
				),
			),
		);
	}
}
