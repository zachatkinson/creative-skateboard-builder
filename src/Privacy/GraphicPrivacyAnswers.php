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
		return array_map( static fn( Graphic $graphic ): array => GraphicExportItem::of( $graphic, isset( $files[ $graphic->fileName() ] ) ), $graphics->of( $user ) );
	}
}
